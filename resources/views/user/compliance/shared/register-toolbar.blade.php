<div class="compliance-register-tools" data-compliance-register-tools data-compliance-native-tools>
    <label class="compliance-register-search"><span data-compliance-search-icon aria-hidden="true">@include('user.audit.shared.icon',['auditIcon'=>'search'])</span><span class="sr-only">Search register records</span><input type="search" data-compliance-search placeholder="Search {{ $registerKind==='licenses'?'licences, IDs or responsible people':'legal requirements, IDs or owners' }}…" autocomplete="off"></label>
    <div class="compliance-export-actions">
        <div class="dropdown"><button class="btn compliance-secondary" type="button" data-toggle="dropdown" aria-expanded="false" aria-haspopup="true">Columns @include('user.audit.shared.icon',['auditIcon'=>'chevron'])</button><div class="dropdown-menu dropdown-menu-right module-column-choices" data-compliance-columns></div></div>
        @include('user.compliance.shared.export',['compactRegisterExport'=>true])
    </div>
</div>
<div class="compliance-register-controls" data-compliance-register-controls>
    {{ $slot }}
    <button type="button" class="btn compliance-secondary compliance-clear-filters" data-compliance-reset hidden>Clear filters</button>
    <label class="compliance-register-length">Rows<select data-compliance-length aria-label="Rows per page">@foreach([10,25,50,100] as $length)<option value="{{ $length }}" @if($length===25)selected @endif>{{ $length }}</option>@endforeach</select></label>
</div>
<div class="compliance-bulk-actions register-selection-bar module-standard-selection" data-compliance-selection hidden>
    <strong data-compliance-selection-count aria-live="polite"></strong>
    <button type="button" class="module-selection-clear" data-compliance-selection-clear>Clear selection</button>
    @yield('complianceBulk')</div>
