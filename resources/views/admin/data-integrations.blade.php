@extends('admin.nav')

@section('content')
<link rel="stylesheet" href="{{ asset('css/admin-home.css') }}?v={{ filemtime(public_path('css/admin-home.css')) }}">
<div class="content risk-module-page admin-home">
    <header class="admin-home-header">
        <div>
            <p class="admin-home-eyebrow">Administration</p>
            <h1>Data integrations</h1>
            <p>Prepare data from external applications for future use in cgbod.</p>
        </div>
        <a class="btn btn-outline-primary" href="{{ route('admin.successlogin') }}"><i class="fa fa-arrow-left" aria-hidden="true"></i> Admin overview</a>
    </header>

    <section class="admin-home-panel mb-3" aria-labelledby="vendor-master-preview">
        <div class="admin-home-panel-heading">
            <div>
                <h2 id="vendor-master-preview">Vendor master API preview</h2>
                <p>Compare up to 500 source records with cgbod by legal entity and vendor account number. Previewing does not update either system.</p>
            </div>
        </div>
        @if($vendorPreviewReady)
            <form method="post" action="{{ route('admin.data-integrations.vendors.preview') }}#vendor-master-preview">
                @csrf
                <p>Legal entity <strong>{{ $vendorPreviewEntity }}</strong></p>
                <button type="submit" class="btn btn-primary">Run vendor preview</button>
            </form>
        @else
            <p class="mb-0">Connection setup is required. Ask the deployment administrator to configure the source endpoint and legal entity.</p>
        @endif
        @if($vendorPreviewError)
            <p class="alert alert-danger mt-3" role="alert">{{ $vendorPreviewError }}</p>
        @elseif($vendorPreviewRows !== null)
            <p class="mt-3" role="status">{{ count($vendorPreviewRows) }} source records checked.</p>
            @if($vendorPreviewRows)
                <div class="table-responsive">
                    <table class="table table-vcenter mb-0">
                        <thead><tr>
                            <th scope="col">Legal entity</th><th scope="col">Vendor account</th>
                            <th scope="col">Source name</th><th scope="col">Current cgbod record</th><th scope="col">Match result</th>
                        </tr></thead>
                        <tbody>
                            @foreach($vendorPreviewRows as $row)
                                <tr>
                                    <td>{{ $row['entity'] ?? '—' }}</td><td>{{ $row['number'] ?? '—' }}</td>
                                    <td>{{ $row['name'] ?? '—' }}</td>
                                    <td>@if($row['vendor']) VEN{{ $row['vendor']->id }} · {{ $row['vendor']->vendor_name }} @else — @endif</td>
                                    <td>{{ $row['status'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </section>

    <section class="admin-home-panel mb-3" aria-labelledby="integration-api">
        <div class="admin-home-panel-heading">
            <div><h2 id="integration-api"><i class="fa fa-plug mr-1" aria-hidden="true"></i> Live API</h2><p>Prepare a connection brief for the team that manages the source application.</p></div>
        </div>
        <form id="integration-api-plan">
            <div class="row">
                <div class="form-group col-md-4">
                    <label for="api-source">Source application</label>
                    <input class="form-control" id="api-source" name="source" maxlength="120" required placeholder="e.g. Dynamics 365">
                </div>
                <div class="form-group col-md-4">
                    <label for="api-destination">cgbod destination</label>
                    <select class="form-control" id="api-destination" name="destination" required>
                        @foreach($destinations as $key => $destination)
                            <option value="{{ $key }}">{{ $destination['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-4">
                    <label for="api-authentication">Authentication method</label>
                    <select class="form-control" id="api-authentication" name="authentication" required>
                        <option value="">Choose a method</option>
                        <option value="oauth2">OAuth 2.0</option>
                        <option value="api-key">API key</option>
                        <option value="service-account">Service account</option>
                        <option value="to-be-confirmed">To be confirmed</option>
                    </select>
                </div>
                <div class="form-group col-md-8">
                    <label for="api-endpoint">Read-only API endpoint</label>
                    <input type="url" class="form-control" id="api-endpoint" name="endpoint" maxlength="1024" required placeholder="https://api.example.com/employees" aria-describedby="api-endpoint-help">
                    <small id="api-endpoint-help" class="form-text text-muted">Use an HTTPS URL without query parameters or credentials.</small>
                </div>
                <div class="form-group col-md-4">
                    <label for="api-entity">Company or legal entity</label>
                    <input class="form-control" id="api-entity" name="legal_entity" maxlength="120">
                </div>
                <div class="form-group col-md-4">
                    <label for="api-record-id">Stable record ID field</label>
                    <input class="form-control" id="api-record-id" name="record_id_field" maxlength="120" placeholder="e.g. employeeId">
                </div>
                <div class="form-group col-md-4">
                    <label for="api-change-field">Last modified field</label>
                    <input class="form-control" id="api-change-field" name="last_modified_field" maxlength="120" placeholder="e.g. updatedAt">
                </div>
                <div class="form-group col-md-4">
                    <label for="api-status-field">Active status field</label>
                    <input class="form-control" id="api-status-field" name="active_status_field" maxlength="120" placeholder="e.g. isActive">
                </div>
            </div>
            <p class="text-muted">The brief downloads to your device. Leave tokens, passwords, and client secrets out of it.</p>
            <button class="btn btn-primary" type="submit"><i class="fa fa-download" aria-hidden="true"></i> Download API setup brief</button>
        </form>
    </section>

    <section class="admin-home-panel" aria-labelledby="integration-destinations">
        <div class="admin-home-panel-heading">
            <div><h2 id="integration-destinations">Prepare a source file</h2><p>Share a template with the team that manages the source application.</p></div>
        </div>
        <div class="row">
            @foreach($destinations as $key => $destination)
                <div class="col-md-4 mb-3">
                    <article class="admin-home-panel h-100">
                        <div class="admin-home-panel-heading">
                            <div>
                                <h3 class="h5"><i class="fa fa-{{ $destination['icon'] }} mr-1" aria-hidden="true"></i> {{ $destination['name'] }}</h3>
                                <p>{{ $destination['description'] }}</p>
                            </div>
                        </div>
                        <a class="btn btn-outline-primary" href="{{ route('admin.data-integrations.template', ['destination' => $key]) }}"><i class="fa fa-download" aria-hidden="true"></i> Download CSV template</a>
                    </article>
                </div>
            @endforeach
        </div>
        <p class="mb-0">For future setup, confirm a stable external ID, the legal entity, and how the source marks inactive records.</p>
    </section>
</div>
<script src="{{ asset('js/data-integration-planning.js') }}?v={{ filemtime(public_path('js/data-integration-planning.js')) }}" defer></script>
@endsection
