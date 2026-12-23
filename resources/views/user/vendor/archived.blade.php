@extends('layouts.backend')
@section('content')
<link rel="stylesheet" href="{{ asset('css/vendor-workspace.css') }}?v={{ filemtime(public_path('css/vendor-workspace.css')) }}">
<link rel="stylesheet" href="{{ asset('css/admin-home.css') }}?v={{ filemtime(public_path('css/admin-home.css')) }}">
@include('user.vendor.archive-assets')
<div class="content risk-module-page admin-home">
    <header class="admin-home-header">
        <div><p class="admin-home-eyebrow">Vendor Management</p><h1>Archived vendors</h1></div>
        <a class="btn btn-outline-primary" href="{{ route('vendor.index') }}">Back to vendor register</a>
    </header>
    @if(session('msg'))<p class="alert alert-success" role="status">{{ session('msg') }}</p>@endif
    @if($errors->any())<p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>@endif
    <section class="admin-home-panel">
        <div class="table-responsive">
            <table class="table table-vcenter mb-0">
                <thead><tr><th scope="col">Vendor ID</th><th scope="col">Vendor name</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                    @forelse($vendors as $vendor)
                        <tr>
                            <td>VEN{{ $vendor->id }}</td><td><a href="{{ route('vendor.detail', $vendor->id) }}">{{ $vendor->vendor_name }}</a></td>
                            <td><form data-vendor-fields method="post" action="{{ route('vendor.manage-archive', $vendor->id) }}" data-vendor-archive-form>
                                @csrf
                                <input type="hidden" name="operation" value="restore">
                                <input type="hidden" name="reason" value="">
                                <button type="submit" class="btn btn-sm btn-outline-primary">Restore</button>
                            </form></td>
                        </tr>
                    @empty
                        <tr><td colspan="3">No archived vendors.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($vendors->hasPages())<div class="mt-3">{{ $vendors->links() }}</div>@endif
    </section>
</div>
@endsection
