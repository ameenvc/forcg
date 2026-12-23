@extends('admin.nav')
@section('content')
<div class="content record-workflow" data-record-workflow-module="calibration">
    @include('user.calibration._import-form', ['uploadUrl' => url('/admin/upload/caldetails')])
</div>
@endsection
