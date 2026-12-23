@extends('pages.datatables')
@section('content')
@php
 $canManageAuditors=app(\App\Services\AuditModuleAccess::class)->schedule();
 $canEditAuditors=$canManageAuditors&&(Auth::guard('admin')->check()||Gate::allows('edit-audit')||Gate::allows('edit-all'));
 $canDeleteAuditors=$canManageAuditors&&(Auth::guard('admin')->check()||Gate::allows('delete-audit')||Gate::allows('delete-all'));
@endphp
<link rel="stylesheet" href="{{ asset('css/risk-tables.css') }}?v={{ filemtime(public_path('css/risk-tables.css')) }}">
<div class="content risk-module-page audit-workspace audit-auditor-register-page" data-audit-legacy="auditorslist">
@include('user.audit.shared.legacy',['auditLegacyView'=>'user.internalaudit.auditorslist','auditPrimaryUrl'=>$canManageAuditors?url('/user/internalaudit/addauditors'):null,'auditPrimaryLabel'=>'Add auditor'])
<section class="audit-panel audit-auditor-panel">
<div class="audit-search-toolbar">
<label class="audit-register-search">@include('user.audit.shared.icon',['auditIcon'=>'search'])<span class="sr-only">Search auditors</span><input class="form-control" type="search" data-auditor-search placeholder="Search auditors, email or qualifications…"></label>
<div class="audit-header-tools">
@if($canDeleteAuditors)<button type="button" id="delete" class="btn audit-secondary" data-auditor-delete hidden>@include('user.audit.shared.icon',['auditIcon'=>'trash']) Delete selected</button>@endif
<button class="btn audit-secondary" type="button" data-audit-columns="audit-auditor-register" aria-expanded="false">Columns @include('user.audit.shared.icon',['auditIcon'=>'chevron'])</button>
@include('user.audit.shared.export-menu',['exportKind'=>'auditors','exportCsv'=>true])
</div></div>
<div class="audit-schedule-view-options"><span class="audit-help" data-auditor-count aria-live="polite">{{ count($data1) }} auditors in this view</span><label data-native-select>Rows <select class="form-control" data-auditor-rows aria-label="Rows per page">@foreach([10,25,50,75,100] as $size)<option @if($size===25)selected @endif>{{ $size }}</option>@endforeach</select></label></div>
<div class="audit-legacy-content"><div class="audit-table-scroll" tabindex="0" role="region" aria-label="Auditor register">
<table class="table risk-module-table audit-register-table" id="audit-auditor-register" data-audit-roster>
<thead><tr><th data-no-export aria-label="Select auditor"></th><th>Auditor</th><th class="audit-metric-column">Assigned</th><th class="audit-metric-column">Completed</th><th class="audit-metric-column">Findings raised</th><th>Competence &amp; experience</th><th data-no-export>Actions</th></tr></thead><tbody>
    @forelse($data1 as $value)
        <tr data-search="{{ mb_strtolower(implode(' ',[$value->auditorsname,$value->email,$value->certifications_licensing,$value->experience,$value->overall_experience])) }}">
            <td><input type="checkbox" id="{{ $value->id }}1" data-audit-record-id="{{ $value->id }}" name="id[]" aria-label="Select {{ $value->auditorsname }}"></td>
            <td><div class="audit-table-person"><img class="avatar" src="{{ $value->user ? $value->user->avatar_path : asset('/images/avatar10.jpg') }}" alt=""><div><strong>{{ $value->auditorsname }}</strong>@if($value->user)@include('shared.people.badges', ['badgeEmployeeId' => $value->user->id])@endif<small>{{ $value->email }}</small></div></div></td>
            @foreach(['assigned','completed','findings'] as $metric)
            <td class="audit-metric-column" data-label="{{ ['assigned'=>'Assigned','completed'=>'Completed','findings'=>'Findings raised'][$metric] }}" title="{{ $auditorActivity[$value->id]['scope']??'Accessible records' }} · lifetime totals"><strong>{{ isset($auditorActivity[$value->id][$metric])?number_format($auditorActivity[$value->id][$metric]):'—' }}</strong></td>
            @endforeach
            <td><span>{{ $value->certifications_licensing??'Qualifications not recorded' }}</span><small>Audit experience: {{ $value->experience?:'Not recorded' }}@if($value->overall_experience??null) · Overall: {{ $value->overall_experience }}@endif</small></td>
            <td><div class="btn-group audit-row-actions">
                <a href="{{ route('user.viewAudit',$value->id) }}" class="btn btn-alt-primary audit-view-button" data-audit-preview data-preview-title="Auditor details" title="View auditor" aria-label="View {{ $value->auditorsname }}">@include('user.audit.shared.icon',['auditIcon'=>'eye'])</a>
                @if($canEditAuditors)
                    <div class="dropdown"><button type="button" class="btn btn-alt-primary" data-toggle="dropdown" aria-label="More actions for {{ $value->auditorsname }}">@include('user.audit.shared.icon',['auditIcon'=>'more'])</button><div class="dropdown-menu dropdown-menu-right">
                    @if($value->user)<a class="dropdown-item" href="{{ url('/user/internalaudit/editauditor?val='.$value->id) }}">Edit auditor</a>@else<a class="dropdown-item" href="#" data-toggle="modal" data-target="#doNotAllowEdit">Edit auditor</a>@endif
                    </div></div>
                @endif
            </div></td>
        </tr>
    @empty<tr><td colspan="7" class="audit-local-empty">No auditors recorded.</td></tr>@endforelse
</tbody></table></div></div>
<p class="audit-help audit-roster-scope">Lifetime totals from accessible records. Shared audits count for each assigned auditor. “—” means the finding reporter could not be verified.</p>
<div class="audit-table-footer" data-auditor-footer></div>
</section>
<div class="modal fade" id="doNotAllowEdit" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="auditor-edit-unavailable"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title" id="auditor-edit-unavailable">Auditor profile unavailable</h2><button type="button" class="close" data-dismiss="modal" aria-label="Close">×</button></div><div class="modal-body">This auditor is not linked to an active user profile. Contact your administrator to review the user account.</div></div></div></div>
</div>
<script defer src="{{ asset('js/audit-auditor-register.js') }}?v={{ filemtime(public_path('js/audit-auditor-register.js')) }}"></script>
@endsection
