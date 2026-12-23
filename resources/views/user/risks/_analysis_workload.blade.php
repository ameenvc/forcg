@php
    $workload = $backlog['workload'];
    $stageColors = ['#596bb0', '#25806e', '#ab624e', '#8167a4', '#a66d22', '#63778e'];
    $stageLegend = [];
    $stops = [];
    $offset = 0;
    foreach ($workload['stages'] as $stage => $count) {
        $color = $stageColors[count($stageLegend) % count($stageColors)];
        $end = $offset + 100 * $count / $backlog['counts']['open'];
        $stops[] = $color.' '.$offset.'% '.$end.'%';
        $stageLegend[$stage] = $color;
        $offset = $end;
    }
@endphp
<section class="record-workflow risk-workload" aria-labelledby="risk-workload">
    <div class="corrective-analysis-overview">
        <div class="corrective-analysis-section-heading">
            <h2 id="risk-workload">Current workload</h2>
        </div>
        @include('user.risks._analysis_rating_snapshot')
        @isset($reviewDeadlines)
            @include('user.risks._analysis_review_deadlines')
        @endisset
        <p class="corrective-period-label">As of {{ $backlogDate->format('d M Y') }} · {{ $openedYear ? 'Risks created in '.$openedYear : 'All creation years' }}</p>
        <div class="corrective-analysis-grid risk-workload-grid">
            <section class="corrective-analysis-panel" aria-labelledby="risk-workload-departments" data-risk-workload-departments>
                <div class="corrective-trend-heading">
                    <h3 id="risk-workload-departments">Mitigation actions by department</h3>
                    <div class="corrective-trend-switch" role="group" aria-label="Mitigation workload by department" data-workload-toggles hidden>
                        <button type="button" data-workload-mode="overdue" aria-pressed="true">Overdue</button>
                        <button type="button" data-workload-mode="open" aria-pressed="false">Open</button>
                    </div>
                </div>
                <p class="corrective-period-label">Actions on open risks, grouped by the mitigation action’s assigned department.</p>
                @foreach(['overdue' => 'Overdue actions', 'open' => 'Open actions'] as $mode => $label)
                    @php
                        $allCounts = array_filter(array_map(fn ($department) => $department[$mode], $workload['mitigationDepartments']));
                        ksort($allCounts, SORT_NATURAL | SORT_FLAG_CASE);
                        arsort($allCounts);
                        $displayCounts = array_slice($allCounts, 0, 8, true);
                        if (count($allCounts) > 8) {
                            $displayCounts += [(count($allCounts) - 8).' other departments' => array_sum(array_slice($allCounts, 8))];
                        }
                    @endphp
                    <div data-workload-panel="{{ $mode }}" @if($mode === 'open') hidden @endif>
                        @if($displayCounts)
                            <div class="corrective-analysis-chart" data-workload-pareto hidden>
                                <canvas role="img" aria-label="{{ $label }} by department and cumulative share"
                                    data-department-counts="{{ json_encode($displayCounts) }}" data-department-label="{{ $label }}" data-theme-preserve></canvas>
                            </div>
                            <div data-workload-fallback>
                                @include('user.risks._analysis_workload_bars', ['values' => $displayCounts, 'tone' => $mode === 'overdue' ? 'risk-workload-overdue' : ''])
                            </div>
                            @include('user.risks._analysis_workload_counts', ['values' => $allCounts, 'groupLabel' => 'Department', 'countLabel' => 'Actions', 'summary' => 'View all department counts'])
                        @else
                            <p class="corrective-period-label">No {{ strtolower($label) }} in this view.</p>
                        @endif
                    </div>
                @endforeach
            </section>

            <section class="corrective-analysis-panel" aria-labelledby="risk-workload-stages">
                <h3 id="risk-workload-stages">Open risks by stage</h3>
                @if($stops)
                    <div class="risk-workload-donut" style="background: conic-gradient({{ implode(', ', $stops) }})" aria-hidden="true">
                        <div><strong>{{ number_format($backlog['counts']['open']) }}</strong><span>Open risks</span></div>
                    </div>
                    <ul class="risk-workload-legend">
                        @foreach($stageLegend as $stage => $color)
                            <li><i style="background: {{ $color }}" aria-hidden="true"></i>{{ $stage }} <strong>{{ number_format($workload['stages'][$stage]) }}</strong></li>
                        @endforeach
                    </ul>
                    @include('user.risks._analysis_workload_counts', ['values' => $workload['stages'], 'groupLabel' => 'Stage'])
                @else
                    <p class="corrective-period-label">No open risks in this view.</p>
                @endif
            </section>

        </div>

        <div class="corrective-analysis-grid risk-workload-grid risk-workload-detail-grid">
            <section class="corrective-analysis-panel" aria-labelledby="risk-workload-aging">
                <h3 id="risk-workload-aging">Overdue mitigation aging</h3>
                <p class="corrective-period-label">Days past the due date for each overdue mitigation action on an open risk.</p>
                @include('user.risks._analysis_workload_bars', ['values' => $workload['aging'], 'tone' => 'risk-workload-overdue'])
                @include('user.risks._analysis_workload_counts', ['values' => $workload['aging'], 'groupLabel' => 'Days overdue', 'countLabel' => 'Actions'])
            </section>

            <section class="corrective-analysis-panel" aria-labelledby="risk-workload-median">
                <h3 id="risk-workload-median">Median mitigation days overdue</h3>
                <p class="corrective-period-label">Typical age of overdue mitigation actions on open risks.</p>
                @if($workload['medianDays'] !== null)
                    <p class="risk-workload-median"><strong>{{ number_format($workload['medianDays'], fmod($workload['medianDays'], 1) ? 1 : 0) }}</strong> days</p>
                    <p class="corrective-period-label">Based on {{ number_format($workload['overdueMitigations']) }} overdue mitigation {{ $workload['overdueMitigations'] === 1 ? 'action' : 'actions' }}.</p>
                @else
                    <p class="corrective-period-label">No overdue mitigation actions in this view.</p>
                @endif
            </section>

            <section class="corrective-analysis-panel" aria-labelledby="risk-response-strategies">
                <h3 id="risk-response-strategies">Response strategies</h3>
                <p class="corrective-period-label">Recorded treatment choices and gaps.</p>
                <div id="analysis-responses" class="analysis-breakdown"></div>
            </section>
        </div>
    </div>
</section>
