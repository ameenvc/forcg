   @php
    $ownerLabel=$responsibleNames->get($row['id'],'Not assigned');
    $overdue=$row['due'] && $row['due']<\Carbon\Carbon::today(config('app.timezone'))->toDateString() && $row['cycle']['lifecycle']==='open' && $row['stage']!=='Closed';
    $cycleLabel=$row['cycle']['year']!==null?'Cycle '.$row['cycle']['label']:($row['cycle']['start']&&$row['cycle']['end']?substr($row['cycle']['start'],0,4).'–'.substr($row['cycle']['end'],0,4):'Cycle not set');
    $periodResult=$row['period']!==null;
    $cycleRange=app(\App\Services\ObjectiveReportingPeriod::class)->cycleRange($row['cycle']);
    $strategyId=optional($actionRecords->get($row['id']))->strategic_objective_id;
    $strategy=$strategicObjectives->get($strategyId);
    $actionRecord = $actionRecords->get($row['id']);
    $direction = optional($actionRecord)->target_nature;
    $reviewProgress = $actionRecord ? app(\App\Services\ObjectiveDecision::class)->reviewProgress($actionRecord) : null;
   @endphp
   <tr data-strategy="{{ $strategyId }}" data-objective-local-row="{{ $row['id'] }}" data-department="{{ $row['department_id'] ?? 'unrecorded' }}" data-owners="{{ implode(',',isset($responsibleIds)?$responsibleIds->get($row['id'],[]):[]) }}" data-years="{{ implode(',',$cycleRange['years']) }}" data-cycle-scope="{{ $row['cycle']['period']??'current' }}" data-stage="{{ $row['stage'] }}" data-lifecycle="{{ $row['cycle']['lifecycle'] ?? 'open' }}" data-outcome="{{ $row['outcome']??'' }}" data-personal-work="{{ implode(' ', $row['personal_work'] ?? []) }}">
    <td data-search="{{ $row['reference'] }} {{ $row['legacy_reference']??'' }} {{ $row['name'] }} {{ $cycleLabel }}" data-order="{{ $row['id'] }}"><div class="objective-register-reference">@include('shared.record-reference',['reference'=>$row['reference'],'referenceUrl'=>route('user.objective.detail',$row['id'])])</div></td><td><a class="objective-register-name" href="{{ route('user.objective.detail',$row['id']) }}" title="{{ $row['name'] }}">{{ $row['name'] }}</a></td>
    <td><span class="objective-register-department">{{ $row['department'] }}</span></td><td><span class="objective-register-owner" title="{{ $ownerLabel }}"><i class="far fa-user" aria-hidden="true"></i> {{ $ownerLabel }}</span></td>
    <td class="objective-value-cell"><small>{{ $periodResult?'Period target':'Overall target' }} @if(in_array($direction,['increase','decrease']))<span title="{{ $direction==='decrease'?'Lower is better':'Higher is better' }}">{{ $direction==='decrease'?'≤':'≥' }}</span>@endif</small><strong>{{ $periodResult?($row['period_target']??'—'):($row['overall_target']??'—') }}</strong>@if($row['unit'])<small>{{ $row['unit'] }}</small>@endif</td>
    <td class="objective-value-cell"><strong>{{ $row['reported']?$row['actual']:'—' }}</strong>@if($row['reported']&&$row['unit'])<small>{{ $row['unit'] }}</small>@endif</td>
    <td><span class="objective-register-period">{{ $cycleRange['label'] }}</span>@if($periodResult)<small class="objective-latest-period" title="{{ $row['period'] }}">Result: {{ $row['period_display']??$row['period'] }}</small>@endif @if($row['cycle']['carried'])<small>Carried forward</small>@endif</td>
    <td>@include('user.objectives.shared.workflow-badge', ['objectiveWorkflowStatus' => $row['stage']])@if($reviewProgress)<small class="objective-review-progress">{{ $reviewProgress['completed'] }} of {{ $reviewProgress['total'] }} reviews complete</small>@endif @if($row['stage']==='Approved')<small><span class="objective-outcome objective-outcome-{{ $row['outcome'] }}">{{ $row['outcome_label'] }}</span></small>@endif @if($row['cycle']['lifecycle']!=='open')<small>{{ ucfirst($row['cycle']['lifecycle']) }}</small>@endif</td>
    <td data-order="{{ $row['due']??'9999-12-31' }}"><span class="objective-register-due {{ $overdue?'is-overdue':'' }}">{{ $row['due'] ? date('d M Y',strtotime($row['due'])) : 'Not set' }}</span>@if($overdue)<small class="objective-register-overdue"><i class="far fa-clock" aria-hidden="true"></i> Overdue</small>@endif</td>
    <td data-objective-strategic-cell>{{ $strategy->title ?? '—' }}</td>
    <td>@include('user.objectives.shared.row-actions',['actionRecord'=>$actionRecords->get($row['id'])])</td>
   </tr>
