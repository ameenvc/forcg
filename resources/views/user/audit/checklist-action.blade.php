@extends(request()->boolean('_dialog')?'layouts.module-dialog':'layouts.multiselect')
@section('content')
@php $titles=['approve'=>'Approve checklist','rename'=>'Rename checklist','add_section'=>'Add checklist section','remove'=>'Approve checklist removal','cancel_removal'=>'Cancel removal request','remove_section'=>'Remove checklist section','remove_point'=>'Remove checkpoint']; @endphp
<div class="content risk-module-page audit-workspace risk-form-page audit-catalog">
@include('user.audit.shared.header',['auditTitle'=>$titles[$operation],'auditSubtitle'=>$checklist->checklist_name,'auditTab'=>'checklists','auditForm'=>true,'auditHideAssist'=>true,'auditBackUrl'=>route('audit.checklist.detail',$checklist->id),'auditBackLabel'=>'Back to checklist'])
@include('user.audit.shared.errors')
@if(session('msg'))<p class="alert alert-info" role="status">{{ session('msg') }}</p>@endif
<form class="risk-module-form" data-draft-module="audit" method="post" action="{{ request()->fullUrl() }}">@csrf<input type="hidden" name="_record_version" value="{{ $version }}">
<section class="audit-form-section"><div class="rf-section-heading"><span class="rf-step-number">01</span><div><h2>{{ $operation==='add_section'?'Name the section':'Review & confirm' }}</h2><p>Checklist #{{ $checklist->id }}</p></div></div>
@if(in_array($operation,['rename','add_section']))<div class="audit-field"><label for="checklist-action-name">{{ $operation==='rename'?'Checklist name':'Section title' }} <span class="text-danger">*</span></label><input class="form-control" name="name" id="checklist-action-name" value="{{ old('name',$operation==='rename'?$checklist->checklist_name:'') }}" required maxlength="255" @if($operation==='add_section')placeholder="e.g. Preventive maintenance" @endif></div>@if($operation==='add_section')<p class="audit-help">Sections group related questions. After adding this section, choose Add questions to write its checkpoints.</p>@endif<p class="audit-help">Changing checklist content returns it to Awaiting Approval.</p>
@elseif($operation==='approve')@if(!$questionCount)<p class="alert alert-warning" role="alert">Add at least one question before approving this checklist.</p>@endif<p>Approve the current checklist and its questions for use. Review the questions and verification guidance before confirming.</p>
@elseif(in_array($operation,['remove_section','remove_point'],true))<p>{{ $child->title??$child->points??'Selected item' }}</p><p>Remove the selected template item{{ $operation==='remove_section'?' and its checkpoints':'' }} and return this template for approval. Existing execution answers are retained.</p>
@elseif($operation==='remove')<p>This removes the checklist from the active library. Existing audit records are retained.</p>
@else<p>Cancel the pending removal request and keep this checklist in the active library.</p>@endif
</section><div class="risk-form-actions audit-form-actions"><a class="btn audit-secondary" href="{{ route('audit.checklist.detail',$checklist->id) }}">Cancel</a><button class="btn {{ in_array($operation,['remove','remove_section','remove_point'],true)?'audit-danger':'audit-primary' }}" type="submit" @if($operation==='approve'&&!$questionCount)disabled @endif>{{ $titles[$operation] }}</button></div></form>
</div>
@endsection
