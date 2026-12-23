@extends('layouts.backend')
@section('css_after')
<link rel="stylesheet" href="{{ asset('css/user/organization-dashboard.css') }}?v={{ filemtime(public_path('css/user/organization-dashboard.css')) }}">
@endsection
@section('content')
<div class="content od-page" id="organization-dashboard">
<header class="od-hero"><div><span class="od-eyebrow"><span class="od-brand"><i class="fa fa-layer-group" aria-hidden="true"></i></span> {{ $company ?: 'YOUR ORGANIZATION' }}</span><h1>Organization dashboard</h1><p>Risks, compliance, overdue work and pending decisions across your enabled modules.</p><span class="od-snapshot">Snapshot {{ \Carbon\Carbon::parse($dashboard['at'])->format('d M Y · H:i T') }}</span></div><div class="od-hero-actions"><a class="od-button od-primary" href="{{ route('user.modules') }}" title="Browse all available modules"><i class="fa fa-th-large" aria-hidden="true"></i> All modules</a><a class="od-button" href="{{ url('/user/my-board') }}"><i class="fa fa-tasks" aria-hidden="true"></i> My work</a><a class="od-button" href="{{ url('/user/score') }}"><i class="fa fa-leaf" aria-hidden="true"></i> ESG performance</a></div></header>
<div class="od-workspace">
<aside class="od-shortcuts" aria-label="Champions and module shortcuts">
@if($canSeeChampions || $quarterlyAwards->isNotEmpty())
    <section class="od-panel od-champion-card mb-3" aria-labelledby="od-champions-title">
        <div class="od-panel-heading od-champion-heading">
            <div><h2 id="od-champions-title">CG Champions</h2><small>{{ $championQuarter }}</small></div>
            @if($canSeeChampions)<a href="{{ route('management.champions', ['award_period' => $championQuarter]) }}">View all</a>@endif
        </div>
        <ul class="od-champion-list">
            @foreach($quarterlyTitles as $category => $title)
                <li>
                    <strong class="od-champion-category">{{ $title }}</strong>
                    @forelse($quarterlyAwards->get($category, collect()) as $award)
                        <div>@include('shared.people.person', ['person' => $award, 'employeeIdentity' => $award->user_id])</div>
                    @empty
                        <small class="od-champion-empty">No award yet</small>
                    @endforelse
                </li>
            @endforeach
        </ul>
    </section>
@endif
@if($canSeeChampions)
    <section class="od-panel od-champion-card mb-3" aria-labelledby="od-streak-leaders-title">
        <div class="od-panel-heading od-champion-heading">
            <div><h2 id="od-streak-leaders-title">Top on-time streaks</h2><small>Consecutive on-time completions</small></div>
        </div>
        <ol class="od-champion-list">
            @forelse($streakLeaders ?? [] as $leader)
                <li class="d-flex justify-content-between align-items-center">
                    @include('shared.people.person', ['person' => $leader['person']])
                    <span class="od-streak-count ml-2">
                        <span class="od-streak-flames" aria-hidden="true">
                            @for($step = 1; $step <= \App\Services\MyBoard\OnTimeStreak::TARGET; $step++)
                                <i class="fas fa-fire{{ $step <= $leader['current'] ? ' is-active' : '' }}"></i>
                            @endfor
                        </span>
                        <strong>{{ $leader['current'] }} in a row</strong>
                    </span>
                </li>
            @empty
                <li class="od-champion-empty">{{ isset($streakLeaders) ? 'No active streaks yet.' : 'Rankings will appear after the first refresh.' }}</li>
            @endforelse
        </ol>
    </section>
@endif
    @include('shared.home.quick-access', ['showModuleDirectoryButton' => false])
</aside>
<div class="od-workspace-main">
<nav class="od-dashboard-tabs" aria-label="Dashboard views"><a href="#od-executive" data-dashboard-tab="od-executive">Management overview</a><a href="#od-departments" data-dashboard-tab="od-departments">Departments</a><a href="#od-modules" data-dashboard-tab="od-modules">Module health <span>{{ count($dashboard['modules']) }}</span></a></nav>
<div id="od-executive">
@include('user.champion-welcome', ['showChampionCard' => false])
<section class="od-kpis" aria-label="Company overview">
@if(in_array('riskmanagement',array_column($dashboard['modules'],'key')))<a href="{{ url('/user/riskmgmt') }}" class="od-kpi od-urgent"><span><i class="fa fa-shield-alt" aria-hidden="true"></i> High-rated enterprise risks</span><strong>{{ $dashboard['risk']['available'] ? number_format($dashboard['risk']['High']) : '—' }}</strong><small>{{ $dashboard['risk']['available'] ? 'Risks rated High that are not closed or completed' : 'Risk ratings are unavailable; open the register' }}</small></a>@else<div class="od-kpi"><span><i class="fa fa-layer-group" aria-hidden="true"></i> Connected modules</span><strong>{{ $dashboard['connected'] }}</strong><small>Of {{ count($dashboard['modules']) }} enabled modules</small></div>@endif
@if(in_array('compliance',array_column($dashboard['modules'],'key')))<a href="{{ url('/user/compliancemgmt') }}" class="od-kpi od-urgent"><span><i class="fa fa-balance-scale" aria-hidden="true"></i> Legal non-compliance</span><strong>{{ $dashboard['compliance']['available'] ? number_format($dashboard['exceptions']) : '—' }}</strong><small>{{ $dashboard['compliance']['available'] ? 'Requirements recorded as Not Complied' : 'Compliance status data is unavailable' }}</small></a>@else<div class="od-kpi"><span><i class="fa fa-calendar" aria-hidden="true"></i> Due within 7 days</span><strong>{{ $dashboard['connected'] ? number_format($dashboard['totals']['due_soon']) : '—' }}</strong><small>Open records, including today</small></div>@endif
<a href="#od-attention" class="od-kpi od-urgent"><span><i class="fa fa-clock" aria-hidden="true"></i> Overdue records</span><strong>{{ $dashboard['connected'] ? number_format($dashboard['totals']['overdue']) : '—' }}</strong><small>Open records with a past deadline</small></a>
<div class="od-kpi"><span><i class="fa fa-user-check" aria-hidden="true"></i> Awaiting review or approval</span><strong>{{ $dashboard['connected'] ? number_format($dashboard['totals']['decisions']) : '—' }}</strong><small>Items in a defined review or approval stage</small></div>
</section>
<div class="od-overview"><section class="od-panel" id="od-attention"><div class="od-panel-heading"><div><span class="od-eyebrow">PRIORITIES</span><h2>Modules requiring action</h2></div><span class="od-badge">Company-wide</span></div>
@if($dashboard['exceptions'])<a class="od-exception" href="{{ url('/user/compliancemgmt') }}"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i><span><strong>{{ $dashboard['exceptions'] }} legal non-compliance record(s)</strong><small>Review the compliance register and corrective plan.</small></span><i class="fa fa-arrow-right" aria-hidden="true"></i></a>@endif
@if(count($dashboard['attention']))<div class="od-priorities">@foreach($dashboard['attention'] as $module)<div class="od-priority"><span class="od-module-icon"><i class="fa {{ $module['icon'] }}" aria-hidden="true"></i></span><div><strong>{{ $module['name'] }}</strong><span>{{ number_format($module['counts']['overdue']) }} past deadline · {{ number_format($module['counts']['decisions']) }} awaiting a decision</span><ul class="od-priority-breakdown">@foreach($module['feeds'] as $feed)@if($feed['connected'] && ($feed['counts']['overdue'] || $feed['counts']['decisions']))<li>{{ $feed['name'] }}: {{ $feed['counts']['overdue'] }} overdue, {{ $feed['counts']['decisions'] }} awaiting review or approval</li>@endif
@endforeach</ul></div>@if($module['url'])<a href="{{ $module['url'] }}" aria-label="Open {{ $module['name'] }}" class="od-open od-register-link">Open register <i class="fa fa-arrow-right" aria-hidden="true"></i></a>@endif</div>@endforeach</div>@else<div class="od-empty"><i class="fa fa-check-circle" aria-hidden="true"></i><h3>No overdue items or pending decisions found</h3><p>Only modules with available summaries are checked. Open All modules to see what is included.</p></div>@endif
<p class="od-footnote">Up to six priority modules are shown, ranked by overdue count. Open a register to see the individual records.</p>
</section>
<aside class="od-panel od-outlook"><span class="od-eyebrow">DEADLINES</span><h2>Due in the next 7 days</h2><p class="od-chart-caption">{{ now()->format('d M') }} – {{ now()->addDays(7)->format('d M Y') }} · includes today</p><div class="od-outlook-number"><strong>{{ $dashboard['connected'] ? number_format($dashboard['totals']['due_soon']) : '—' }}</strong><span>open records with a deadline<br>in this date range</span></div>
@forelse(array_slice($dashboard['upcoming'],0,5) as $due)<div class="od-upcoming-row"><div>@if($due['url'])<a href="{{ $due['url'] }}">{{ $due['name'] }}</a>@else<strong>{{ $due['name'] }}</strong>@endif<small>{{ $due['module'] }}</small></div><strong>{{ $due['count'] }} due</strong></div>@empty<p>{{ $dashboard['connected'] ? 'No recorded deadlines fall in this date range.' : 'No module summaries are available to check deadlines.' }}</p>@endforelse
@if(count($dashboard['upcoming'])>5)<p>Showing 5 of {{ count($dashboard['upcoming']) }} workflows with upcoming deadlines. <a href="#od-modules" data-dashboard-open="od-modules">View all module summaries</a>.</p>@endif
<p>Past deadlines are counted under Overdue records. Records without a valid deadline are excluded.</p><a class="od-text-link" href="{{ url('/user/my-board') }}">View my assigned tasks <i class="fa fa-arrow-right" aria-hidden="true"></i></a></aside></div>
@if($dashboard['licenses']['enabled'])@include('user.dashboard-licenses',['licenses'=>$dashboard['licenses']])@endif
@include('user.department-performance', ['performance'=>$dashboard['department_performance'], 'compact'=>true])
@if(isset($strategicObjectives) && $strategicObjectives->isNotEmpty())
<section class="od-panel" aria-labelledby="od-strategy-title">
    <div class="od-panel-heading"><div><h2 id="od-strategy-title">Strategic objective analysis</h2></div><a class="od-text-link" href="{{ route('objectives.strategy') }}">Strategic Objectives Register</a></div>
    @include('user.objectives.shared.strategy-summary',['strategySummary'=>$strategicObjectives])
</section>
@endif
<section class="od-performance"><div class="od-panel-heading"><div><span class="od-eyebrow">PERFORMANCE & EXPOSURE</span><h2>Risk, compliance and action completion</h2></div><span class="od-badge">Current position</span></div><div class="od-performance-grid">
@if(in_array('riskmanagement',array_column($dashboard['modules'],'key')))<article class="od-panel"><h3>Enterprise risk exposure</h3><p class="od-chart-caption">Number of risks at each rating, excluding closed or completed risks</p>@if($dashboard['risk']['available'])@php($riskTotal=array_sum(array_diff_key($dashboard['risk'],['available'=>true])))@foreach(['High','Moderate','Low','Unassessed'] as $rating)<div class="od-chart-row"><span>{{ $rating }}</span><div class="od-chart-track"><span class="od-rating-{{ strtolower($rating) }}" style="width:{{ $riskTotal ? 100*$dashboard['risk'][$rating]/$riskTotal : 0 }}%"></span></div><strong>{{ number_format($dashboard['risk'][$rating]) }}</strong></div>@endforeach<p class="od-chart-caption">{{ $riskTotal }} risks included. Unassessed means no recognized rating is recorded.</p>@else<p class="od-no-data">Risk rating data is unavailable.</p>@endif<a class="od-text-link" href="{{ url('/user/risks/analysis') }}">Explore Risk Overview <i class="fa fa-arrow-right" aria-hidden="true"></i></a></article>@endif
@if(in_array('compliance',array_column($dashboard['modules'],'key')))<article class="od-panel"><h3>Legal compliance status</h3><p class="od-chart-caption">Number of requirements at each recorded compliance status</p>@if($dashboard['compliance']['available'])@php($complianceTotal=array_sum(array_diff_key($dashboard['compliance'],['available'=>true])))@foreach(['Complied','Partially Complied','Not Complied','Other'] as $state)<div class="od-chart-row od-compliance-chart"><span>{{ $state==='Other'?'Other / not evaluated':$state }}</span><div class="od-chart-track"><span class="{{ $state==='Not Complied'?'od-rating-high':($state==='Complied'?'od-rating-low':'od-rating-moderate') }}" style="width:{{ $complianceTotal ? 100*$dashboard['compliance'][$state]/$complianceTotal : 0 }}%"></span></div><strong>{{ number_format($dashboard['compliance'][$state]) }}</strong></div>@endforeach<p class="od-chart-caption">{{ $complianceTotal }} requirements included. Other / not evaluated includes blank or unrecognized statuses.</p>@else<p class="od-no-data">Compliance evaluation data is unavailable.</p>@endif<a class="od-text-link" href="{{ url('/user/compliancemgmt') }}">Review compliance <i class="fa fa-arrow-right" aria-hidden="true"></i></a></article>@endif
<article class="od-panel"><h3>Completed actions by workflow</h3><p class="od-chart-caption">Closed or completed records as a share of all records in each workflow</p>@forelse($dashboard['closure'] as $workflow)<div class="od-closure-row"><div>@if($workflow['url'])<a href="{{ $workflow['url'] }}">{{ $workflow['name'] }}</a>@else{{ $workflow['name'] }}@endif<span>{{ $workflow['closed'] }} of {{ $workflow['total'] }} completed · {{ $workflow['total'] ? round(100*$workflow['closed']/$workflow['total']) : 0 }}%</span></div><div class="od-chart-track"><span style="width:{{ $workflow['total'] ? 100*$workflow['closed']/$workflow['total'] : 0 }}%"></span></div></div>@empty<p class="od-no-data">No connected action workflows. Check source coverage in All modules.</p>@endforelse<p class="od-chart-caption">These figures show completion, not whether actions were on time or effective.</p></article>
<article class="od-panel od-esg-summary"><span class="od-eyebrow"><i class="fa fa-leaf" aria-hidden="true"></i> ESG</span><h3>ESG evidence review</h3>@if($dashboard['evidence']['available'])<div class="od-evidence-counts"><div><strong>{{ $dashboard['evidence']['accepted'] }}</strong><span>Accepted after internal review</span></div><div><strong>{{ $dashboard['evidence']['pending'] }}</strong><span>Awaiting internal review</span></div></div><p>{{ $dashboard['evidence']['assured'] }} accepted records with external assurance recorded. Imported records are not automatically verified.</p>@else<p>No ESG evidence summary is available yet. Open ESG performance to review readiness and add supporting records.</p>@endif<a class="od-text-link" href="{{ url('/user/score') }}">Open ESG performance <i class="fa fa-arrow-right" aria-hidden="true"></i></a></article>
</div></section>
<section class="od-areas"><div class="od-panel-heading"><div><span class="od-eyebrow">MANAGEMENT AREAS</span><h2>Modules grouped by management area</h2></div></div><div class="od-area-grid">@foreach($dashboard['areas'] as $area)<a class="od-area-summary" href="#od-modules" data-open-area="{{ $area['name'] }}"><strong>{{ $area['name'] }}</strong><span>{{ $area['modules'] }} enabled modules · {{ $area['connected'] }} with data</span>@if($area['connected'])<div><b>{{ $area['overdue'] }}</b> overdue <span>·</span> <b>{{ $area['decisions'] }}</b> awaiting decision</div>@else<div>Summary data unavailable</div>@endif<small>View modules <i class="fa fa-arrow-right" aria-hidden="true"></i></small></a>@endforeach</div></section>
<div class="od-coverage-note"><i class="fa fa-info-circle" aria-hidden="true"></i><span>Figures include available sources in {{ $dashboard['connected'] }} of {{ count($dashboard['modules']) }} enabled modules. Check the included sources and missing summaries in <a href="#od-modules" data-dashboard-open="od-modules">Module health</a>.</span></div>
</div>
<section id="od-modules" class="od-directory" tabindex="-1"><div class="od-directory-heading"><div><span class="od-eyebrow">YOUR WORKSPACE</span><h2>Module health <span>{{ count($dashboard['modules']) }}</span></h2></div><div class="od-tools"><label class="od-search"><i class="fa fa-search" aria-hidden="true"></i><input id="od-search" type="search" placeholder="Find a module…" aria-label="Search enabled modules"></label><label><span class="od-sr-only">Filter by area</span><select id="od-area"><option value="">All areas</option>@foreach(array_unique(array_column($dashboard['modules'],'area')) as $area)<option value="{{ $area }}">{{ $area }}</option>@endforeach</select></label></div></div>
<p class="od-directory-caption">Only company-enabled modules appear here. Open a module for its full register and workflow controls. <span id="od-visible-count" role="status" aria-live="polite">Showing {{ count($dashboard['modules']) }} modules.</span></p><div class="od-module-grid" id="od-module-grid">
@foreach($dashboard['modules'] as $module)<article class="od-module" data-module-name="{{ $module['name'] }}" data-module-area="{{ $module['area'] }}"><div class="od-module-top"><span class="od-module-icon"><i class="fa {{ $module['icon'] }}" aria-hidden="true"></i></span><span class="od-area">{{ $module['area'] }}</span><span class="od-connection {{ $module['state']==='Connected'?'od-connected':'' }}">{{ ['Connected'=>'Summary available','Partial coverage'=>'Some data unavailable','Data unavailable'=>'Summary unavailable','Directory only'=>'Summary not yet available'][$module['state']] }}</span></div><h3>@if($module['url'])<a href="{{ $module['url'] }}">{{ $module['name'] }}</a>@else{{ $module['name'] }}@endif</h3>
@if($module['connected'])<div class="od-card-metrics"><div><strong>{{ number_format($module['counts']['open']) }}</strong><span>Not closed / completed</span></div><div class="{{ $module['counts']['overdue'] ? 'od-danger' : '' }}"><strong>{{ number_format($module['counts']['overdue']) }}</strong><span>Overdue</span></div><div><strong>{{ number_format($module['counts']['decisions']) }}</strong><span>Awaiting decision</span></div></div><div class="od-state-bar" aria-hidden="true"><span style="width:{{ $module['counts']['records'] ? round(100*$module['counts']['closed']/$module['counts']['records'],2) : 0 }}%"></span></div><p class="od-card-caption">{{ number_format($module['counts']['closed']) }} closed / completed · {{ number_format($module['counts']['records']) }} total records</p>
@else<p class="od-module-description">{{ $module['expected'] ? 'This module is enabled, but its dashboard data could not be read. Open its register for details.' : 'This module is enabled. Open it to view its records; a dashboard summary is not yet available.' }}</p>@endif
<div class="od-card-bottom">@if($module['expected'])<details><summary>Included records & deadlines</summary>@foreach($module['feeds'] as $feed)<div class="od-feed"><strong>{{ $feed['name'] }}</strong><span>{{ $feed['connected'] ? number_format($feed['counts']['records']).' records' : 'Unavailable' }}</span>@if($feed['connected'])<small>{{ number_format($feed['counts']['due_soon']) }} due within 7 days · {{ number_format($feed['undated']) }} open with no valid deadline</small>@endif</div>@endforeach</details>@else<span class="od-muted">Module shortcut</span>@endif @if($module['url'])<a class="od-module-link" href="{{ $module['url'] }}" aria-label="Open {{ $module['name'] }}">Open <i class="fa fa-arrow-right" aria-hidden="true"></i></a>@endif</div></article>@endforeach
</div><div class="od-empty" id="od-no-matches" hidden><i class="fa fa-search" aria-hidden="true"></i><h3>No matching modules</h3><p>Try another name or choose All areas.</p></div>@if(!count($dashboard['modules']))<div class="od-empty"><h3>No modules are enabled</h3><p>An administrator can enable the modules included in this company's management system.</p></div>@endif
</section>
<section id="od-departments" tabindex="-1">@include('user.department-performance', ['performance'=>$dashboard['department_performance'], 'compact'=>false])</section>
<footer class="od-method"><i class="fa fa-info-circle" aria-hidden="true"></i><details><summary>How dashboard figures are calculated</summary><p>Live database snapshot at page load. Totals cover connected record sources and exclude deleted, archived and cancelled records. Multiple workflow views of the same table are counted once. Module availability follows the company configuration; existing destination permissions still apply. Summaries do not include medical details, individual activity tracking or an inferred company score.</p></details></footer>
</div></div>
</div>
<script defer src="{{ asset('js/organization-dashboard.js') }}?v=20261107-5"></script>
@endsection
