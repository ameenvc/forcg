<div class="dropdown d-print-none">
    <button type="button" class="btn btn-outline-primary risk-header-button corrective-overview-tool dropdown-toggle" id="corrective-overview-export" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
        @include('user.audit.shared.icon', ['auditIcon' => 'download']) <span data-corrective-export-label>Export</span>
    </button>
    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="corrective-overview-export">
        <button class="dropdown-item" type="button" data-corrective-export="pptx">PowerPoint with charts (.pptx)</button>
        <button class="dropdown-item" type="button" data-corrective-export="print">Print / save PDF with charts</button>
        <div class="dropdown-divider"></div>
        <button class="dropdown-item" type="button" data-corrective-export="csv">Data spreadsheet (.csv)</button>
        <button class="dropdown-item" type="button" data-corrective-export="word">Word report with graphs (.docx)</button>
        <div class="dropdown-divider"></div>
        <button class="dropdown-item" type="button" data-corrective-select="all">Select all graphs</button>
        <button class="dropdown-item" type="button" data-corrective-select="none">Clear graph selection</button>
    </div>
</div>
<button class="btn btn-outline-primary risk-header-button corrective-overview-tool d-print-none" type="button" data-toggle="modal" data-target="#corrective-overview-review">
    @include('user.audit.shared.icon', ['auditIcon' => 'sparkles']) AI review
</button>
<button class="btn btn-outline-primary risk-header-button corrective-overview-tool d-print-none" type="button" data-toggle="modal" data-target="#corrective-overview-help">
    @include('user.audit.shared.icon', ['auditIcon' => 'help']) Help
</button>
