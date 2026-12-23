@extends('layouts.backend')
@section('content')
<div class="content cgbod-form risk-register risk-module-page vendor-page vendor-queue-page">
    @include('user.vendor.workspace-header', ['vendorTitle' => 'Evaluations awaiting approval', 'vendorEmbeddedHeader' => true])
<div class="admin-home vendor-page-body">
    <section class="admin-home-panel">
        @include('user.vendor.cycle-approval-table')
</section>
</div>
</div>
@endsection
