@extends('pages.datatables')
@section('content')
@include('user.objectives.shared.assets')
<div class="content objective-workspace risk-module-page objective-detail-shell">
@include('user.objectives.shared.header',['objectivePageTitle'=>'Objective details','objectivePageKind'=>'detail','objectiveGlobalPage'=>true])
@php $sectionPrefix='objective-'.$objective->Oid; @endphp
<div class="content objective-module-page objective-record-page">
 <nav class="objective-record-navigation" aria-label="Objective record sections">@foreach(['overview'=>'Overview','performance'=>'Performance','measurement'=>'Measurement','accountability'=>'People & cycle','history'=>'History','attachments'=>'Files'] as $key=>$label)<a href="#{{ $sectionPrefix }}-{{ $key }}">{{ $label }}</a>@endforeach</nav>
 <span hidden data-objective-ai-field="objectives">{{ $objective->objectives }}</span><span hidden data-objective-ai-field="unit">{{ $objective->unit }}</span>
 @include('user.objectives.shared.record-sections',['value'=>$objective,'showInlinePerformance'=>true])
</div></div>
<template id="objective-detail-export">
 <table>
  <tr><th>Objective ID</th><td>{{ $objective->objective_id }}</td></tr>
  <tr><th>Objective</th><td>{{ $objective->objectives }}</td></tr>
  <tr><th>Description</th><td>{{ $objective->description }}</td></tr>
  <tr><th>Strategic objective</th><td>{{ app(\App\Services\StrategicObjectives::class)->title($objective->strategic_objective_id ?? null) }}</td></tr>
  <tr><th>Department</th><td>{{ optional($objective->dep)->departmentname }}</td></tr>
  <tr><th>Target</th><td>{{ app(\App\Services\ObjectiveMeasurement::class)->exportTarget($objective) }}</td></tr>
  <tr><th>Target date</th><td>{{ $recordView['tardate'] }}</td></tr>
  <tr><th>Status</th><td>{{ $objective->status }}</td></tr>
  <tr><th>Responsible people</th><td>{{ $recordView['owners'] }}</td></tr>
  <tr><th>Reviewed by</th><td>{{ $recordView['reviewed'] }}</td><td>{{ $recordView['reviewed_at'] }}</td></tr>
  <tr><th>{{ $recordView['approved_label'] ?? 'Approved by' }}</th><td>{{ $recordView['approved'] }}</td><td>{{ $recordView['approved_at'] }}</td></tr>
 </table>
</template>
<div id="objective-register-view"></div>
@endsection
