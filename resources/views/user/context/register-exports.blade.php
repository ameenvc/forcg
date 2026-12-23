<details class="register-menu context-export d-print-none">
    <summary><i class="fa fa-download mr-1" aria-hidden="true"></i>Export <i class="fa fa-chevron-down ml-1" aria-hidden="true"></i></summary>
    <div class="register-menu-body">
        <small>Exports the matching records.</small>
        @foreach(['pdf' => 'PDF document', 'excel' => 'Excel workbook', 'word' => 'Word document', 'print' => 'Print view'] as $format => $label)
            <a href="{{ \App\Services\ContextRegister::exportUrl($kind, $format, $exportFilters) }}">{{ $label }}</a>
        @endforeach
    </div>
</details>
