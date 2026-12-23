@include('shared.forms.notice-assets')
@once
<link rel="stylesheet" href="{{ asset('css/risk-header-actions.css') }}?v={{ filemtime(public_path('css/risk-header-actions.css')) }}">
@endonce
@php
    $registerPage = $registerPage ?? 'register';
    $pageTitles = ['register' => 'Enterprise risk register', 'mitigation' => 'Risk mitigation actions', 'analysis' => 'Risk Overview', 'closed' => 'Closed risk register', 'criteria' => 'Risk assessment criteria matrix (RACM)'];
    $pageIcons = ['register' => 'fa-shield-alt', 'mitigation' => 'fa-tasks', 'analysis' => 'fa-chart-pie', 'closed' => 'fa-check-circle', 'criteria' => 'fa-sliders-h'];
@endphp
<header class="register-header cgbod-form-header risk-page-banner register-header-compact">
    @include('user.record-workflow.register-banner-title', [
        'bannerModule' => 'Risk management',
        'bannerIcon' => $pageIcons[$registerPage] ?? 'fa-shield-alt',
        'bannerTitle' => $registerTitle ?? ($pageTitles[$registerPage] ?? 'Enterprise risk register'),
    ])
    @if($registerPage === 'criteria')
    <button type="button" class="btn btn-primary register-add risk-header-button btn-add-racm"><i class="fa fa-plus mr-2" aria-hidden="true"></i>Add criteria</button>
    @elseif($registerPage === 'mitigation')
    <button type="button" class="btn btn-primary register-add risk-header-button btn-create-mitigation" data-route="{{ route('mitigations.create', array_filter(['riskId' => $riskId ?? null])) }}"><i class="fa fa-plus mr-2" aria-hidden="true"></i>Add mitigation action</button>
    @elseif($registerPage === 'analysis')
    <div class="risk-header-actions"><div class="dropdown"><button type="button" id="analysis-export" class="btn btn-outline-primary risk-header-button dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="fa fa-download" aria-hidden="true"></i>Export overview</button><div class="dropdown-menu dropdown-menu-right" aria-labelledby="analysis-export"><button type="button" class="dropdown-item" id="analysis-export-pptx"><i class="fa fa-file-powerpoint mr-2" aria-hidden="true"></i>PowerPoint with charts (.pptx)</button><button type="button" class="dropdown-item" id="analysis-export-print"><i class="fa fa-file-pdf mr-2" aria-hidden="true"></i>Print / save PDF with charts</button><div class="dropdown-divider"></div><button type="button" class="dropdown-item" id="analysis-export-csv"><i class="fa fa-file-csv mr-2" aria-hidden="true"></i>Data spreadsheet (.csv)</button></div></div><a href="{{ route('risk.addrisk') }}" class="btn btn-primary register-add risk-header-button"><i class="fa fa-plus" aria-hidden="true"></i>Add Risk</a></div>
    @else
    <a href="{{ route('risk.addrisk') }}" class="btn btn-primary register-add risk-header-button"><i class="fa fa-plus mr-2" aria-hidden="true"></i>Add Risk</a>
    @endif
</header>
@include('user.risks.section-navigation',['showRiskLearn'=>$registerPage==='register'])
