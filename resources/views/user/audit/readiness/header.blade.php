@include('user.audit.shared.assets')
@include('shared.forms.assets')
@once
<link rel="stylesheet" href="{{ asset('css/risk-register.css') }}?v={{ filemtime(public_path('css/risk-register.css')) }}">
<link rel="stylesheet" href="{{ asset('css/risk-header-actions.css') }}?v={{ filemtime(public_path('css/risk-header-actions.css')) }}">
@endonce

<header class="register-header cgbod-form-header risk-page-banner register-header-compact readiness-header mb-3">
    @include('shared.forms.back-link', ['backLinkUrl' => $readinessBack, 'backLinkLabel' => $readinessBackLabel, 'backLinkClass' => 'risk-register-back readiness-header-back'])
    @include('user.record-workflow.register-banner-title', [
        'bannerModule' => 'Audit Readiness',
        'bannerIcon' => 'fa-clipboard-check',
        'bannerTitle' => $readinessTitle,
        'bannerDescription' => $readinessScope ?? null,
    ])
    @if(isset($readinessForm))
        <button type="submit" form="{{ $readinessForm }}" class="btn btn-primary register-add risk-header-button">
            <i class="fa fa-check" aria-hidden="true"></i> Save assessment
        </button>
    @endif
</header>
