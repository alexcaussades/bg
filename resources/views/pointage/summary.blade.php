@extends('pointage.layout')
@section('title','Résumé - RegBio')
@section('nav_summary','active')
@section('content')
@php $fmt = fn($m) => sprintf('%dh%02d', intdiv(abs((int)$m), 60), abs((int)$m) % 60); @endphp
<div class="pt-section-title">Résumé</div><div class="pt-small">Temps travaillé, balance et heures supplémentaires.</div>
<div class="pt-card">
    <div class="pt-small">Cette semaine · objectif contractuel au jour sélectionné</div>
    <div class="pt-stat">{{ $fmt($workedMinutes) }}</div>
    <div class="pt-row" style="margin-top:8px"><span class="pt-small">Balance de présence</span><strong class="{{ $balanceMinutes >= 0 ? 'pt-green' : 'pt-red' }}">{{ $balanceMinutes >= 0 ? '+' : '−' }}{{ $fmt($balanceMinutes) }}</strong></div>
    <div class="pt-row" style="margin-top:8px"><span class="pt-small">Heures supplémentaires légales au-delà de 35 h</span><strong>{{ $fmt($weekOvertimeMinutes) }}</strong></div>
</div>
<div class="pt-card">
    <div class="pt-small">Ce mois-ci · jours fériés chômés exclus de l'objectif</div><div class="pt-stat">{{ $fmt($monthWorkedMinutes) }}</div>
    <div class="pt-row" style="margin-top:8px"><span class="pt-small">Objectif</span><strong>{{ $fmt($monthTargetMinutes) }}</strong></div>
    <div class="pt-row" style="margin-top:8px"><span class="pt-small">Balance mensuelle</span><strong class="{{ $monthBalanceMinutes >= 0 ? 'pt-green' : 'pt-red' }}">{{ $monthBalanceMinutes >= 0 ? '+' : '−' }}{{ $fmt($monthBalanceMinutes) }}</strong></div>
</div>
<div class="pt-card">
    <div class="pt-row" style="align-items:flex-end;gap:12px"><div><div class="pt-section-title" style="margin:0">Bilan annuel {{ $year }}</div><div class="pt-small">Calendrier national France métropolitaine</div></div>
        <form method="GET" action="{{ route('pointage.summary') }}"><select class="pt-input" name="year" onchange="this.form.submit()" style="width:auto;padding:8px">@for($y=2026;$y<=2035;$y++)<option value="{{ $y }}" @selected($year===$y)>{{ $y }}</option>@endfor</select></form>
    </div>
    <div class="pt-grid" style="margin-top:14px">
        <div><div class="pt-small">Temps pointé</div><div class="pt-stat" style="font-size:25px">{{ $fmt($annualWorkedMinutes) }}</div></div>
        <div><div class="pt-small">Objectif annuel prévisionnel</div><div class="pt-stat" style="font-size:25px">{{ $fmt($annualTargetMinutes) }}</div></div>
    </div>
    <div class="pt-small" style="margin-top:8px">Objectif cumulé à date : {{ $fmt($annualBalanceTargetMinutes) }}</div>
    <div class="pt-row" style="margin-top:10px"><span class="pt-small">Balance à date</span><strong class="{{ $annualBalanceMinutes >= 0 ? 'pt-green' : 'pt-red' }}">{{ $annualBalanceMinutes >= 0 ? '+' : '−' }}{{ $fmt($annualBalanceMinutes) }}</strong></div>
    <div class="pt-row" style="margin-top:10px"><span class="pt-small">Heures supplémentaires (calcul hebdomadaire)</span><strong>{{ $fmt($annualOvertimeMinutes) }}</strong></div>
    <div class="pt-row" style="margin-top:10px"><span class="pt-small">Repos équivalent estimé à {{ $overtimeRatePercent }} %</span><strong class="pt-green">{{ $fmt($annualRestMinutes) }}</strong></div>
</div>
<div class="pt-card">
    <div class="pt-section-title" style="margin-top:0">Jours fériés {{ $year }}</div>
    @foreach($holidays as $date => $name)
        <div class="pt-list-item pt-row"><span>{{ \Carbon\Carbon::parse($date)->locale('fr')->translatedFormat('l d F') }}</span><strong>{{ $name }}</strong></div>
    @endforeach
    <div class="pt-small" style="margin-top:10px">Les jours fériés chômés sont retirés de l'objectif de présence. Ils ne sont pas assimilés automatiquement à du temps de travail effectif pour déclencher des heures supplémentaires.</div>
</div>
<div class="pt-card">
    <div class="pt-section-title" style="margin-top:0">Règles de calcul</div>
    <div class="pt-list-item pt-row"><span class="pt-small">Durée hebdomadaire</span><strong>35 h</strong></div>
    <div class="pt-list-item pt-row"><span class="pt-small">Durée quotidienne de référence</span><strong>7 h</strong></div>
    <div class="pt-list-item pt-row"><span class="pt-small">Pause habituelle</span><strong>1 h</strong></div>
    <div class="pt-list-item pt-row"><span class="pt-small">Majoration paramétrée</span><strong>{{ $overtimeRatePercent }} %</strong></div>
    <div class="pt-small" style="margin-top:10px">Le taux est paramétrable dans config/pointage.php et doit être vérifié avec l'accord collectif applicable à ton entreprise. La balance de présence et les heures supplémentaires légales sont deux compteurs distincts.</div>
</div>
@endsection
