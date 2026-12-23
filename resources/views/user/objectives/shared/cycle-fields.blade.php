@php
 $cycleService=app(\App\Services\ObjectiveCycleService::class);
 $cycleReady=$cycleService->ready();
 $cycleRecord=$cycleRecord??null;
 $cycleMode=old('cycle_tracking',($repeatCycle??false)||($cycleRecord->objective_cycle_year??null)!==null?'annual':'dated');
 $cycleYear=old('objective_cycle_year',$cycleDefaultYear??($cycleRecord->objective_cycle_year??$cycleService->bounds()['year']));
@endphp
@if($cycleReady)
<div class="objective-cycle-fields" data-cycle-start-month="{{ config('objective_cycles.start_month',1) }}">
 <div class="row"><div class="form-group col-md-6"><label for="cycle-tracking">How should this objective be tracked?</label>@if($repeatCycle??false)<input type="hidden" name="cycle_tracking" value="annual"><p>Annual objective · creates the next reporting record in the same objective series</p>@else<select class="form-control" name="cycle_tracking" id="cycle-tracking"><option value="dated" {{ $cycleMode==='dated'?'selected':'' }}>Use its start and end dates</option><option value="annual" {{ $cycleMode==='annual'?'selected':'' }}>Use an annual reporting cycle</option></select>@endif<small>Use dates for a one-off or multi-year goal. Use an annual cycle when you set a separate target and record results for each reporting year.</small></div>
 <div class="form-group col-md-6"><label for="objective-cycle-year">Year the reporting cycle starts</label><input type="number" class="form-control" id="objective-cycle-year" name="objective_cycle_year" value="{{ $cycleYear }}" min="1900" max="9998" @if($cycleMode==='annual')required @else disabled @endif><small data-cycle-dates>Annual cycle only. Current company cycle: {{ $cycleService->bounds()['label'] }}.</small></div></div>
</div>
@endif
