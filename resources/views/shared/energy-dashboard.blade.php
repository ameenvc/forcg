@php
 $energySummary=($model->energyperformance??0)==1?app(\App\Services\EnergyPerformance::class)->dashboard():null;
@endphp
@if($energySummary)
@once<link rel="stylesheet" href="{{ asset('css/energy-performance.css') }}?v={{ filemtime(public_path('css/energy-performance.css')) }}">@endonce
<section class="energy-dashboard-summary" aria-label="Energy Management summary"><div><small>ENERGY MANAGEMENT</small><h2><a href="{{ route('energy.index') }}"><i class="fa fa-bolt" aria-hidden="true"></i> EnPIs and energy baselines</a></h2><p>Accessible records · @if(app(\App\Services\EnergyAccess::class)->has('energy-analysis'))<a href="{{ route('energy.analysis') }}">Open analysis</a>@else<a href="{{ route('energy.index') }}">Open register</a>@endif</p></div><dl><div><dt>Active EnPIs</dt><dd>{{ $energySummary['enpis'] }}</dd></div><div><dt>Reviews due</dt><dd>{{ $energySummary['due'] }}</dd></div><div><dt>Baseline decisions</dt><dd>{{ $energySummary['decisions'] }}</dd></div><div><dt>Unverified readings</dt><dd>{{ $energySummary['provisional'] }}</dd></div></dl></section>
@endif
