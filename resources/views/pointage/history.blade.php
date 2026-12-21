@extends('pointage.layout')
@section('title','Historique - RegBio')
@section('nav_history','active')
@section('content')
@php $fmt = fn($m) => sprintf('%dh%02d',intdiv(abs((int)$m),60),abs((int)$m)%60); @endphp
<div class="pt-section-title">Historique</div>
<div class="pt-small">Retrouve tes journées pointées.</div>
<div class="pt-card">
<form method="GET" action="{{ route('pointage.history') }}" class="pt-row">
<a class="pt-pill" href="{{ route('pointage.history',['month'=>$month->copy()->subMonth()->format('Y-m')]) }}">‹</a>
<strong style="text-transform:capitalize">{{ $month->locale('fr')->translatedFormat('F Y') }}</strong>
<a class="pt-pill" href="{{ route('pointage.history',['month'=>$month->copy()->addMonth()->format('Y-m')]) }}">›</a>
</form>
<div class="pt-calendar">
@foreach(['L','M','M','J','V','S','D'] as $d)<div class="pt-dayhead">{{ $d }}</div>@endforeach
@foreach($calendar as $item)
<div class="pt-day {{ !$item['inMonth'] ? 'out' : '' }} {{ $item['date']->isToday() ? 'today' : '' }}" title="{{ $item['holiday'] ?? '' }}" style="{{ $item['holiday'] ? 'border:1px solid #806b32;color:#f5d98b' : '' }}">
<span>{{ $item['date']->day }}</span>
@if($item['holiday'])<span style="font-size:9px">Férié</span>@elseif($item['pointage'] && $item['pointage']->started_at && $item['pointage']->ended_at)<span class="pt-dot"></span>@endif
</div>
@endforeach
</div>
</div>
<div class="pt-card">
<div class="pt-small">Temps travaillé ce mois</div><div class="pt-stat">{{ $fmt($monthWorkedMinutes) }}</div>
<div class="pt-small">Objectif hors jours fériés : {{ $fmt($monthTargetMinutes) }}</div>
<div class="pt-small">Balance estimée : <strong class="{{ $monthBalanceMinutes >= 0 ? 'pt-green' : 'pt-red' }}">{{ $monthBalanceMinutes >= 0 ? '+' : '−' }}{{ $fmt($monthBalanceMinutes) }}</strong></div>
</div>
<div class="pt-card">
<div class="pt-section-title" style="margin-top:0">Journées du mois</div>
@forelse($calendar as $item)
@if($item['inMonth'] && $item['pointage'])
<div class="pt-list-item pt-row">
<div><strong>{{ $item['date']->locale('fr')->translatedFormat('D d') }}</strong><div class="pt-small">{{ $item['holiday'] ? $item['holiday'] : ($item['pointage']->started_at?->format('H:i') ?? '—') . ' → ' . ($item['pointage']->ended_at?->format('H:i') ?? 'En cours') }}</div></div>
<strong>{{ $item['minutes'] ? $fmt($item['minutes']) : '—' }}</strong>
</div>
@endif
@empty
<p class="pt-small">Aucune journée enregistrée pour ce mois.</p>
@endforelse
</div>
@endsection
