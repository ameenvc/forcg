@extends('layouts.backend')
@section('css_before')
<link rel="stylesheet" href="{{ versionedCache('css/corrective-analysis.css') }}">
<link rel="stylesheet" href="{{ versionedCache('css/objective-module.css') }}">
@endsection
@section('content')
<script defer src="{{ versionedCache('js/objective-module.js') }}"></script>
<script defer src="{{ versionedCache('js/department-pareto.js') }}"></script>
<div class="content objective-workspace risk-module-page objective-analysis-workspace">
@include('user.objectives.shared.header',['objectivePageTitle'=>'Objective Overview','objectivePageKind'=>'table','objectiveGlobalPage'=>true,'objectiveShowAi'=>false,'objectiveNav'=>'analysis'])
@php
 $insightScope=array_intersect_key($filters ?? [],array_flip(['department','division','area','owner','year','period','series','strategy']));
 if (!empty($insightScope['year'])) {
     $insightScope['cycle_start_year'] = $insightScope['year'];
     unset($insightScope['year']);
 }
 $insightLink=function($metric=null,$scope=[])use($insightScope){return route('objectives.portfolio',array_filter(array_merge($insightScope,$scope,['metric'=>$metric]),function($value){return $value!==null && $value!=='';}));};
@endphp

@php
    $totals = $snapshot['totals'];
    $cycleHistory = $historyCycles ?? null;
    $cyclesInComparison = $cycleHistory ?? $snapshot['cycles'];
    $historyQuery = array_diff_key($filters, ['history' => true, 'period' => true]);
    $comparisonCycles = $cyclesInComparison->filter(fn ($cycle) => $cycle['year'] > 0)->take(5);
    $stages = $snapshot['stages'];
    $analysisMetrics = app(\App\Services\ObjectiveAnalysisMetrics::class);
    $currentObjectives = $snapshot['rows']->filter([$analysisMetrics, 'isCurrent']);
    $currentWorkflowCounts = $currentObjectives->countBy('stage');
    $stageLabels = [
        'Review Pending' => ['Pending review', 'pending-review', 'warning', 'Review objectives awaiting an initial decision.'],
        'Reviewed' => ['Awaiting approval', 'pending-approval', 'active', 'Make an approval decision on reviewed objectives.'],
        'Approved' => ['Approved', 'approved', 'success', 'View approved objectives and track their results.'],
        'Rejected' => ['Needs changes', 'needs-changes', 'danger', 'Update objectives in response to requested changes.'],
        'Resubmit' => ['Resubmitted', 'resubmitted', 'warning', 'Review objectives submitted again after revision.'],
        'Closed' => ['Closed', 'closed', 'success', 'View objectives whose workflow has closed.'],
    ];
    $scopeText = !empty($filters['year'])
        ? 'Current objectives · Reporting cycle '.$filters['year']
        : 'Current objectives';
    $today = today('Asia/Riyadh');
    $insights = app(\App\Services\ObjectiveInsightsService::class);
    $strategicLinked = $insights->selectRows($snapshot, 'strategic-linked')->count();
    $strategicMet = $insights->selectRows($snapshot, 'strategic-met')->count();
    $attention = $insights->selectRows($snapshot, 'attention')
        ->sortBy(function ($row) use ($today) {
            $late = $row['due'] && $row['due'] < $today->toDateString();
            return [$late ? 0 : 1, $row['due'] ?? '9999-12-31', $row['reference']];
        })->values();
    $departmentsInScope = $snapshot['departments']->filter(function ($department) use ($filters) {
        return empty($filters['department']) || (string) $department['id'] === (string) $filters['department'];
    });
@endphp
<div class="objective-module-page objective-analysis record-workflow">
 <div class="corrective-analysis-overview">
    @include('user.record-workflow.backlog-toolbar', [
        'backlogAnchor' => 'objective-overview-year-toolbar',
        'backlogAsOf' => 'As of '.$today->format('d M Y'),
        'backlogNote' => $scopeText,
        'backlogYear' => $filters['year'] ?? null,
        'backlogYears' => $snapshot['cycle_years'] ?? [],
        'backlogInputId' => 'objective-overview-year',
        'backlogYearLabel' => 'Reporting cycle start year',
        'backlogYearName' => 'year',
        'backlogAction' => route('objectives.analysis').'#objective-overview-year-toolbar',
        'backlogFilterContext' => array_diff_key($insightScope, ['cycle_start_year' => true, 'period' => true]) + ($cycleHistory !== null ? ['history' => 1] : []),
    ])
    <div class="corrective-analysis-metrics">
        @foreach([
            ['Objective records', $totals['total'], null, 'fa-list', 'Records in the selected cycle scope.'],
            ['Pending review', $stages['Review Pending'], 'pending-review', 'fa-clipboard-check', 'Objectives awaiting their assigned reviews.'],
            ['Awaiting approval', $stages['Reviewed'], 'pending-approval', 'fa-check-circle', 'Objectives that have completed review.'],
            ['No reported result', $totals['unreported'], 'unreported', 'fa-chart-line', 'Approved objectives with no numeric result in scope.'],
        ] as [$label, $count, $metric, $icon, $note])
            <a class="corrective-analysis-metric" href="{{ $insightLink($metric) }}">
                <span class="corrective-analysis-metric-label"><i class="fa {{ $icon }}" aria-hidden="true"></i>{{ $label }}</span>
                <strong>{{ number_format($count) }}</strong>
                <span class="corrective-analysis-metric-description">{{ $note }}</span>
            </a>
        @endforeach
    </div>
    <div class="corrective-analysis-grid corrective-attention-grid objective-my-work-grid">
        <section class="corrective-analysis-panel corrective-attention-panel" aria-labelledby="objective-attention">
            <div class="corrective-attention-heading">
                <div><h2 id="objective-attention"><span class="corrective-attention-icon" aria-hidden="true"><i class="fa fa-clipboard-check"></i></span>Needs attention</h2>
                    <p class="corrective-attention-caption">{{ min(6, $attention->count()) }} shown · {{ number_format($attention->count()) }} open records need follow-up</p>
                </div>
                <a href="{{ $insightLink('attention') }}">View follow-up queue <span aria-hidden="true">→</span></a>
            </div>
            <div class="table-responsive">
                <table class="corrective-attention-table objective-attention-table">
                    <thead><tr><th scope="col">Objective</th><th scope="col">Department</th><th scope="col">Status</th><th scope="col">Due</th></tr></thead>
                    <tbody>
                        @forelse($attention->take(6) as $row)
                            <tr @if($row['due'] && $row['due'] < $today->toDateString()) data-priority="overdue" @endif>
                                <th scope="row"><a href="{{ route('user.objective.detail', $row['id']) }}">{{ $row['reference'] }}</a><span class="corrective-attention-issue">{{ $row['name'] }}</span></th>
                                <td><span class="corrective-attention-mobile-label">Department</span>{{ $row['department'] }}</td>
                                <td><span class="corrective-attention-mobile-label">Status</span>
                                    @if($row['stage'] === 'Approved')
                                        <span class="objective-outcome objective-outcome-{{ $row['outcome'] }}">{{ $row['outcome_label'] }}</span>
                                    @else
                                        @include('user.objectives.shared.workflow-badge', ['objectiveWorkflowStatus' => $row['stage']])
                                    @endif
                                </td>
                                <td><span class="corrective-attention-mobile-label">Due</span>
                                    @if($row['due'])
                                        @if($row['due'] < $today->toDateString())<span class="corrective-analysis-overdue">Overdue · </span>@endif
                                        <time datetime="{{ $row['due'] }}">{{ date('d M Y', strtotime($row['due'])) }}</time>
                                    @else
                                        <span>Not scheduled</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4">No open objectives need follow-up in this scope.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        @include('user.objectives.insights.my-work')
        @include('user.record-workflow.overview-profile', [
            'profileId' => 'objective-reporting-profile',
            'profileTitle' => 'Reporting coverage',
            'profileMetric' => 'Approved objectives with a reported result',
            'profileCount' => $totals['reported'],
            'profileTotal' => $totals['approved'],
            'profileUnit' => 'approved objectives have a numeric result in scope',
            'profileLinks' => [$insightLink('unreported') => 'View objectives missing results'],
        ])
    </div>
    <div class="corrective-analysis-grid corrective-workload-grid overview-chart-grid">
        <section class="corrective-analysis-panel" aria-labelledby="objective-results">
            <h2 id="objective-results">Approved objective results</h2>
            <p class="corrective-workload-caption">Latest reported period · {{ number_format($totals['approved']) }} approved objectives</p>
            @foreach($snapshot['outcomes'] as $key => $label)
                <a class="objective-chart-row" href="{{ $insightLink($key) }}"><span>{{ $label }}</span><strong>{{ number_format($totals[$key]) }}</strong>
                    <span class="objective-chart-track" aria-hidden="true"><span class="objective-chart-fill objective-fill-{{ $key }}" style="width:{{ $totals['approved'] ? 100 * $totals[$key] / $totals['approved'] : 0 }}%"></span></span>
                </a>
            @endforeach
            <a class="objective-chart-row" href="{{ $insightLink('strategic-linked') }}">
                <span>Linked to strategic objectives</span><strong>{{ number_format($strategicLinked) }}</strong>
                <span class="objective-chart-track" aria-hidden="true">
                    <span class="objective-chart-fill objective-fill-strategic" style="width:{{ $totals['approved'] ? 100 * $strategicLinked / $totals['approved'] : 0 }}%"></span>
                </span>
            </a>
            <a class="objective-chart-row" href="{{ $insightLink('strategic-met') }}">
                <span>Strategic-linked objectives that met target</span><strong>{{ number_format($strategicMet) }} of {{ number_format($strategicLinked) }}</strong>
                <span class="objective-chart-track" aria-hidden="true">
                    <span class="objective-chart-fill objective-fill-met" style="width:{{ $strategicLinked ? 100 * $strategicMet / $strategicLinked : 0 }}%"></span>
                </span>
            </a>
        </section>
        <section class="corrective-analysis-panel" aria-labelledby="objective-workflow">
            <p class="corrective-analysis-eyebrow">Follow-up</p>
            <h2 id="objective-workflow">Review &amp; approval workflow</h2>
            <p class="corrective-workload-caption">Current objectives by workflow stage in the selected year scope.</p>
            <ul class="corrective-follow-up">
                @foreach($stageLabels as $stage => [$label, $metric, $tone, $description])
                    @php $count = $currentWorkflowCounts->get($stage, 0); @endphp
                    <li><a href="{{ $insightLink($metric, ['period' => 'current']) }}">
                        <strong class="corrective-follow-up-count @if($count) objective-workflow-count module-stage-badge--{{ $tone }} @endif">{{ number_format($count) }}</strong>
                        <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span><span aria-hidden="true">→</span>
                    </a></li>
                @endforeach
            </ul>
        </section>
    </div>
    @include('user.objectives.insights.follow-up-analysis')
    <div class="corrective-analysis-grid corrective-workload-grid overview-chart-grid">
        @include('user.objectives.insights.performance-trend')
        <section class="corrective-analysis-panel" id="objective-cycle-history" aria-labelledby="objective-cycle-comparison">
            <h2 id="objective-cycle-comparison">Cycle comparison</h2>
            <p class="corrective-workload-caption">{{ $cycleHistory === null ? 'Current objectives by reporting cycle.' : 'Reported results and workflow counts for up to five recent reporting years.' }}</p>
            <a href="{{ route('objectives.analysis', $historyQuery + ($cycleHistory === null ? ['history' => 1] : [])).'#objective-cycle-history' }}">
                {{ $cycleHistory === null ? 'Include historical cycles' : 'Show current cycles only' }}
            </a>
 @forelse($comparisonCycles as $cycleGroup)@php $cycleCounts=$cycleGroup['counts']; @endphp
 <div class="objective-department-result"><div><strong>{{ $cycleGroup['label'] }}</strong><small>{{ $cycleCounts['total'] }} records · {{ $cycleCounts['approved'] }} approved · {{ $cycleCounts['pending'] }} awaiting decisions @if($cycleGroup['carried']) · {{ $cycleGroup['carried'] }} carried forward @endif</small></div><div class="objective-stacked-result">@foreach($snapshot['outcomes'] as $key=>$label)@if($cycleCounts[$key])@if($cycleGroup['year'])<a class="objective-fill-{{ $key }}" style="flex:{{ $cycleCounts[$key] }}" href="{{ route('objectives.portfolio',array_filter(array_merge($insightScope,['period'=>$cycleHistory === null ? 'current' : 'all','cycle_start_year'=>$cycleGroup['year'],'metric'=>$key]))) }}" aria-label="{{ $cycleGroup['label'] }}: {{ $cycleCounts[$key] }} {{ strtolower($label) }}">{{ $cycleCounts[$key] }}</a>@else<span class="objective-fill-{{ $key }}" style="flex:{{ $cycleCounts[$key] }}">{{ $cycleCounts[$key] }} {{ $label }}</span>@endif @endif @endforeach @if(!$cycleCounts['approved'])<span>No approved records to assess</span>@endif</div><span class="objective-department-coverage">{{ $cycleCounts['reported'] }}/{{ $cycleCounts['approved'] }} reported</span></div>
 @empty
 <p class="corrective-period-label">No dated reporting cycles in this view.</p>
 @endforelse
        </section>
    </div>
 </div>

 <p class="objective-method-note">Counts distinguish objective series from their annual records. Current includes the active company cycle and explicitly carried unfinished work. Completing or archiving a record does not approve it. Results use evidence from the applicable reporting cycle; an old result is not treated as current evidence. How results are calculated: increase targets are met when actual ≥ period target; decrease targets are met when actual ≤ period target. Zero is a valid actual or target. Blank or nonnumeric actuals are not reported; missing direction or a nonnumeric target prevents assessment. Ranges include both limits. Milestones are met only when marked completed; yes/no results must match the desired answer. Results retain the measurement rule used when reported. “Target not met” is a recorded result, not a forecast. Last updated is a record activity date, not independent evidence verification.</p>
</div>
</div>
@php
    $exportDepartments = $currentObjectives->groupBy('department')->map->count()->sortDesc()->take(8);
    $exportCharts = [
        ['title' => 'Current review and approval workflow',
         'labels' => array_column(array_values($stageLabels), 0),
         'values' => array_map(fn ($stage) => $currentWorkflowCounts->get($stage, 0), array_keys($stageLabels))],
        ['title' => 'Approved objective results',
         'labels' => array_values($snapshot['outcomes']),
         'values' => array_map(fn ($key) => $totals[$key], array_keys($snapshot['outcomes']))],
        ['title' => 'Current objectives by department',
         'labels' => $exportDepartments->keys()->all(),
         'values' => $exportDepartments->values()->all()],
    ];
@endphp
<template id="objective-analysis-export" data-charts="{{ json_encode($exportCharts) }}" data-pptx-src="{{ versionedCache('js/pptxgen.bundle.js') }}">
 <table>
    <caption>Objective Overview · Current workflow</caption>
    <thead><tr><th>Stage</th><th>Records</th></tr></thead>
    <tbody>
        @foreach($stageLabels as $stage => [$label, $metric])
            <tr><td>{{ $label }}</td><td>{{ $currentWorkflowCounts->get($stage, 0) }}</td></tr>
        @endforeach
    </tbody>
 </table>
 @foreach(['Summary'=>[['name'=>'All objectives','counts'=>$totals]], 'Departments'=>$departmentsInScope, 'Cycles'=>$cyclesInComparison] as $section=>$groups)
  <table>
   <caption>Objective analysis · {{ $section }}</caption>
   <thead><tr><th>{{ $section }}</th><th>Records</th><th>Approved</th><th>Awaiting decisions</th><th>Changes requested</th><th>Reported</th><th>Target met</th><th>Target not met</th><th>Unreported</th><th>Criteria incomplete</th></tr></thead>
   <tbody>@foreach($groups as $group)
    <tr><td>{{ $group['name'] ?? $group['label'] }}</td>@foreach(['total','approved','pending','changes','reported','met','below','unreported','criteria'] as $metric)<td>{{ $group['counts'][$metric] }}</td>@endforeach</tr>
   @endforeach</tbody>
  </table>
 @endforeach
</template>
@endsection
