@php
    $page = \App\Services\ContextRegister::PAGES[$kind];
    $heading = request()->routeIs('user.context.overview') ? \App\Services\ContextRegister::PAGES['overview'] : $page;
@endphp
<header class="register-header cgbod-form-header risk-page-banner register-header-compact">
    <div class="register-header-main">
        <div class="register-title-line">
            <span class="register-title-icon" aria-hidden="true">@include('user.audit.shared.icon', ['auditIcon' => $heading[2]])</span>
            <div>
                @if($kind !== 'changes')
                    @include('shared.forms.module-label', ['moduleName' => \App\Services\ContextRegister::moduleName($kind)])
                @endif
                <h1>{{ request()->routeIs('user.context.overview') ? 'Context Management' : $heading[0] }}</h1>
            </div>
        </div>
    </div>
    @if(isset($page[3]))
        <a class="btn btn-primary risk-header-button" href="{{ url($page[4]) }}">
            @include('user.audit.shared.icon', ['auditIcon' => 'plus']) {{ $page[3] }}
        </a>
    @endif
</header>
@include('user.context.navigation')
