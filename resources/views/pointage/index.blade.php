
@extends('pointage.layout')

@section('title', 'Pointage - RegBio')
@section('nav_today', 'active')

@section('content')
@php
    $fmt = function ($minutes) {
        $minutes = abs((int) $minutes);
        return sprintf('%dh%02d', intdiv($minutes, 60), $minutes % 60);
    };

    $startValue = $pointage && $pointage->started_at
        ? $pointage->started_at->format('H:i')
        : '08:00';

    $endValue = $pointage && $pointage->ended_at
        ? $pointage->ended_at->format('H:i')
        : (($pointage && $pointage->planned_end_time)
            ? substr($pointage->planned_end_time, 0, 5)
            : '16:00');

    $todayLabel = $selectedLabel;

    $pauseMinutes = ($pointage && $pointage->pause_minutes !== null)
        ? (int) $pointage->pause_minutes
        : 60;

    $workedToday = 0;

    if ($pointage && $pointage->started_at && $pointage->ended_at) {
        $elapsedMinutes = $pointage->started_at->diffInMinutes(
            $pointage->ended_at
        );

        $workedToday = max(0, $elapsedMinutes - $pauseMinutes);
    }


    $pauseChoices = [
        0 => 'Aucune pause',
        30 => '30 minutes',
        45 => '45 minutes',
        60 => '1 heure',
    ];
@endphp

@if ($holidayName)
    <div class="pt-card" style="border-color:#806b32;background:#292416;color:#f5d98b;margin-bottom:12px">
        <strong>Jour férié : {{ $holidayName }}</strong>
        <div class="pt-small" style="margin-top:5px;color:#e3d6ad">Journée chômée préremplie à zéro dans le calendrier. Si tu travailles, enregistre tes horaires normalement.</div>
    </div>
@endif

<div class="pt-date" style="display:flex;align-items:center;justify-content:space-between;gap:10px">
    <a href="{{ route('pointage.index', ['date' => $previousDate]) }}" aria-label="Jour précédent" style="color:inherit;text-decoration:none">‹</a>
    <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
        <span>{{ ucfirst($todayLabel) }}</span>
        <input type="date" value="{{ $selectedDate }}" onchange="window.location='{{ route('pointage.index') }}?date='+this.value" aria-label="Choisir une date" style="width:38px;max-width:38px;background:transparent;color:inherit;border:0;padding:0;cursor:pointer">
    </label>
    <a href="{{ route('pointage.index', ['date' => $nextDate]) }}" aria-label="Jour suivant" style="color:inherit;text-decoration:none">›</a>
</div>

<form method="POST" action="{{ route('pointage.save') }}">
    @csrf
    <input type="hidden" name="work_date" value="{{ $selectedDate }}">

    <section class="pt-total">
        <div class="pt-total-num">{{ $fmt($workedToday) }}</div>
        <div class="pt-total-label">Temps travaillé aujourd'hui</div>
    </section>

    <div class="pt-grid">
        <section class="pt-time start">
            <div class="pt-time-title">Début de poste</div>
            <input class="pt-time-value" type="time" name="start_time" value="{{ old('start_time', $startValue) }}" required>
        </section>

        <section class="pt-time end">
            <div class="pt-time-title">Fin de poste</div>
            <input class="pt-time-value" type="time" name="end_time" value="{{ old('end_time', $endValue) }}">
            <div class="pt-small">Laisser vide si la journée est en cours.</div>
        </section>
    </div>

    <div class="pt-grid" style="margin-top:14px">
        <section class="pt-card" style="margin-top:0;padding:13px">
            <div class="pt-row">
                <span class="pt-icon">Ⅱ</span>
                <div style="flex:1"><div>Pause prise</div><strong>{{ $fmt($pauseMinutes) }}</strong></div>
            </div>
            <label class="pt-small" for="pause_minutes" style="display:block;margin-top:12px">Durée réelle</label>
            <select class="pt-input" id="pause_minutes" name="pause_minutes" style="margin-top:7px" required>
                @foreach ($pauseChoices as $minutes => $label)
                    <option value="{{ $minutes }}" {{ (int) old('pause_minutes', $pauseMinutes) === $minutes ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </section>

        <section class="pt-card" style="margin-top:0;padding:13px">
            <div class="pt-row">
                <span class="pt-icon">＋</span>
                <div style="flex:1">
                    <div>Heures supplémentaires semaine</div>
                    <strong>{{ $fmt($weekOvertimeMinutes) }} réelles</strong>
                </div>
            </div>
            <div class="pt-small" style="margin-top:12px">Repos équivalent estimé ({{ $overtimeRatePercent }} %)</div>
            <div class="pt-stat pt-green" style="font-size:1.35rem;margin-top:4px">{{ $fmt($weekOvertimeRestMinutes) }}</div>
            <div class="pt-small">Calcul hebdomadaire au-delà de 35 h réellement travaillées.</div>
        </section>
    </div>

    <section class="pt-card">
        <div class="pt-row" style="justify-content:flex-start">
            <span class="pt-icon">▤</span>
            <div><div>Note de la journée</div><div class="pt-small">Facultatif</div></div>
        </div>
        <textarea class="pt-note" name="note" maxlength="2000" placeholder="Ajouter une note pour cette journée..." style="margin-top:13px">{{ old('note', $pointage ? $pointage->note : '') }}</textarea>
    </section>

    @if ($errors->any())
        <div class="pt-card pt-red" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <button class="pt-action" type="submit" style="padding:16px;font-weight:700">
        Enregistrer le pointage
    </button>
</form>

<section class="pt-card">
    <div class="pt-small">Balance hebdomadaire · objectif 35 h</div>
    <div class="pt-stat {{ $balanceMinutes >= 0 ? 'pt-green' : 'pt-red' }}">{{ $balanceMinutes >= 0 ? '+' : '−' }}{{ $fmt($balanceMinutes) }}</div>
    <div class="pt-small">Total enregistré : {{ $fmt($workedMinutes) }} / {{ $fmt($weekTargetMinutes) }} prévus à cette date</div>
    <div style="height:7px;background:#383a3f;border-radius:10px;margin-top:12px;overflow:hidden">
        <div style="height:100%;width:{{ $weekTargetMinutes > 0 ? min(100, max(0, ($workedMinutes / $weekTargetMinutes) * 100)) : 0 }}%;background:#20a45b"></div>
    </div>
</section>

<section class="pt-card">
    <div class="pt-small">Balance mensuelle · jours ouvrés hors jours fériés</div>
    <div class="pt-stat {{ $monthBalanceMinutes >= 0 ? 'pt-green' : 'pt-red' }}">
        {{ $monthBalanceMinutes >= 0 ? '+' : '−' }}{{ $fmt($monthBalanceMinutes) }}
    </div>
    <div class="pt-small">
        Total enregistré : {{ $fmt($monthWorkedMinutes) }} / {{ $fmt($monthTargetMinutes) }}
    </div>
    <div style="height:7px;background:#383a3f;border-radius:10px;margin-top:12px;overflow:hidden">
        <div style="height:100%;width:{{ $monthTargetMinutes > 0 ? min(100, max(0, ($monthWorkedMinutes / $monthTargetMinutes) * 100)) : 0 }}%;background:#20a45b"></div>
    </div>
</section>

@if (session('success'))
    <p class="pt-green" style="text-align:center;font-weight:700;margin:22px 0">✓ {{ session('success') }}</p>
@endif
@endsection
