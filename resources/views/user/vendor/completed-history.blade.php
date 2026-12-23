@extends('layouts.backend')
@section('content')
<div class="content cgbod-form risk-register risk-module-page vendor-page">
    @include('user.vendor.workspace-header', ['vendorTitle' => 'Evaluation history', 'vendorEmbeddedHeader' => true])
    <div class="admin-home vendor-page-body">
        <div class="admin-home-panel-heading">
            <h2>{{ $vendor->vendor_name }}</h2>
            <a class="btn btn-outline-primary" href="{{ route('vendor.detail', $vendor->id) }}">Vendor details</a>
        </div>
        @include('user.vendor.completed-evaluations')
    </div>
</div>
@endsection
