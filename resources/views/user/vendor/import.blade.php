@extends('layouts.backend')

@section('content')
<div class="content cgbod-form risk-register risk-module-page vendor-page">
    @include('user.vendor.workspace-header', ['vendorTitle' => 'Import vendors', 'vendorEmbeddedHeader' => true])
    <div class="admin-home vendor-page-body">
        <section class="admin-home-panel" aria-labelledby="approved-vendor-import">
            <div class="admin-home-panel-heading">
                <div>
                    <h2 id="approved-vendor-import">Approved supplier list</h2>
                    <p>Upload an Excel file with up to 500 rows. New and matched vendors will be approved and available for evaluation.</p>
                </div>
            </div>
            @if($errors->any())
                <ul class="alert alert-danger pl-4" role="alert">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            @endif
            <a class="btn btn-outline-primary mb-3" href="{{ route('vendor.register-import.template') }}">Download Excel Template</a>
            <form data-vendor-fields method="post" enctype="multipart/form-data" action="{{ route('vendor.register-import.preview') }}">
                @csrf
                <div class="form-group">
                    <label for="vendor-import-file">Vendor spreadsheet</label>
                    <input type="file" class="form-control" name="excel_data" id="vendor-import-file" accept=".xls,.xlsx" required aria-describedby="vendor-import-columns">
                    <small class="form-text text-muted" id="vendor-import-columns">
                        Required columns are Vendor Name, Email, Product Service, and Frequency of Evaluation.
                        Use the template’s Instructions sheet for accepted values and optional fields.
                    </small>
                </div>
                <button class="btn btn-outline-primary" type="submit">Preview import</button>
                <button class="btn btn-primary" type="submit" formaction="{{ route('vendor.register-import.save') }}">Import vendor records</button>
                <a class="btn btn-link" href="{{ route('vendor.index') }}">Back to register</a>
            </form>
        </section>
    </div>
</div>
@endsection
