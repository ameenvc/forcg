@extends('admin.nav')

@section('content')
@include('shared.forms.assets')
<link rel="stylesheet" href="{{ asset('css/admin-home.css') }}?v={{ filemtime(public_path('css/admin-home.css')) }}">
<link rel="stylesheet" href="{{ asset('css/vendor-workspace.css') }}?v={{ filemtime(public_path('css/vendor-workspace.css')) }}">

@php
    $roles = ['End User' => 'End user', 'HSE' => 'System & compliance', 'Procurement' => 'Supply chain'];
    $types = ['Product', 'Service Provider'];
@endphp
<div class="content admin-home vendor-criteria-page">
    <header class="admin-home-header">
        <div>
            <p class="admin-home-eyebrow">Vendor management</p>
            <h1>Evaluation scoring criteria</h1>
            <p>Set the questions and weights for each evaluator role. New evaluations use these settings.</p>
        </div>
        <form method="post" action="{{ url('admin/insertqstns') }}">
            @csrf
            <input type="hidden" name="operation" value="restore_defaults">
            <button type="submit" class="btn btn-outline-primary">Restore missing defaults</button>
        </form>
    </header>

    @if(session('msg') || session('message'))<p class="alert alert-success" role="status">{{ session('msg') ?? session('message') }}</p>@endif
    @if(session('errmsg'))<p class="alert alert-danger" role="alert">{{ session('errmsg') }}</p>@endif
    @if($errors->any())
        <ul class="alert alert-danger" role="alert">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
    @endif

    @foreach($types as $type)
        @php
            $panel = $loop->index;
            $rows = $criteria->get(strtolower($type), collect());
            $configured = $rows->filter(function ($row) { return (int) $row->score > 0; })
                ->map(function ($row) { return strtolower(trim((string) $row->filled_by)); })->unique();
            $missing = collect($roles)->reject(function ($label, $role) use ($configured) {
                return $configured->contains(strtolower($role));
            });
        @endphp
        <section class="admin-home-panel" aria-labelledby="vendor-criteria-title-{{ $panel }}">
            <div class="admin-home-panel-heading">
                <div>
                    <h2 id="vendor-criteria-title-{{ $panel }}">{{ $type }}</h2>
                    <p>{{ $rows->count() }} {{ $rows->count() === 1 ? 'criterion' : 'criteria' }} · {{ count($roles) - $missing->count() }}/{{ count($roles) }} roles configured</p>
                </div>
                @include('shared.tables.workflow-status', ['workflowStatus' => $missing->isEmpty() ? 'Ready' : 'Setup required', 'workflowTone' => $missing->isEmpty() ? 'success' : 'warning'])
            </div>
            @if($missing->isNotEmpty())<p class="alert alert-warning">Missing scoring criteria for {{ $missing->implode(', ') }}.</p>@endif
            <details class="vendor-criteria-add">
                <summary class="btn btn-outline-primary">Add criterion</summary>
                <form class="vendor-criteria-add-form" method="post" action="{{ url('admin/insertqstns') }}">
                    @csrf
                    <input type="hidden" name="type" value="{{ $type }}">
                    <label>Question<input class="form-control" name="qstn" maxlength="255" required></label>
                    <label>Weight<input class="form-control" type="number" name="score" min="1" max="100" required></label>
                    <label>Evaluator role
                        <select class="form-control" name="fill" required>
                            @foreach($roles as $role => $label)<option value="{{ $role }}">{{ $label }}</option>@endforeach
                        </select>
                    </label>
                    @if($criticalCriteriaReady)<label>Critical vendor minimum<input class="form-control" type="number" name="critical_min_rating" min="1" max="4" placeholder="Optional"></label>@endif
                    <button type="submit" class="btn btn-primary">Add criterion</button>
                </form>
            </details>

            <div class="table-responsive">
                <table class="table table-vcenter vendor-criteria-table">
                    <thead><tr><th scope="col">Question</th><th scope="col">Weight</th><th scope="col">Evaluator role</th>@if($criticalCriteriaReady)<th scope="col">Critical vendor minimum</th>@endif<th scope="col">Actions</th></tr></thead>
                    <tbody>
                        @forelse($rows as $criterion)
                            @php
                                $formId = 'vendor-criterion-'.$criterion->id;
                                $criterionRole = strtolower(trim((string) $criterion->filled_by));
                            @endphp
                            <tr>
                                <td><textarea class="form-control" rows="2" name="qstn" form="{{ $formId }}" maxlength="255" required aria-label="Question {{ $loop->iteration }}">{{ $criterion->question }}</textarea></td>
                                <td><input type="number" class="form-control" name="score" form="{{ $formId }}" min="1" max="100" required value="{{ $criterion->score }}" aria-label="Weight for question {{ $loop->iteration }}"></td>
                                <td><select class="form-control" name="fill" form="{{ $formId }}" required aria-label="Role for question {{ $loop->iteration }}">
                                    @unless(in_array($criterionRole, array_map('strtolower', array_keys($roles)), true))
                                        <option value="" selected>Select role</option>
                                    @endunless
                                    @foreach($roles as $role => $label)<option value="{{ $role }}" @if($criterionRole === strtolower($role)) selected @endif>{{ $label }}</option>@endforeach
                                </select></td>
                                @if($criticalCriteriaReady)
                                    <td><input type="number" class="form-control" name="critical_min_rating" form="{{ $formId }}" min="1" max="4" value="{{ $criterion->critical_min_rating }}" aria-label="Critical vendor minimum for question {{ $loop->iteration }}" placeholder="Optional"></td>
                                @endif
                                <td><div class="vendor-criteria-row-actions">
                                    <form id="{{ $formId }}" method="post" action="{{ url('admin/updateqstns') }}">
                                        @csrf
                                        <input type="hidden" name="id" value="{{ $criterion->id }}">
                                        <input type="hidden" name="type1" value="{{ $type }}">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                                    </form>
                                    <form method="post" action="{{ url('admin/updateqstns') }}" onsubmit="return confirm('Delete this scoring criterion?')">
                                        @csrf
                                        <input type="hidden" name="operation" value="delete">
                                        <input type="hidden" name="id" value="{{ $criterion->id }}">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete question {{ $loop->iteration }}"><i class="fa fa-trash" aria-hidden="true"></i></button>
                                    </form>
                                </div></td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $criticalCriteriaReady ? 5 : 4 }}" class="text-center">No criteria configured. Add a criterion or restore the defaults.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach

    <section class="admin-home-panel" aria-labelledby="vendor-import-title">
        <h2 id="vendor-import-title">Import approved vendors</h2>
        <a class="btn btn-outline-primary mb-3" href="{{ route('admin.vendor.import-template') }}">Download Excel Template</a>
        <form method="post" action="{{ route('admin.vendor.excel_upload') }}" enctype="multipart/form-data">
            @csrf
            <div class="vendor-criteria-add-form">
                <label>Supplier list<input class="form-control" type="file" name="excel_data" accept=".xlsx,.xls" required></label>
                <button class="btn btn-outline-primary" type="submit" formaction="{{ route('admin.vendor.import-preview') }}">Preview import</button>
                <button class="btn btn-primary" type="submit">Import vendor records</button>
            </div>
        </form>
        <details class="mt-3">
            <summary>Spreadsheet format</summary>
            <p>Use one worksheet with no merged cells. Vendor name, product/service, evaluation frequency and email are required.</p>
            <p>The template’s Instructions sheet lists required fields, accepted values, and date formats.</p>
        </details>
    </section>
</div>
@endsection
