@once
<link rel="stylesheet" href="{{ asset('css/compliance-workspace.css') }}?v={{ sha1_file(public_path('css/compliance-workspace.css')) }}">
<script defer src="{{ asset('js/compliance-workspace.js') }}?v={{ sha1_file(public_path('js/compliance-workspace.js')) }}"></script>
<script defer src="{{ asset('js/compliance-preview.js') }}?v={{ sha1_file(public_path('js/compliance-preview.js')) }}"></script>
@endonce
@include('shared.forms.section-navigation-assets')
@include('shared.forms.quick-view-assets')
@php($complianceForm=$complianceForm??false)
@php($complianceRegister=!$complianceForm&&!($complianceDetail??false)&&$complianceTab!=='analysis')
<header class="compliance-page-header">
@if($complianceForm || ($complianceDetail ?? false))
    @include('shared.forms.back-link', [
        'backLinkUrl' => $complianceTab === 'licenses' ? route('user.compliance.viewlicensepermit') : route('compliance.register'),
        'backLinkLabel' => $complianceTab === 'licenses' ? 'Back to licences & permits' : 'Back to legal register',
        'backLinkClass' => 'compliance-back',
    ])
@endif
<div class="compliance-heading-row">
<div class="compliance-heading"><span class="compliance-header-icon">@include('user.audit.shared.icon',['auditIcon'=>['licenses'=>'file','analysis'=>'chart'][$complianceTab]??'clipboard'])</span><div>
@include('shared.forms.module-label',['moduleName'=>'Compliance management'])
<h1>{{ $complianceTitle }}</h1>@unless($complianceRegister)<p>{{ $complianceSubtitle }}</p>@endunless</div></div>
<div class="compliance-header-actions">
@if($complianceTab === 'analysis')
    @component('shared.forms.dashboard-export', ['exportId' => 'compliance-overview-export', 'exportButtonClass' => 'compliance-secondary'])
        <button type="button" class="dropdown-item" data-compliance-print>Print / save PDF</button>
    @endcomponent
@endif
@if(!$complianceForm&&!($complianceDetail??false)&&$complianceTab==='legal')<a class="btn compliance-primary" href="{{ url('/user/compliance/add') }}">@include('user.audit.shared.icon',['auditIcon'=>'plus']) Add legal requirement</a>@endif
<button class="btn compliance-secondary" type="button" data-toggle="modal" data-target="#compliance-help">@include('user.audit.shared.icon',['auditIcon'=>'help']) Help</button>
</div></div>
<nav class="compliance-navigation module-section-navigation" data-module-navigation="compliance" aria-label="Compliance Management sections">
@foreach(['legal'=>['Legal register',route('compliance.register'),'clipboard'],'licenses'=>['Licences & permits',route('user.compliance.viewlicensepermit'),'file']] as $key=>$tab)<a href="{{ $tab[1] }}" @if($complianceTab===$key)aria-current="page"@endif>@include('user.audit.shared.icon',['auditIcon'=>$tab[2]]) {{ $tab[0] }}</a>@endforeach
@if(Gate::allows('compliance-analysis-page')||Gate::allows('enable-all'))<a href="{{ url('/user/compliance/companalysis') }}" @if($complianceTab==='analysis')aria-current="page"@endif>@include('user.audit.shared.icon',['auditIcon'=>'chart']) Analysis</a>@endif
</nav></header>
@include('user.compliance.shared.notice')
@if(!$complianceForm&&$complianceTab!=='analysis')
@unless($complianceRegister)
<div class="compliance-toolbar"><div class="compliance-bulk-actions">@yield('complianceBulk')</div><div class="compliance-export-actions">
@if(!($complianceDetail??false))<button type="button" class="btn compliance-secondary" data-compliance-reset hidden>Clear filters</button><div class="dropdown"><button class="btn compliance-secondary dropdown-toggle" type="button" data-toggle="dropdown" aria-expanded="false">Columns @include('user.audit.shared.icon',['auditIcon'=>'chevron'])</button><div class="dropdown-menu dropdown-menu-right module-column-choices" data-compliance-columns></div></div>@endif
@include('user.compliance.shared.export')
</div></div>
@endunless
<form hidden method="post" target="_blank" data-compliance-document-form action="{{ route('compliance.document',['kind'=>$complianceTab==='licenses'?'licenses':'legal','format'=>'pdf']) }}">@csrf<input type="hidden" name="selection" value="1">@if($complianceDetail??false)<input type="hidden" name="detail" value="1">@endif</form>
@endif
@include('user.compliance.shared.help')
