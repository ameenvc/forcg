@extends('layouts.multiselect')
@section('content')
<div class="content risk-module-page audit-workspace risk-form-page">
@include('user.audit.shared.header',['auditTitle'=>'Add checklist questions','auditSubtitle'=>$checklist->checklist_name,'auditTab'=>'checklists','auditForm'=>true,'auditBackUrl'=>route('audit.checklist.detail',$checklist->id),'auditBackLabel'=>'Back to checklist'])
@include('user.audit.shared.errors')
<form class="risk-module-form" data-audit-content-ready="true" data-checklist-questions-form method="post" action="{{ route('insertchecklistpoint') }}">
@csrf<input type="hidden" name="checklistid" value="{{ $checklist->id }}">
<section class="audit-form-section">
<div class="rf-section-heading"><span class="rf-step-number">01</span><div><h2>Choose a section</h2><p>A section groups related questions, for example “Preventive maintenance”.</p></div></div>
<div class="audit-field"><label for="title">Section <span class="text-danger">*</span></label>
<select class="form-control" name="title" id="title" required data-native-select><option value="">Choose a section</option>@foreach($titles as $title)<option value="{{ $title->id }}" @if((string)old('title',request('section'))===(string)$title->id)selected @endif>{{ $title->title }}</option>@endforeach</select>
@error('title')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
<p class="audit-help">All questions below will be added to this section.</p><a href="{{ route('audit.checklist.action',[$checklist->id,'add_section']) }}">Add a new section</a></div>
</section>
<section class="audit-form-section">
<div class="rf-section-heading"><span class="rf-step-number">02</span><div><h2>Write the questions</h2><p>Enter one question per row. Auditors will answer these when performing the audit.</p></div></div>
<div data-checklist-question-rows>
@foreach(old('doc',[['point'=>'']]) as $key=>$document)
<div class="audit-field" data-checklist-question-row style="margin-bottom:14px"><label for="question-{{ $key }}">Question <span data-question-number>{{ $loop->iteration }}</span> <span class="text-danger">*</span></label><textarea class="form-control" id="question-{{ $key }}" name="doc[{{ $key }}][point]" rows="3" maxlength="65435" required placeholder="e.g. Is preventive maintenance completed according to the approved schedule?">{{ $document['point']??'' }}</textarea>@error('doc.'.$key.'.point')<p class="text-danger" role="alert">{{ $message }}</p>@enderror<button type="button" class="btn audit-secondary" data-remove-question style="margin-top:6px" @if($loop->count===1)hidden @endif>Remove question</button></div>
@endforeach
</div>
<button type="button" class="btn audit-secondary" data-add-question>Add another question</button>
</section>
<section class="audit-form-section">
<div class="rf-section-heading"><span class="rf-step-number">03</span><div><h2>Give the auditor guidance</h2><p>Optional guidance applies to every question added in this form. You can edit each question separately afterwards.</p></div></div>
<div class="audit-field"><label for="purpose">Why this is checked <span class="audit-muted">Optional</span></label><textarea class="form-control" id="purpose" name="purpose" rows="3" maxlength="65435" placeholder="e.g. Confirm equipment is maintained to prevent unplanned breakdowns.">{{ old('purpose') }}</textarea></div>
<div class="audit-field"><label for="items_verified">Evidence the auditor should verify <span class="audit-muted">Optional</span></label><textarea class="form-control" id="items_verified" name="items_verified" rows="3" maxlength="65435" placeholder="e.g. Maintenance schedule, completed work orders and inspection records.">{{ old('items_verified') }}</textarea><p class="audit-help">Describe the records or observations to check. Actual audit results and evidence are entered later in the audit checklist.</p></div>
</section>
<div class="risk-form-actions audit-form-actions"><a class="btn audit-secondary" href="{{ route('audit.checklist.detail',$checklist->id) }}">Cancel</a><button type="submit" class="btn audit-primary">Add questions</button></div>
</form></div>
<script defer src="{{ asset('js/audit-checklist-questions.js') }}?v={{ sha1_file(public_path('js/audit-checklist-questions.js')) }}"></script>
@endsection
