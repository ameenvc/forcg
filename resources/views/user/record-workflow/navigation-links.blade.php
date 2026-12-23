@php
    $sidebar = $sidebar ?? false;
    $isModuleRecord = trim(View::yieldContent('record-workflow-module')) === $recordModule
        && View::hasSection('record-workflow-record');
    $opportunityAccess = ($opportunity_auth ?? false) || ($enable_auth ?? false);
    $links = $recordModule === 'complaint' ? [
        ['user/complaintmgmt', 'Complaint register', 'list', ($complaint_auth ?? false) || ($enable_auth ?? false)],
        ['user/complaint/my', 'My work', 'clipboard', ($complaint_auth ?? false) || ($enable_auth ?? false)],
        ['user/complaint/closedc', 'Closed complaints', 'check', ($complaint_auth ?? false) || ($enable_auth ?? false)],
        ['user/complaint/analysis', 'Analysis', 'chart', ($complaint_auth ?? false) || ($enable_auth ?? false)],
        ['user/complaint/list', 'Customers', 'users', ($complaint_auth ?? false) || ($enable_auth ?? false)],
    ] : [
        ['user/corrective/analysis', $sidebar ? 'Corrective Overview' : 'Overview', 'chart', ($corrective_analysis_auth ?? false) || ($enable_auth ?? false)],
        ['user/corrective/corrissues', 'NCR & CA register', 'list', ($corrective_auth ?? false) || ($enable_auth ?? false)],
        ['user/corrective/openissue', 'My work', 'clipboard', ($corrective_auth ?? false) || ($enable_auth ?? false)],
        ['user/corrective/corrissues?view=closed', 'Closed', 'check', ($corrective_auth ?? false) || ($enable_auth ?? false)],
    ];
    if ($recordModule === 'opportunity') {
        $links = [
            ['user/opportunity', 'Opportunity register', 'list', $opportunityAccess],
            ['user/opportunity/my-work', 'My work', 'clipboard', $opportunityAccess],
            ['user/opportunity/accomplished', 'Closed opportunities', 'check', $opportunityAccess],
            ['user/opportunity/analysis', 'Analysis', 'chart', ($opportunity_analysis_auth ?? false) || ($enable_auth ?? false)],
        ];
    }

    if ($recordModule === 'complaint' && View::hasSection('complaint-category-navigation')) {
        array_splice($links, 2, 0, [[
            'user/complaintmgmt?view=categories', 'Complaint categories', 'layers', $links[0][3],
        ]]);
    }
@endphp
@foreach($links as [$destination, $label, $icon, $allowed])
    @if($allowed || $sidebar)
        @php
            [$path, $query] = array_pad(explode('?', $destination, 2), 2, null);
            $href = url($path).($query ? '?'.$query : '');
            $view = request()->query('view');
            $isCurrent = $path === 'user/opportunity'
                ? request()->routeIs('opportunity.oppindex')
                : request()->is($path, $path.'/*');
            $isRegister = $recordModule === 'corrective'
                ? $path === 'user/corrective/corrissues' && !$query
                : $loop->first;
            $isCurrent = $isCurrent || ($isModuleRecord && $isRegister);
            if ($path === 'user/corrective/corrissues') {
                $isCurrent = $query
                    ? request()->is('user/corrective/closedissue') || ($isCurrent && $view === 'closed')
                    : $isCurrent && $view !== 'closed';
            } elseif ($path === 'user/complaintmgmt') {
                $isCurrent = $isCurrent && ($query ? $view === 'categories' : $view !== 'categories');
            }
        @endphp
        @if($sidebar)
            <li class="nav-main-item">
                <a class="nav-main-link{{ $isCurrent && $allowed ? ' active link-active' : '' }}{{ !$allowed ? ' disabled-color cursor-none' : '' }}"
                   href="{{ $allowed ? $href : '#' }}" @if($isCurrent && $allowed) aria-current="page" @endif @unless($allowed) aria-disabled="true" @endunless>
                    <i class="nav-main-link-icon fa fa-circle" style="font-size:10px;" aria-hidden="true"></i>
                    <span class="nav-main-link-name">{{ $label }}</span>
                </a>
            </li>
        @else
            <a href="{{ $href }}" @if($isCurrent) aria-current="page" @endif>
                @include('user.audit.shared.icon', ['auditIcon' => $icon]) {{ $label }}
            </a>
        @endif
    @endif
@endforeach
