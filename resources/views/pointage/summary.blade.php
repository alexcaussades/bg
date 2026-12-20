@extends('pointage.layout')
@section('title','Résumé - RegBio')
@section('nav_summary','active')
@section('content')
@php $fmt = fn($m) => sprintf('%dh%02d',intdiv(abs((int)$m),60),abs((int)$m)%60); @endphp
<div class="pt-section-title">Résumé</div><div class="pt-small">Ton temps de travail et ta balance.</div>
<div class="pt-card">
<div class="pt-small">Cette semaine · objectif 35 h</div>
<div class="pt-stat">{{ $fmt($workedMinutes) }}</div>
<div class="pt-row" style="margin-top:8px"><span class="pt-small">Balance</span><strong class="{{ $balanceMinutes >= 0 ? 'pt-green' : 'pt-red' }}">{{ $balanceMinutes >= 0 ? '+' : '−' }}{{ $fmt($balanceMinutes) }}</strong></div>
<div style="height:8px;background:#383a3f;border-radius:10px;margin-top:14px;overflow:hidden"><div style="height:100%;width:{{ min(100,max(0,$workedMinutes/2100*100)) }}%;background:#20a45b"></div></div>
</div>
<div class="pt-card">
<div class="pt-small">Ce mois-ci</div><div class="pt-stat">{{ $fmt($monthWorkedMinutes) }}</div>
<div class="pt-row" style="margin-top:8px"><span class="pt-small">Balance mensuelle estimée</span><strong class="{{ $monthBalanceMinutes >= 0 ? 'pt-green' : 'pt-red' }}">{{ $monthBalanceMinutes >= 0 ? '+' : '−' }}{{ $fmt($monthBalanceMinutes) }}</strong></div>
</div>
<div class="pt-card">
<div class="pt-section-title" style="margin-top:0">Règles de calcul</div>
<div class="pt-list-item pt-row"><span class="pt-small">Temps de pause déduit</span><strong>1 h / jour</strong></div>
<div class="pt-list-item pt-row"><span class="pt-small">Objectif journalier</span><strong>7 h</strong></div>
<div class="pt-list-item pt-row"><span class="pt-small">Objectif hebdomadaire</span><strong>35 h</strong></div>
</div>
@endsection
