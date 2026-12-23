@include('exporting.browser-branding')
@component('shared.forms.dashboard-export', ['exportId' => 'operational-analysis-export'])
    <button type="button" class="dropdown-item" data-analysis-export-excel>Export data</button>
    <button type="button" class="dropdown-item" data-analysis-export-print>Print / save PDF</button>
    @if(($module ?? '') === 'calibration')
        <button type="button" class="dropdown-item" data-calibration-analysis-ppt>PowerPoint</button>
    @endif
@endcomponent
