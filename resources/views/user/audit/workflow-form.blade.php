@extends(request()->boolean('_dialog')?'layouts.module-dialog':'layouts.multiselect')
@section('content')
<div class="content risk-module-page audit-workspace risk-form-page">@include('user.audit.shared.header',['auditTitle'=>\App\Http\Controllers\AuditWorkflowController::LABELS[$operation],'auditForm'=>true,'auditHideAssist'=>true,'auditSubtitle'=>(isset($record->aud_id)?\App\Services\AuditPresentation::auditReference($record):null)??$record->issueid??$record->auditorsname??$record->certificate??''])
@include('user.audit.shared.errors')
<form class="risk-module-form audit-workflow-form" data-draft-module="audit" data-record-id="{{ $record->Sno??$record->id }}" method="post" action="{{ request()->fullUrl() }}">@csrf<input type="hidden" name="_record_version" value="{{ app(\App\Services\ModuleRecordVersion::class)->token($record) }}"><section class="audit-form-section"><div class="rf-section-heading"><span class="rf-step-number">01</span><h2>Review & confirm</h2></div><p>{{ $record->focus??$record->title??'' }}</p>
@if($operation==='request_changes')<label for="audit-change-reason">What needs to change? <span class="text-danger">*</span></label><textarea id="audit-change-reason" class="form-control" name="reason" rows="4" required maxlength="4000">{{ old('reason') }}</textarea>
@elseif($operation==='reschedule')
<div class="audit-fields-grid audit-date-grid">
@foreach(['date'=>'Start date','enddate'=>'End date','time'=>'Start time'] as $field=>$label)
@php
 $fieldValue=old($field,$record->$field);
 if($field==='time'&&is_string($fieldValue)&&preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d$/D',$fieldValue))$fieldValue=substr($fieldValue,0,5);
@endphp
<label for="audit-new-{{ $field }}">{{ $label }}<input class="form-control" id="audit-new-{{ $field }}" type="{{ $field==='time'?'time':'date' }}" name="{{ $field }}" value="{{ $fieldValue }}" @if($field==='time')step="60"@endif required></label>
@endforeach
</div><p class="audit-help">Rescheduling returns this audit to Planned for acceptance. Its reference remains unchanged.</p>
@elseif(in_array($operation,['archive','delete']))<p>The audit will be archived rather than permanently removed. Its history remains available.</p>
@elseif($operation==='complete')<p>All linked checklist records must be complete. This step does not close findings or perform final audit closure.</p>
@elseif($operation==='close')<p>Final closure requires a completed audit with no open linked findings.</p>
@elseif(in_array($operation,['delete_auditor','delete_certificate']))<p>This removes the selected roster entry or certificate link. Existing audit schedule references remain unchanged.</p>
@elseif($operation==='delete_finding')<p>This permanently removes the finding. Review the reference and confirm only if removal is intended.</p>
@else<p>Confirm this change for the record shown above. Reviews, approvals and final closure remain separate workflow steps.</p>@endif</section><div class="risk-form-actions audit-form-actions"><a class="btn audit-secondary" href="{{ in_array($operation,['delete_auditor','delete_certificate'])?route('internalaudit.auditorslist'):(strncmp($operation,'progress',8)===0||$operation==='delete_finding'?route('action.viewlist'):route('audit.record',$record->id)) }}">Cancel</a><button type="submit" class="btn {{ in_array($operation,['delete_finding','delete_auditor','delete_certificate','archive','delete'])?'audit-danger':'audit-primary' }}">{{ \App\Http\Controllers\AuditWorkflowController::LABELS[$operation] }}</button></div></form></div>
@endsection
