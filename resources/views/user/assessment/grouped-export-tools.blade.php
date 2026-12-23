@php
    $exportBase = $exportBase ?? request()->url();
    $exportFilters = $exportFilters ?? array_merge(request()->only(['department', 'status', 'rating', 'sort', 'from', 'to', 'owner', 'q']), ['layout' => 'grouped', 'items' => 1]);
    $exportMenuId = $exportMenuId ?? 'assessment-export';
    $groupedExport = ($exportFilters['layout'] ?? '') === 'grouped';
@endphp
<a class="{{ $assessmentExportButtonClass ?? 'btn btn-outline-primary risk-header-button' }}" target="_blank" rel="noopener"
    href="{{ $exportBase.'?'.http_build_query($exportFilters + ['export' => 'print']) }}" @if($groupedExport) data-grouped-export @endif>
    @include('user.audit.shared.icon', ['auditIcon' => 'print']) Print
</a>
<div class="dropdown">
    <button type="button" class="{{ $assessmentExportButtonClass ?? 'btn btn-outline-primary risk-header-button' }} dropdown-toggle" id="{{ $exportMenuId }}"
        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
        @include('user.audit.shared.icon', ['auditIcon' => 'download']) Export
    </button>
    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="{{ $exportMenuId }}">
        @foreach(['pdf' => 'PDF', 'excel' => 'Excel', 'word' => 'Word', 'csv' => 'CSV'] as $exportType => $label)
            <a class="dropdown-item" href="{{ $exportBase.'?'.http_build_query($exportFilters + ['export' => $exportType]) }}"
                @if($groupedExport) data-grouped-export @endif>{{ $label }}</a>
        @endforeach
    </div>
</div>
