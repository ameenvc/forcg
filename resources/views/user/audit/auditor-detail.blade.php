@extends('layouts.multiselect')
@section('content')
<div class="content risk-module-page audit-workspace audit-catalog">
@include('user.audit.shared.header',['auditTitle'=>'Auditor details','auditSubtitle'=>$auditor->auditorsname,'auditTab'=>'auditors','auditDetail'=>true,'auditShowSchedule'=>false,'auditBackUrl'=>route('internalaudit.auditorslist'),'auditBackLabel'=>'Auditors'])
<div class="audit-detail-toolbar">@include('user.audit.shared.export-menu',['exportKind'=>'auditor','exportParameters'=>['id'=>$auditor->id]])</div>
<section class="audit-panel">@include('user.audit.auditor-card')</section>
</div>
@endsection
