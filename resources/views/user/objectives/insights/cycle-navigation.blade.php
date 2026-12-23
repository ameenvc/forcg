@php
 $cycleFilters=$filters??[];$cycleBase=array_intersect_key($cycleFilters,array_flip(['department','division','area','owner','series','metric','strategy','cycle_start_year']));
 if (($objectiveNav ?? '') === 'analysis' && !empty($cycleFilters['year'])) $cycleBase['year'] = $cycleFilters['year'];
 $cycleUrl=$cycleBaseUrl??url()->current();$activePeriod=$cycleFilters['period']??$snapshot['period']??'current';
 $cycleCounts=$cycleSummary??$snapshot['cycle_summary'];
 $cycleCounts['current'] += $cycleCounts['upcoming'] ?? 0;
 if ($activePeriod === 'upcoming') $activePeriod = 'current';
@endphp
<nav class="objective-cycle-navigation" aria-label="Objective cycle views">
 @foreach(($cycleLabels ?? ['current'=>'Current','historical'=>'Historical','all'=>'All cycles']) as $key=>$label)<a href="{{ $cycleUrl.'?'.http_build_query(array_merge($cycleBase,['period'=>$key])) }}" @if($activePeriod===$key)aria-current="page"@endif>{{ $label }} <span>{{ $cycleCounts[$key] }}</span></a>@endforeach
 <small hidden>Current company cycle: {{ app(\App\Services\ObjectiveCycleService::class)->bounds()['label'] }}</small>
</nav>
