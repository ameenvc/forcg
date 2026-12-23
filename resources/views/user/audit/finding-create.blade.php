@extends('layouts.multiselect')
@section('content')
<div class="content risk-module-page audit-workspace audit-catalog">
@include('user.audit.shared.header',['auditTitle'=>'Add audit finding','auditTab'=>'findings','auditShowSchedule'=>false,'auditDetail'=>true,'auditBackUrl'=>route('action.viewlist'),'auditBackLabel'=>'Findings register'])
@include('user.audit.shared.ncr-workflow',['workflowFinding'=>null])
<section class="audit-panel"><div class="audit-panel-heading"><div><h2>Choose the audit</h2><p>The finding’s department and reference come from the selected audit schedule.</p></div></div><form class="audit-inline-search" method="get"><label class="sr-only" for="finding-audit-search">Search audits</label><input class="form-control" id="finding-audit-search" type="search" name="q" value="{{ $filters['q']??'' }}" placeholder="Search audit reference or department"><button class="btn audit-secondary" type="submit">Search</button></form>
<div class="audit-table-scroll mt-3" tabindex="0" role="region" aria-label="Choose an audit for this finding"><table class="table audit-register-table"><thead><tr><th>Audit</th><th>Department</th><th>Scheduled date</th><th>Audit stage</th><th>Action</th></tr></thead><tbody>
@forelse($audits as $audit)<tr><td><a data-record-reference class="module-record-reference audit-record-reference" href="{{ route('audit.record',$audit->id) }}">{{ \App\Services\AuditPresentation::auditReference($audit) }}</a></td><td>{{ $audit->departmentname }}</td><td>{{ $audit->date?:'Not recorded' }}</td><td>@include('shared.tables.workflow-status', ['workflowStatus' => $audit->status])</td><td><a class="btn audit-primary" href="{{ url('/user/actionsystem/addauditobservation?val='.$audit->id) }}">Record finding @include('user.audit.shared.icon',['auditIcon'=>'arrow-right'])</a></td></tr>
@empty<tr><td colspan="5"><div class="audit-empty"><h2>No matching audits available</h2><p>Search another reference or ask the audit coordinator to confirm your assignment.</p></div></td></tr>@endforelse
</tbody></table></div><p class="audit-help">Shows up to 200 recent audits you can access. Search to find an older audit.</p></section>
</div>
@endsection
