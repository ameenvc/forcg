<div class="dropdown context-export d-print-none">
    <button class="btn btn-outline-primary risk-header-button dropdown-toggle" type="button" id="context-export-{{ $exportId }}" data-toggle="dropdown" aria-expanded="false">
        @include('user.audit.shared.icon', ['auditIcon' => 'download']) Export
    </button>
    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="context-export-{{ $exportId }}">
        @foreach(['pdf' => 'PDF (.pdf)', 'word' => 'Word (.docx)', 'excel' => 'Excel (.xlsx)', 'print' => 'Print view'] as $format => $label)
            <a class="dropdown-item" href="{{ \App\Services\ContextRegister::exportUrl($kind, $format, $exportFilters) }}">{{ $label }}</a>
        @endforeach
    </div>
</div>
