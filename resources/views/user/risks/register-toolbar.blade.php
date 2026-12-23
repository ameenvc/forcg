@php
    $canEdit = app(\App\Services\ModuleWorkflowAccess::class)->permission('edit-risk');
    $canArchive = app(\App\Services\ModuleWorkflowAccess::class)->permission('delete-risk');
@endphp
<div class="register-toolbar">
    <label class="register-search"><i class="fa fa-search" aria-hidden="true"></i><span class="sr-only">Search risk register</span><input type="search" id="risk-register-search" placeholder="Search risks, IDs, or owners…" autocomplete="off"></label>
    <div class="register-toolbar-actions">
        <button type="button" id="risk-register-ai-toggle" class="btn btn-primary register-toolbar-trigger register-ai-trigger" aria-expanded="false" aria-controls="risk-register-ai"><i class="fa fa-magic mr-1" aria-hidden="true"></i>AI review</button>
        <details class="register-menu"><summary class="register-toolbar-trigger">Columns <i class="fa fa-chevron-down ml-1" aria-hidden="true"></i></summary><div class="register-menu-body module-column-choices">
            @foreach([5 => 'Risk group', 6 => 'Risk area', 9 => 'Risk owner', 10 => 'Response', 11 => 'Process stage'] as $column => $label)
                <label><input type="checkbox" data-register-column="{{ $column }}" checked> {{ $label }}</label>
            @endforeach
        </div></details>
        <details class="register-menu"><summary class="register-toolbar-trigger"><i class="fa fa-download mr-1" aria-hidden="true"></i>Export <i class="fa fa-chevron-down ml-1" aria-hidden="true"></i></summary><div class="register-menu-body">
            <small>Exports the matching risks.</small>
            @foreach(['pdf' => 'PDF document', 'excel' => 'Excel workbook', 'word' => 'Word document'] as $format => $label)
            <a href="{{ route('risk.exportData', $format) }}" data-export-base="{{ route('risk.exportData', $format) }}" class="export-link">{{ $label }}</a>
            @endforeach
        </div></details>
    </div>
</div>
<div class="register-view-options">
    @if($canArchive)<a href="{{ route('risk.archived') }}">Archived risks</a>@endif
    @include('user.risks.register-rating-tabs')
    <button type="button" id="risk-clear-filters" hidden>Clear search &amp; filters</button>
    @if(request('rank') || request('riskgroup'))<a href="{{ route('risk.index') }}">Clear page filters</a>@endif
    <label>Rows<select id="risk-register-length"><option>25</option><option>50</option><option>75</option><option>100</option><option>1000</option></select></label>
</div>
<div id="risk-selection-bar" class="register-selection-bar module-standard-selection" hidden>
    <strong id="risk-selected-count">0 selected</strong><span id="risk-selected-note"></span>
    <button type="button" id="risk-clear-selection" class="module-selection-clear">Clear selection</button>
    @if($canEdit || $canArchive)
        @component('shared.record-management-menu')
                @if($canEdit)<button type="button" id="edit" class="module-record-management-action"><i class="fa fa-edit" aria-hidden="true"></i> Edit</button>@endif
                @if($canArchive)<button type="button" id="del" class="module-record-management-action"><i class="fa fa-archive" aria-hidden="true"></i> Archive</button>@endif
        @endcomponent
    @endif
</div>
