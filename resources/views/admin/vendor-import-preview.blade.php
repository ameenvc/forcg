@extends(!empty($fromVendorRegister) ? 'layouts.backend' : 'admin.nav')
@section('content')
<link rel="stylesheet" href="{{ asset('css/admin-home.css') }}?v={{ filemtime(public_path('css/admin-home.css')) }}">
<div class="content admin-home">
    <header class="admin-home-header">
        <div><p class="admin-home-eyebrow">Vendor Management</p><h1>Vendor import preview</h1><p>Check matches by vendor account number and legal entity, or by email and scope for files without account numbers. This preview makes no changes.</p></div>
        <a href="{{ !empty($fromVendorRegister) ? route('vendor.register-import') : url('/admin/vendorEvaluationDetails') }}" class="btn btn-outline-primary">Back to vendor import</a>
    </header>
    <section class="admin-home-panel">
        <div class="table-responsive">
            <table class="table table-vcenter mb-0">
                <thead><tr><th scope="col">Row</th><th scope="col">Vendor name</th><th scope="col">Email</th><th scope="col">Scope</th><th scope="col">Match result</th></tr></thead>
                <tbody>
                    @forelse($preview as $row)
                        <tr><td>{{ $row['line'] }}</td><td>{{ $row['name'] }}</td><td>{{ $row['email'] }}</td><td>{{ $row['scope'] }}</td><td>{{ $row['result'] }}</td></tr>
                    @empty
                        <tr><td colspan="5">No vendor rows found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
