@php
 $headingCycle=app(\App\Services\ObjectiveCycleService::class)->describe($objective);
@endphp
<div class="objective-heading objective-combined-heading"><span class="objective-header-icon" aria-hidden="true"><i class="fa fa-bullseye"></i></span><div>
@include('shared.forms.module-label',['moduleName'=>'Objectives management'])
<h1>{{ $objective->objectives }}</h1><div class="objective-record-meta"><span class="objective-reference-badge" title="{{ !empty($objective->legacy_reference)?'Previously: '.$objective->legacy_reference:'Permanent objective reference' }}">{{ $objective->objective_id }}</span>@include('user.objectives.shared.workflow-badge', ['objectiveWorkflowStatus' => $objective->status])<span>{{ optional($objective->dep)->departmentname ?: 'Department not recorded' }}</span><span>{{ $headingCycle['label'] }}</span></div></div></div>
