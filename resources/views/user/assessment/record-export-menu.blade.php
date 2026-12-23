@php
    $exportFilters = array_filter([
        'assessment' => $assessment->Eid ?? $assessment->id,
        'items' => 1,
        'item_sort' => request('item_sort', 'rating'),
        'archived' => $archived ? 1 : null,
    ]);
@endphp
<div class="dropdown">
    <button type="button" class="btn register-toolbar-trigger dropdown-toggle" id="assessment-record-export"
        data-toggle="dropdown" data-display="static" aria-haspopup="true" aria-expanded="false">
        <i class="fa fa-download mr-1" aria-hidden="true"></i>Export <i class="fa fa-chevron-down ml-1" aria-hidden="true"></i>
    </button>
    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="assessment-record-export">
        <small class="d-block px-3 py-1 text-muted">Exports all {{ strtolower($itemName) }} in this assessment.</small>
        @foreach(['pdf' => 'PDF document', 'excel' => 'Excel workbook', 'word' => 'Word document', 'csv' => 'CSV file', 'print' => 'Print'] as $format => $label)
            <a class="dropdown-item" href="{{ $registerUrl.'?'.http_build_query($exportFilters + ['export' => $format]) }}"
                @if($format === 'print') target="_blank" rel="noopener" @endif>{{ $label }}</a>
        @endforeach
    </div>
</div>
