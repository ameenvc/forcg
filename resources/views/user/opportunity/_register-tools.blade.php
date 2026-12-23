<div class="record-table-actions cgbod-form" data-record-table-actions hidden>
    <details class="register-menu" data-opportunity-columns>
        <summary class="register-toolbar-trigger">Columns <i class="fa fa-chevron-down ml-1" aria-hidden="true"></i></summary>
        <div class="register-menu-body module-column-choices" data-opportunity-column-choices></div>
    </details>
    <details class="register-menu">
        <summary class="register-toolbar-trigger"><i class="fa fa-download mr-1" aria-hidden="true"></i>Export <i class="fa fa-chevron-down ml-1" aria-hidden="true"></i></summary>
        <div class="register-menu-body">
            <small>Exports the matching opportunities.</small>
            @foreach (['pdf' => 'PDF document', 'excel' => 'Excel workbook', 'word' => 'Word document'] as $format => $label)
                <a href="{{ route('opportunity.exportData', $format) }}" data-record-export-table="{{ $opportunityTableId }}">{{ $label }}</a>
            @endforeach
            <button type="button" class="opportunity-print-option" onclick="window.print()">Print current page</button>
        </div>
    </details>
</div>
