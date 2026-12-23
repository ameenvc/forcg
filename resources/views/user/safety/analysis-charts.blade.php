@php
    $isObservation = $safetyModule === 'hseobservation';
    $openRatingTitle = $isObservation ? 'Open observations by rating' : 'Open near misses by rating';
    $allRatingTitle = $isObservation ? 'All observations by rating' : 'All near misses by rating';
    $actionProgress = [0 => $zerocount];
    if ($isObservation) {
        $actionProgress[10] = $tencount;
        $actionProgress[25] = $twocount;
    }
    $actionProgress[50] = $fivecount;
    $actionProgress[100] = $hundredcount;
    $closureMetrics = $isObservation
        ? ['Closed records' => $closecount, 'Closed before or on time' => $closebeforecount, 'Closed after due' => $closeaftercount]
        : ['Closed records' => $closecount, 'Closed before or on time' => $beforecount, 'Closed after due' => $aftercount];
    $reportingYears = ['Current year', 'Last year', 'Two years ago', 'Three years ago'];
    $yearlyPeriod = $isObservation ? null : ['trendyear', 'Period', 'updateChartYear', ['Ten years', 'Five years', 'Three years', 'Two years']];
    $reportingPeriod = $isObservation ? null : ['monthlytrendyear', 'Year', 'updateChart', $reportingYears];
    $closurePeriod = ['monthlytrendyearclosure', 'Year', $isObservation ? 'updateClosureTrend' : 'updateChartClosure',
        $isObservation ? $reportingYears : array_slice($reportingYears, 0, 2)];
@endphp
<section class="safety-analysis-section" id="safety-departments" aria-labelledby="safety-departments-heading">
    <h2 id="safety-departments-heading">Department comparison</h2>
    @unless($isObservation)
        <dl class="safety-analysis-inline-metrics">
            <div><dt>Closed records updated in the last two weeks</dt><dd>{{ number_format($totalclosedlast2weekscount) }}</dd></div>
            <div><dt>Due records updated in the last two weeks</dt><dd>{{ number_format($totalduelast2weekscount) }}</dd></div>
        </dl>
    @endunless
    <div class="safety-analysis-grid">
        @include('user.safety.analysis-chart', ['chartId'=>'canvas', 'title'=>'Open and due records'])
        @include('user.safety.analysis-chart', ['chartId'=>'canvas2', 'title'=>'Records awaiting action'])
        @include('user.safety.analysis-chart', ['chartId'=>'canvas1', 'title'=>$openRatingTitle])
        @include('user.safety.analysis-chart', ['chartId'=>'canvas5', 'title'=>$allRatingTitle])
    </div>
</section>

<section class="safety-analysis-section" id="safety-action-progress" aria-labelledby="safety-action-progress-heading">
    <h2 id="safety-action-progress-heading">Action progress and closure</h2>
    <dl class="safety-analysis-inline-metrics">
        @foreach($actionProgress as $percentage => $count)
            <div><dt>Actions at {{ $percentage }}%</dt><dd>{{ number_format($count) }}</dd></div>
        @endforeach
        @foreach($closureMetrics as $label => $count)
            <div><dt>{{ $label }}</dt><dd>{{ number_format($count) }}</dd></div>
        @endforeach
    </dl>
    <div class="safety-analysis-grid">
        @include('user.safety.analysis-chart', ['chartId'=>'canvas3', 'title'=>'Action progress by department'])
        @include('user.safety.analysis-chart', ['chartId'=>'canvas4', 'title'=>'Closed records by department'])
    </div>
</section>

<section class="safety-analysis-section" id="safety-trends" aria-labelledby="safety-trends-heading">
    <h2 id="safety-trends-heading">Reporting and closure trends</h2>
    <div class="safety-analysis-grid safety-analysis-trend-grid">
        @include('user.safety.analysis-chart', ['chartId'=>'canvas6', 'title'=>'Yearly reporting', 'period'=>$yearlyPeriod])
        @include('user.safety.analysis-chart', ['chartId'=>'canvas7', 'title'=>$isObservation ? 'Monthly reporting, current year' : 'Monthly reporting', 'period'=>$reportingPeriod])
        @include('user.safety.analysis-chart', ['chartId'=>'canvas8', 'title'=>'Monthly closures', 'period'=>$closurePeriod])
    </div>
</section>
