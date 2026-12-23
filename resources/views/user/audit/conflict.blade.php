@extends('layouts.multiselect')
@section('content')
<div class="content risk-module-page audit-workspace audit-catalog">
@include('user.audit.shared.header',['auditTitle'=>'Compare changed checkpoint answers','auditTab'=>'checklists','auditDetail'=>true,'auditShowSchedule'=>false,'auditHideAssist'=>true,'auditBackUrl'=>route('checklistnewrecordsdisplay',$record->id),'auditBackLabel'=>'Checklist record'])
<div class="alert alert-warning" role="alert">Another person saved this execution after you opened it. Your submitted answers have not overwritten their changes.</div>
<section class="audit-panel"><h2>Compare before saving again</h2><p>Open the latest editor in a new tab and copy only the changes that are still needed. Your submitted text is shown below for reference.</p><a class="btn audit-primary" href="{{ route('checklistnewrecordsedit',$record->id) }}" target="_blank" rel="noopener">Open latest answers in a new tab</a></section>
@foreach($submitted as $item)<section class="audit-panel"><h2>{{ $item['question'] }}</h2><div class="audit-fields-grid"><div><h3>Your submitted answer</h3><p>Result: {{ \App\Services\AuditPresentation::conformance($conformances[$item['result']]??null) }}</p><p class="audit-prose">{{ $item['evidence']?:'Not recorded' }}</p><p class="audit-prose">Remarks: {{ $item['remarks']?:'Not recorded' }}</p></div><div><h3>Latest saved answer</h3><p>Result: {{ \App\Services\AuditPresentation::conformance($conformances[$item['current_result']]??null) }}</p><p class="audit-prose">{{ $item['current_evidence']?:'Not recorded' }}</p><p class="audit-prose">Remarks: {{ $item['current_remarks']?:'Not recorded' }}</p></div></div></section>@endforeach
</div>
@endsection
