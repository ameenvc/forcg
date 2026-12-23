@extends('layouts.backend')

@section('content')
<div class="content cgbod-form risk-register risk-module-page vendor-page">
    @include('user.vendor.workspace-header', ['vendorTitle' => 'Procurement data', 'vendorEmbeddedHeader' => true])
    <div class="vendor-page-body admin-home">
        <section class="admin-home-panel mb-3">
            @if(session('msg'))<p class="alert alert-success" role="status">{{ session('msg') }}</p>@endif
            @if($errors->any())<p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>@endif
            <h2 class="h5">Import evidence</h2>
            <p>Use the vendor account and legal entity from your ERP. Preview each batch before saving.</p>
            <a class="btn btn-outline-primary mb-3" href="{{ route('vendor.procurement.template') }}">Download CSV template</a>
            <form method="post" action="{{ route('vendor.procurement.save') }}" enctype="multipart/form-data">
                @csrf
                <label for="procurement-evidence">Evidence CSV</label>
                <input id="procurement-evidence" class="form-control mb-3" type="file" name="evidence" accept=".csv,text/csv" required>
                <button class="btn btn-outline-primary" name="operation" value="preview">Preview</button>
                @if(isset($review) && !$review['errors'] && $review['rows'])
                    <button class="btn btn-primary" name="operation" value="save">Save reviewed file</button>
                @endif
            </form>
        </section>
        @isset($review)
            <section class="admin-home-panel">
                <h2 class="h5">Import preview</h2>
                <p>{{ count($review['rows']) }} matched rows · {{ count($review['errors']) }} rows need attention</p>
                @foreach(array_slice($review['errors'], 0, 50, true) as $row => $error)
                    <p class="mb-1">{{ is_int($row) ? 'Row '.$row : ucfirst($row) }} · {{ $error }}</p>
                @endforeach
                @if($review['rows'])
                    <div class="table-responsive">
                        <table class="table risk-module-table">
                            <thead><tr><th>Vendor</th><th>Evidence type</th><th>Source reference</th><th>Date</th></tr></thead>
                            <tbody>
                                @foreach(array_slice($review['rows'], 0, 20) as $row)
                                    <tr><td>VEN{{ $row['vendor_id'] }}</td><td>{{ ucfirst($row['kind']) }}</td><td>{{ $row['source_id'] }}</td><td>{{ $row['event_date'] }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="text-muted mb-0">Shows up to 20 matched rows. Select the same file again to save.</p>
                @endif
            </section>
        @endisset
    </div>
</div>
@endsection
