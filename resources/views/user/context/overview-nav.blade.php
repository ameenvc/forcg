@if(app(\App\Services\ContextAccess::class)->view())
    @php
        $current = request()->routeIs('user.context.analysis') ? 'analysis' : 'issues';
        if (request()->routeIs('user.context.parties', 'editparty')
            || request()->route('kind') === 'parties'
            || request()->route('subject') === 'requirements'
            || request()->is('user/context/addparty', 'user/context/addmoreparty')) {
            $current = 'parties';
        }
        $sidebarIcons = ['issues' => 'list', 'parties' => 'users', 'analysis' => 'chart-bar'];
    @endphp
    @foreach($sidebarIcons as $page => $icon)
        @php
            $item = \App\Services\ContextRegister::PAGES[$page];
        @endphp
        <li class="nav-main-item">
            <a class="nav-main-link {{ $current === $page ? 'active' : '' }}" href="{{ route($item[1]) }}"
                @if($current === $page) aria-current="page" @endif>
                <i class="nav-main-link-icon fa fa-{{ $icon }}" aria-hidden="true"></i>
                <span class="nav-main-link-name">{{ $item[0] }}</span>
            </a>
        </li>
    @endforeach
@endif
