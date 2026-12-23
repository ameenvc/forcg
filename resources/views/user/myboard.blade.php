@extends('layouts.backend')
@section('content')
<link rel="stylesheet" href="{{ asset('css/user/myboard.css') }}?v={{ filemtime(public_path('css/user/myboard.css')) }}">
<script defer src="{{ asset('js/my-board.js') }}?v={{ filemtime(public_path('js/my-board.js')) }}"></script>
@php
    $firstName = explode(' ', trim($user->name))[0];
    $score = $board['score'];
    $gaps = array_filter($board['modules'], function ($module) { return $module['state'] !== 'connected'; });
@endphp
<div class="content myboard-page" id="my-board" data-refresh-url="{{ url('/user/my-board') }}">
    <header class="mb-hero"><div><div class="mb-eyebrow"><span class="mb-brand-icon" aria-hidden="true"><i class="fa fa-th-large"></i></span>Your personal workspace</div><h1>My work</h1><p>Welcome, {{ $firstName }}. Focus on what needs you next.</p></div><div class="mb-hero-actions"><a href="{{ route('user.profile') }}" class="mb-button"><i class="fa fa-user-circle" aria-hidden="true"></i>My profile</a><button type="button" class="mb-button mb-button-primary" id="mb-refresh"><i class="fa fa-sync-alt" aria-hidden="true"></i>Update board</button><small id="mb-updated" role="status">Updated {{ \Carbon\Carbon::parse($board['updated_at'])->format('g:i A') }}</small></div></header>
    @if($briefing ?? null)
        <section class="mb-hero" aria-label="Michael’s weekly audit briefing">
            <div>
                <h2>Weekly audit briefing</h2>
                <p>Every {{ $briefing['day'] }} at 08:00 company time</p>
                @if($briefing['last_run'])
                    <p>{{ $briefing['match_count'] }} overdue assignments when last checked on {{ $briefing['last_run'] }}.</p>
                    <ul>
                        @foreach($briefing['records'] as $record)
                            <li><a href="{{ $record['url'] }}">{{ $record['reference'] }} · {{ $record['title'] }}</a></li>
                        @endforeach
                    </ul>
                @else
                    <p>Waiting for the first scheduled run.</p>
                @endif
            </div>
        </section>
    @endif

    @include('shared.home.quick-access')
    @if((auth('admin')->check() || Gate::allows('approve-vendor')) && isModuleEnabled('vendormanagement') && \Illuminate\Support\Facades\Schema::hasTable('vendor_cycle_decisions'))
        <div class="mb-3"><a href="{{ route('vendor.cycle.approval-queue') }}" class="mb-button"><i class="fa fa-clipboard-check" aria-hidden="true"></i>Vendor evaluations awaiting approval</a></div>
    @endif
    <div class="mb-feedback" id="mb-feedback" role="status" aria-live="polite" hidden></div>
    <section class="mb-metrics" aria-label="Your pending work">
        @foreach(['all'=>['Pending work','fa-inbox'], 'overdue'=>['Overdue','fa-clock'], 'due_soon'=>['Due in 7 days','fa-calendar-alt'], 'decisions'=>['Reviews & approvals','fa-user-check']] as $key=>$metric)
        <button type="button" class="mb-metric {{ $key==='all'?'is-active':'' }}" data-board-filter="{{ $key }}" aria-pressed="{{ $key==='all'?'true':'false' }}"><span class="mb-metric-label"><i class="fa {{ $metric[1] }}" aria-hidden="true"></i>{{ $metric[0] }}</span><strong data-board-count="{{ $key }}">{{ $key==='decisions' ? $board['counts']['review']+$board['counts']['approval'] : $board['counts'][$key] }}</strong><span class="mb-metric-note">{{ ['all'=>'Actions assigned to you','overdue'=>'Start with these','due_soon'=>'Prepare your next steps','decisions'=>'Your decision is needed'][$key] }}</span></button>
        @endforeach
    </section>
    <p class="mb-scope-note" id="mb-scope-note" {{ $board['coverage']['has_gaps']?'':'hidden' }}><i class="fa fa-info-circle" aria-hidden="true"></i>Showing connected work feeds. <a href="#mb-coverage">Check coverage for remaining workflows.</a></p>
    <div class="mb-grid"><div class="mb-main">
        <section class="mb-card mb-inbox" aria-labelledby="mb-inbox-title"><div class="mb-card-heading"><div><h2 id="mb-inbox-title">Your action inbox</h2><p>Prioritized by overdue work, due date, and urgency.</p></div><span class="mb-live-label"><span aria-hidden="true"></span>Recorded assignments</span></div>
            <div class="mb-toolbar"><label class="mb-search"><i class="fa fa-search" aria-hidden="true"></i><span class="sr-only">Search your work</span><input id="mb-search" type="search" placeholder="Search actions, references, or modules…"></label><label><span class="sr-only">Filter by module</span><select id="mb-module"><option value="">All modules</option>@foreach($board['modules'] as $module)<option value="{{ $module['key'] }}">{{ $module['name'] }} ({{ $module['pending'] }})</option>@endforeach</select></label></div>
            <div class="mb-tabs" role="group" aria-label="Work type">@foreach(['all'=>'All work','action'=>'Actions','review'=>'Reviews','approval'=>'Approvals'] as $key=>$label)<button type="button" data-board-kind="{{ $key }}" aria-pressed="{{ $key==='all'?'true':'false' }}">{{ $label }}</button>@endforeach<button type="button" id="mb-clear" class="mb-clear" hidden>Clear filters</button></div>
            <ol class="mb-tasks" id="mb-tasks">@foreach(array_slice($board['tasks'],0,10) as $task)@include('user.myboard._task', ['task'=>$task])@endforeach</ol>
            <div class="mb-empty" id="mb-empty" {{ count($board['tasks'])?'hidden':'' }}><i class="fa fa-check-circle" aria-hidden="true"></i><h3>No connected actions pending</h3><p>New assignments, reviews, and approvals will appear here. Check module coverage below for work outside this feed.</p></div>
            <footer class="mb-inbox-footer"><span id="mb-matches" role="status" aria-live="polite">{{ min(10,count($board['tasks'])) }} of {{ count($board['tasks']) }} pending items</span><div><button type="button" id="mb-prev" class="mb-button" disabled aria-label="Previous actions"><i class="fa fa-chevron-left" aria-hidden="true"></i></button><span id="mb-page">1</span><button type="button" id="mb-next" class="mb-button" {{ count($board['tasks'])<=10?'disabled':'' }} aria-label="Next actions"><i class="fa fa-chevron-right" aria-hidden="true"></i></button></div></footer>
        </section>
        <section class="mb-card" aria-labelledby="mb-modules-title"><div class="mb-card-heading"><div><h2 id="mb-modules-title">Your modules</h2><p>Jump into your work without searching through menus.</p></div></div><div class="mb-modules" id="mb-modules">@foreach($board['modules'] as $module)@if($module['url'])<a href="{{ $module['url'] }}"><span class="mb-module-icon"><i class="fa {{ $module['icon'] }}" aria-hidden="true"></i></span><span>{{ $module['name'] }}<small>{{ $module['area'] }}</small></span>@if($module['pending'])<b>{{ $module['pending'] }}</b>@endif<i class="fa fa-chevron-right mb-module-arrow" aria-hidden="true"></i></a>@endif @endforeach</div></section>
        <details class="mb-coverage" id="mb-coverage"><summary><i class="fa fa-info-circle" aria-hidden="true"></i><span id="mb-coverage-summary">{{ $board['coverage']['connected'] }} of {{ $board['coverage']['total'] }} modules have connected task feeds</span></summary><p>Only work assigned to your account is included. Some modules have no personal task feed or use workflows that are not connected yet. Check those modules directly; an empty inbox does not confirm that they have no pending work.</p><ul id="mb-coverage-list">@foreach($board['modules'] as $module)<li><span>{{ $module['name'] }}</span><span class="mb-coverage-{{ $module['state'] }}">{{ ['connected'=>'Connected','partial'=>'Some workflows connected','unavailable'=>'Check module directly'][$module['state']] }}</span></li>@endforeach</ul></details>
    </div><aside class="mb-aside">
        @if(!empty($champion))
            @include('user.champion-board-badge', [
                'badgeCategory' => 'champion',
                'badgeTitle' => 'CG Champion',
                'badgeNote' => $champion['total'].' verified records in the last 90 days',
                'badgeUrl' => route('user.profile').'#profile-achievements-title',
            ])
        @endif
        @if(!empty($quarterlyAward))
            @include('user.champion-board-badge', [
                'badgeCategory' => $quarterlyAward->category,
                'badgeTitle' => $quarterlyTitles[$quarterlyAward->category],
                'badgeNote' => $quarterlyAward->period,
                'badgeUrl' => route('user.profile').'#quarterly-award-'.$quarterlyAward->category.'-'.$quarterlyAward->period,
            ])
        @endif
        @include('shared.on-time-streak', ['streak' => $board['on_time_streak'], 'streakId' => 'mb-streak', 'compactStreak' => true])
        <section class="mb-card mb-contribution" aria-labelledby="mb-score-title"><div class="mb-card-heading"><div><span class="mb-small-label">YOUR FOLLOW-THROUGH</span><h2 id="mb-score-title">Contribution score</h2></div><i class="fa fa-seedling mb-score-icon" aria-hidden="true"></i></div><div class="mb-score-wrap"><div class="mb-score-ring" id="mb-score-ring" role="img" aria-label="Contribution score {{ $score['value'] ?? 'not yet available' }} out of 100" style="--mb-score:{{ $score['value'] ?? 0 }}"><div><strong id="mb-score-value">{{ $score['value'] ?? '—' }}</strong><span>out of 100</span></div></div><p id="mb-score-caption">{{ $score['value']===null?'Your score starts when connected work is recorded.':($score['timeliness_percent']===null?'Based on recorded completion; timing evidence is unavailable.':'Based on recorded delivery and timeliness.') }}</p></div><div class="mb-score-stats"><div><strong id="mb-completed">{{ $score['completed'] }}</strong><span>Completed</span></div><div><strong id="mb-on-time">{{ $score['on_time'] }}</strong><span>Completed on time</span></div><div><strong id="mb-score-pending">{{ $score['pending'] }}</strong><span>Eligible pending</span></div></div>
        <details class="mb-score-method">
            <summary>How the Contribution score is calculated</summary>
            <p>Completion counts for 70% of the score. It is the share of eligible assigned work, reviews, and approvals that have been completed.</p>
            <p>Timeliness counts for 30%. It compares on-time completions with all completions that have both dates recorded, plus overdue open items. If there are neither dated completions nor overdue open items, completion determines the full score.</p>
            <p>The score draws on eligible work in the connected task feeds listed below.</p>
        </details>
        </section>
        <section class="mb-card mb-updates" aria-labelledby="mb-updates-title"><div class="mb-card-heading"><div><h2 id="mb-updates-title">Notifications & updates</h2><p>Changes to records connected to your work.</p></div><i class="fa fa-bell mb-muted" aria-hidden="true"></i></div><div class="mb-alerts" id="mb-alerts">@if($board['counts']['overdue'])<button type="button" data-board-filter="overdue"><i class="fa fa-clock" aria-hidden="true"></i><span>{{ $board['counts']['overdue'] }} overdue items need attention</span><i class="fa fa-arrow-right" aria-hidden="true"></i></button>@endif @if($board['counts']['review']+$board['counts']['approval'])<button type="button" data-board-filter="decisions"><i class="fa fa-user-check" aria-hidden="true"></i><span>{{ $board['counts']['review']+$board['counts']['approval'] }} reviews or approvals await you</span><i class="fa fa-arrow-right" aria-hidden="true"></i></button>@endif</div><ol class="mb-update-list" id="mb-update-list">@foreach(array_slice($board['updates'],0,6) as $update)<li><span class="mb-update-dot" aria-hidden="true"></span><div>@if($update['url'])<a href="{{ $update['url'] }}">{{ $update['reference'] }} · {{ $update['module_name'] }}</a>@else<strong>{{ $update['module_name'] }}</strong>@endif<p>{{ $update['status'] }}</p><small>{{ $update['time_label'] }}</small></div></li>@endforeach</ol><p class="mb-update-empty" id="mb-update-empty" {{ count($board['updates'])?'hidden':'' }}>No recent record updates available.</p><button type="button" class="mb-text-button" id="mb-more-updates" {{ count($board['updates'])<=6?'hidden':'' }}>Show more updates</button></section>
    </aside></div>
    <noscript><p class="mb-feedback">Enable JavaScript to search, filter, and page through all pending items. You can still open the records and modules above.</p></noscript>
    <script type="application/json" id="my-board-data">{!! json_encode($board, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
</div>
@endsection
