@extends('pages.datatables')

@section('content')
@include('shared.forms.assets')
<link rel="stylesheet" href="{{ asset('css/risk-tables.css') }}?v={{ filemtime(public_path('css/risk-tables.css')) }}">
@php
    $pendingList = ($filters['approval'] ?? 'approved') !== 'approved';
    $workflow = app(\App\Services\VendorWorkflow::class);
    $canArchive = $workflow->canArchive();
    $canReviewEvaluation = (auth('admin')->check() || Gate::allows('approve-vendor')) && \Illuminate\Support\Facades\Schema::hasTable('vendor_cycle_decisions');
    $canEdit = auth('admin')->check() || Gate::any(['edit-vendor', 'edit-all']);
    $canRequestEvaluation = !$pendingList && $workflow->canRequestEvaluation();
    $columns = ['number' => 'No.', 'type' => 'Vendor type'] + ($pendingList
        ? ['group' => 'Vendor group', 'scope' => 'Scope', 'added' => 'Date added', 'status' => 'Status']
        : ['frequency' => 'Evaluation frequency', 'status' => 'Status', 'evaluation_type' => 'Evaluation type',
            'request_progress' => 'Submission progress', 'due' => 'Next re-evaluation due', 'last' => 'Last evaluation',
            'result' => 'Evaluation result', 'notes' => 'Follow-up notes']);
    $typeLabels = ['critical' => 'Critical', 'semi_critical' => 'Semi-critical', 'non_critical' => 'Non-critical'];
    $typeTones = ['critical' => 'High', 'semi_critical' => 'Moderate', 'non_critical' => 'Low'];
    $headerFilters = [
        'type' => $vendorTypes->mapWithKeys(function ($type) use ($typeLabels) { return [$type => $typeLabels[$type] ?? $type]; }),
        'group' => ['New' => 'New', 'Existing' => 'Existing'],
        'frequency' => \App\Services\VendorWorkflow::evaluationFrequencies(),
    ] + app(\App\Services\VendorRegister::class)->evaluationFilters($pendingList);
    $hasFilters = (bool) array_filter(\Illuminate\Support\Arr::except($filters, ['rows', 'approval']));
@endphp
<div class="content cgbod-form risk-register risk-module-page vendor-risk-register" data-density="compact" data-vendor-register
     data-edit-url="{{ route('vendor.editv') }}">
    @include('user.vendor.workspace-header', ['vendorTitle' => $pendingList ? 'Vendors awaiting approval' : 'Vendor register', 'vendorRegister' => true])
    <div class="block block-rounded risk-register-card">
        <div class="block-content block-content-full">
            @if(session('msg'))<p class="alert alert-success" role="status">{{ session('msg') }}</p>@endif
            @if($errors->any())<p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>@endif
            <form id="vendor-register-filters" method="get" action="{{ route('vendor.index') }}">
                @if(!empty($filters['approval']))<input type="hidden" name="approval" value="{{ $filters['approval'] }}">@endif
                @foreach(['due_date', 'due_period', 'due_by'] as $dateKey)
                    @if(filled($filters[$dateKey] ?? null))<input type="hidden" name="{{ $dateKey }}" value="{{ $filters[$dateKey] }}">@endif
                @endforeach
                <div class="register-toolbar">
                    <label class="register-search">
                        <i class="fa fa-search" aria-hidden="true"></i><span class="sr-only">Search vendors</span>
                        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="120" placeholder="Search vendors, IDs, or scope…" autocomplete="off">
                    </label>
                    <div class="register-toolbar-actions">
                        <details class="register-menu"><summary class="register-toolbar-trigger">Columns <i class="fa fa-chevron-down ml-1" aria-hidden="true"></i></summary>
                            <div class="register-menu-body module-column-choices">
                                @foreach($columns as $key => $label)
                                    <label><input type="checkbox" data-vendor-column="{{ $key }}" {{ $key === 'number' ? '' : 'checked' }}> {{ $label }}</label>
                                @endforeach
                            </div>
                        </details>
                        <details class="register-menu"><summary class="register-toolbar-trigger"><i class="fa fa-download mr-1" aria-hidden="true"></i>Export <i class="fa fa-chevron-down ml-1" aria-hidden="true"></i></summary>
                            <div class="register-menu-body">
                                <a href="{{ route('vendor.export-register', $filters) }}">All matching vendors (CSV)</a>
                                @if($data->isNotEmpty())
                                    <button class="dropdown-item" type="submit" form="vendor-page-pdf" onclick="return fnCovertTable('pdf')">This page (PDF)</button>
                                    <button class="dropdown-item" type="button" onclick="fnCovertTable('excel')">This page (Excel)</button>
                                    <button class="dropdown-item" type="button" onclick="fnCovertTable('word')">This page (Word)</button>
                                    <button class="dropdown-item" type="button" onclick="fnCovertTable('print')">Print this page</button>
                                @endif
                            </div>
                        </details>
                    </div>
                </div>
                <div class="register-view-options">
                    @if($canArchive)<a href="{{ route('vendor.archived') }}">Archived vendors</a>@endif
                    <nav class="register-rating-tabs" aria-label="Vendor type filters">
                        @foreach(['' => 'All types'] + $typeLabels as $key => $label)
                            <button type="submit" class="register-summary-card" data-vendor-type="{{ $key }}"
                                    data-tone="{{ $typeTones[$key] ?? 'all' }}" aria-pressed="{{ ($filters['type'] ?? '') === $key ? 'true' : 'false' }}">
                                <span class="register-summary-label">{{ $label }}</span>
                                <strong>{{ number_format($key === '' ? $typeCounts->sum() : $typeCounts->get($key, 0)) }}</strong>
                            </button>
                        @endforeach
                    </nav>
                    @if($hasFilters)<a href="{{ route('vendor.index', array_filter(['rows' => $page->perPage(), 'approval' => $filters['approval'] ?? null])) }}">Clear search &amp; filters</a>@endif
                    <label class="ml-auto">Rows<select name="rows" data-vendor-rows>
                        @foreach([25, 50, 75, 100] as $size)<option value="{{ $size }}" {{ $page->perPage() === $size ? 'selected' : '' }}>{{ $size }}</option>@endforeach
                    </select></label>
                </div>
            </form>
            <form id="vendor-page-pdf" method="post" action="{{ url('/user/convert/file/tvalue1') }}">
                @csrf
                <input type="hidden" id="tvalue1" name="tvalue1">
            </form>
            <div class="register-selection-bar module-standard-selection" data-vendor-selection hidden>
                <strong data-vendor-selected-count aria-live="polite">0 selected</strong>
                <button type="button" class="module-selection-clear" data-vendor-clear>Clear selection</button>
                @if($canEdit || $canArchive || $canRequestEvaluation)
                    @component('shared.record-management-menu')
                        @if($canEdit)<button type="button" class="module-record-management-action" data-vendor-bulk-edit><i class="fa fa-edit" aria-hidden="true"></i> Edit</button>@endif
                        @if($canArchive)<button type="button" class="module-record-management-action" data-vendor-archive><i class="fa fa-archive" aria-hidden="true"></i> Archive</button>@endif
                        @if($canRequestEvaluation)<button type="button" class="module-record-management-action js-request-evaluation"><i class="fa fa-clipboard-list" aria-hidden="true"></i> Request evaluation</button>@endif
                    @endcomponent
                @endif
            </div>
            <div class="risk-table-scroll" tabindex="0" role="region" aria-label="Vendor register table">
                <table id="tabledata" class="risk-module-table table table-vcenter risk-register-table">
                    <thead><tr>
                        <th scope="col"><input type="checkbox" data-vendor-select-page aria-label="Select all vendors on this page" @if($data->isEmpty()) disabled @endif></th>
                        <th scope="col" data-vendor-cell="number" hidden>No.</th>
                        <th scope="col" class="register-col-id">Vendor ID</th>
                        <th scope="col">Vendor name</th>
                        @foreach(\Illuminate\Support\Arr::except($columns, ['number']) as $key => $label)
                            <th scope="col" data-vendor-cell="{{ $key }}" @if($key === 'number') hidden @endif>
                                @if($key === 'due')
                                    @include('user.vendor.due-date-filter', ['dueDates' => $dueDates ?? []])
                                @elseif(isset($headerFilters[$key]))
                                    <select name="{{ $key }}" form="vendor-register-filters" data-vendor-header-filter
                                            class="register-header-filter{{ !empty($filters[$key]) ? ' is-filtered' : '' }}"
                                            aria-label="Filter by {{ strtolower($label) }}">
                                        <option value="">{{ $label }}</option>
                                        @foreach($headerFilters[$key] as $value => $optionLabel)
                                            <option value="{{ $value }}" @if(($filters[$key] ?? '') === (string) $value) selected @endif>{{ $optionLabel }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    {{ $label }}
                                @endif
                            </th>
                        @endforeach
                        <th scope="col">Actions</th>
                    </tr></thead>
                    <tbody>
                        @forelse($data as $vendor)
                            @php
                                $approval = $workflow->approvalStatus($vendor);
                                $state = $vendorProgress[$vendor->id];
                                $summary = $state['request'];
                            @endphp
                            <tr>
                                <td><input type="checkbox" class="js-vendor-item" name="id[]" value="{{ $vendor->id }}" data-approved="{{ $approval === 'approved' && !in_array($summary['label'] ?? '', ['Awaiting evaluations', 'Awaiting approval'], true) ? 'true' : 'false' }}" aria-label="Select {{ $vendor->vendor_name }}"></td>
                                <td data-vendor-cell="number" hidden>{{ $page->firstItem() + $loop->index }}</td>
                                <td><a class="module-record-reference" href="{{ route('vendor.detail', $vendor->id) }}">VEN{{ $vendor->id }}</a></td>
                                <td><a class="register-risk-name" href="{{ route('vendor.detail', $vendor->id) }}">{{ $vendor->vendor_name }}</a></td>
                                <td data-vendor-cell="type">{{ $typeLabels[$vendor->vendor_type] ?? ($vendor->vendor_type ?: '—') }}</td>
                                @if($pendingList)
                                    <td data-vendor-cell="group">{{ $vendor->vendor_group ?: '—' }}</td>
                                    <td data-vendor-cell="scope">{{ $vendor->scope ?: '—' }}</td>
                                    <td data-vendor-cell="added">{{ \App\Helpers\SafetyDisplay::date($vendor->created_at) }}</td>
                                @else
                                <td data-vendor-cell="frequency">{{ \App\Services\VendorWorkflow::evaluationFrequencyLabel($vendor->eval) }}</td>
                                @endif
                                <td data-vendor-cell="status">
                                    @include('shared.tables.workflow-status', ['stageMayWrap' => false, 'workflowStatus' => $state['status'], 'workflowTone' => $state['tone']])
                                </td>
                                @unless($pendingList)
                                <td data-vendor-cell="evaluation_type">{{ $state['evaluation_type'] ?? '—' }}</td>
                                <td data-vendor-cell="request_progress">
                                    @if($summary)
                                        <span class="d-block text-nowrap">{{ $summary['submitted'] }}/{{ $summary['required'] }} roles submitted</span>
                                        @if($summary['due'])<small class="d-block">Due {{ \App\Helpers\SafetyDisplay::date($summary['due']) }}</small>@endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td data-vendor-cell="due">{{ \App\Helpers\SafetyDisplay::date($state['next_due']) }}</td>
                                <td data-vendor-cell="last">{{ $vendor->latest_evaluation_date ? date('d M Y', strtotime($vendor->latest_evaluation_date)) : '—' }}</td>
                                <td data-vendor-cell="result"><span class="badge {{ $vendor->last_evaluation_color ? $vendor->last_evaluation_color.' vendor-evaluation-result' : '' }}">{{ $vendor->last_evaluation_status ?: '—' }}</span></td>
                                <td data-vendor-cell="notes">{{ $vendor->last_evaluation_comment ?: '—' }}</td>
                                @endunless
                                <td class="register-row-actions">@include('user.vendor.register-row-actions')</td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($columns) + 4 }}" class="text-center" data-vendor-empty>{{ $pendingList && !$hasFilters ? 'No vendors are awaiting approval.' : 'No vendors match these filters.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="register-table-footer">
                <span role="status">{{ $page->firstItem() ?? 0 }}–{{ $page->lastItem() ?? 0 }} of {{ number_format($page->total()) }} vendors</span>
                @if($page->hasPages()){{ $page->links() }}@endif
            </div>
        </div>
    </div>
</div>
<input type="hidden" value="a1" id="tabselected">
    @include('exporting.forvendormanagement')
    <dialog id="vendor-register-archive" class="module-selection-dialog" aria-labelledby="vendor-archive-title">
        <h2 id="vendor-archive-title" class="h5">Archive vendor</h2>
        <form>
            <label for="vendor-archive-reason">Reason</label>
            <textarea id="vendor-archive-reason" name="reason" class="form-control" rows="3" maxlength="180" required></textarea>
            <div class="d-flex justify-content-end mt-3">
                <button class="btn btn-outline-primary mr-2" type="button" data-vendor-cancel-archive>Cancel</button>
                <button class="btn btn-danger" type="submit">Archive</button>
            </div>
        </form>
    </dialog>
    @include('shared.forms.quick-view-assets')
    <div id="vendor-quick-view" class="modal fade risk-quick-view" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="vendor-quick-title">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <span class="risk-detail-eyebrow">Vendor details</span>
                        <h2 id="vendor-quick-title" class="modal-title">Vendor quick view</h2>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close vendor details"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body rq-body" data-vendor-preview aria-live="polite"></div>
                <div class="modal-footer rq-footer">
                    <span class="d-flex flex-wrap" data-vendor-preview-actions></span>
                    <button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>
                    <a class="btn rq-button rq-primary" data-vendor-open-full>Open full record <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
                </div>
            </div>
        </div>
    </div>
    <script defer src="{{ asset('js/vendor-quick-view.js') }}?v={{ filemtime(public_path('js/vendor-quick-view.js')) }}"></script>
@if($canRequestEvaluation)
    @include('user.vendor.request-evaluation-dialog')
@endif
<script defer src="{{ asset('js/vendor-register.js') }}?v={{ filemtime(public_path('js/vendor-register.js')) }}"></script>
@endsection
