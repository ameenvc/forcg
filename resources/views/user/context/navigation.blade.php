@php
    $activeSection = $kind === 'overview' ? 'issues' : $kind;
    $changeNavigation = in_array($kind, ['changes', 'change-analysis'], true);
@endphp
<nav class="register-navigation module-section-navigation" aria-label="{{ \App\Services\ContextRegister::moduleName($kind) }} pages" data-module-navigation="{{ $changeNavigation ? 'change-log' : 'context' }}">
    @foreach($changeNavigation ? ['changes', 'change-analysis'] : ['issues', 'parties', 'analysis'] as $page)
        @php($item = \App\Services\ContextRegister::PAGES[$page])
        <a href="{{ route($item[1]) }}" @if($activeSection === $page) aria-current="page" @endif>
            @include('user.audit.shared.icon', ['auditIcon' => $item[2]]) {{ $page === 'changes' ? 'Register' : $item[0] }}
        </a>
    @endforeach
</nav>
