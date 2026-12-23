<div class="dropdown assessment-overview-export">
    <button type="button" id="assessment-analysis-export" class="btn btn-outline-primary risk-header-button dropdown-toggle"
        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
        <i class="fa fa-download mr-1" aria-hidden="true"></i>Export overview
    </button>
    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="assessment-analysis-export">
        @foreach(['pdf' => 'PDF document', 'word' => 'Word document', 'csv' => 'Data spreadsheet (CSV)', 'print' => 'Print overview'] as $format => $label)
            <a class="dropdown-item" href="{{ url()->current().'?'.http_build_query($exportFilters + ['export' => $format]) }}"
                @if($format === 'print') target="_blank" rel="noopener" @endif>{{ $label }}</a>
        @endforeach
    </div>
</div>
