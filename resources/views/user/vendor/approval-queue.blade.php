@extends('layouts.backend')
@section('content')
<div class="content cgbod-form risk-register risk-module-page vendor-page vendor-queue-page">
    @include('user.vendor.workspace-header', ['vendorTitle' => 'Vendor approvals', 'vendorEmbeddedHeader' => true])
    <div class="admin-home vendor-page-body">
        <section class="admin-home-panel">
            @if(session('msg'))
                <p class="alert alert-success" role="status">{{ session('msg') }}</p>
            @endif
            <form class="form-row align-items-end mb-3" method="get" action="{{ route('vendor.approvals') }}" role="search" aria-label="Filter vendor approvals">
                <div class="form-group col-sm-5 mb-2">
                    <label for="vendor-approval-search">Search vendors</label>
                    <input id="vendor-approval-search" type="search" name="q" class="form-control" maxlength="200" value="{{ $filters['q'] ?? '' }}" placeholder="Vendor name or ID">
                </div>
                <div class="form-group col-sm-4 mb-2">
                    <label for="vendor-approval-stage">Approval stage</label>
                    <select id="vendor-approval-stage" name="approval" class="form-control">
                        <option value="">All stages</option>
                        @foreach($stages as $stage => $label)
                            <option value="{{ $stage }}" @if(($filters['approval'] ?? '') === $stage) selected @endif>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-sm-auto mb-2">
                    <button type="submit" class="btn btn-primary">Apply filters</button>
                    @if(array_filter($filters))
                        <a href="{{ route('vendor.approvals') }}" class="btn btn-outline-primary">Clear</a>
                    @endif
                </div>
            </form>
            @include('user.vendor.vendor-approval-table')
</section>
    </div>
</div>
@endsection
