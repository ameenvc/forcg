@php
    $ownerLookup = $ownerLookup ?? [];
    $queues = [
        'objective-overdue' => ['Overdue objectives', 'Open objectives past their due date.', 'danger'],
        'objective-due-soon' => ['Due within 30 days', 'Open objectives due today or in the next 30 days.', 'warning'],
        'report-overdue' => ['Overdue reporting updates', 'Approved objectives missing a numeric result for their latest closed reporting period.', 'warning'],
    ];
    $queueRows = collect($queues)->map(fn ($queue, $metric) => $insights->selectRows($snapshot, $metric));
    $deadlines = collect([
        ['rows' => $queueRows['objective-overdue'], 'dueKey' => 'due', 'label' => 'Overdue'],
        ['rows' => $queueRows['report-overdue'], 'dueKey' => 'report_due', 'label' => 'Reporting overdue'],
        ['rows' => $queueRows['objective-due-soon'], 'dueKey' => 'due', 'label' => 'Due soon'],
    ])->flatMap(fn ($queue) => $queue['rows']->sortBy($queue['dueKey'])->map(fn ($row) => [
        'row' => $row, 'date' => $row[$queue['dueKey']], 'label' => $queue['label'],
    ]))->take(6);
    $waiting = $currentObjectives->filter(fn ($row) => $analysisMetrics->isOpen($row)
        && in_array($row['stage'], ['Review Pending', 'Resubmit', 'Reviewed'], true));
    $datedWaiting = $waiting->filter(fn ($row) => !empty($row['waiting_since']) && $row['waiting_since'] <= $today->toDateString());
    $datedWaiting = $datedWaiting->map(function ($row) use ($today) {
        $row['waiting_days'] = (int) \Carbon\Carbon::parse($row['waiting_since'], $today->timezone)->diffInDays($today, true);
        return $row;
    });
    $medianWait = $datedWaiting->pluck('waiting_days')->median();
    $oldest = $datedWaiting->sortBy('waiting_since')->take(6);
    $approvedCurrent = $currentObjectives->where('stage', 'Approved');
    $unlinked = $insights->selectRows($snapshot, 'strategic-unlinked')->count();
    $strategyYear = (int) ($filters['year'] ?? app(\App\Services\ObjectiveCycleService::class)->bounds()['year']);
    $linkedStrategyIds = $approvedCurrent->pluck('strategy_id')->filter()->flip();
    $strategies = ($strategicObjectives ?? collect())->filter(fn ($strategy) => (int) $strategy->planning_year === $strategyYear
        && (empty($filters['strategy']) || (int) $strategy->id === (int) $filters['strategy']));
    $unsupported = $strategies->reject(fn ($strategy) => $linkedStrategyIds->has($strategy->id));
@endphp

<div class="corrective-analysis-grid corrective-workload-grid overview-chart-grid">
    <section class="corrective-analysis-panel" aria-labelledby="objective-deadlines">
        <p class="corrective-analysis-eyebrow">Follow-up</p>
        <h2 id="objective-deadlines">Deadlines and reporting</h2>
        <p class="corrective-workload-caption">Current objectives in the selected year scope. Reporting uses the configured frequency and recorded approval date.</p>
        <ul class="corrective-follow-up">
            @foreach($queues as $metric => [$label, $description, $tone])
                @php $count = $queueRows[$metric]->count(); @endphp
                <li><a href="{{ $insightLink($metric, ['period' => 'current']) }}">
                    <strong class="corrective-follow-up-count @if($count) objective-workflow-count module-stage-badge--{{ $tone }} @endif">{{ number_format($count) }}</strong>
                    <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span><span aria-hidden="true">→</span>
                </a></li>
            @endforeach
        </ul>
        @if($deadlines->isNotEmpty())
            <details class="corrective-trend-counts">
                <summary>View priority deadlines and owners</summary>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th scope="col">Objective</th><th scope="col">Owner</th><th scope="col">Due</th></tr></thead>
                        <tbody>
                            @foreach($deadlines as $item)
                                @php
                                    $row = $item['row'];
                                    $owner = collect(explode(',', (string) ($row['owner_tokens'] ?? '')))->map(function ($token) use ($ownerLookup) {
                                        $token = trim($token);
                                        return ($ownerLookup ?? [])[$token] ?? (ctype_digit($token) ? 'User unavailable' : $token);
                                    })->filter()->unique()->implode(', ');
                                @endphp
                                <tr>
                                    <th scope="row"><a href="{{ route('user.objective.detail', $row['id']) }}">{{ $row['name'] }}</a></th>
                                    <td>{{ $owner ?: 'Not assigned' }}</td>
                                    <td>{{ $item['label'] }} · <time datetime="{{ $item['date'] }}">{{ \Carbon\Carbon::parse($item['date'])->format('d M Y') }}</time></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @endif
    </section>

    <section class="corrective-analysis-panel corrective-median-panel" aria-labelledby="objective-decision-aging">
        <p class="corrective-analysis-eyebrow">Follow-up</p>
        <h2 id="objective-decision-aging">Review and approval aging</h2>
        <p class="corrective-workload-caption">Median wait for current objectives awaiting review or approval, measured from submission or completion of review.</p>
        @if($medianWait !== null)
            <p class="corrective-median-value">
                <strong>{{ number_format($medianWait, fmod($medianWait, 1) ? 1 : 0) }}</strong>
                <span>{{ $medianWait == 1 ? 'day' : 'days' }}</span>
            </p>
            <p class="corrective-workload-caption">Based on {{ number_format($datedWaiting->count()) }} {{ $datedWaiting->count() === 1 ? 'objective' : 'objectives' }} with a recorded waiting date.</p>
            <details class="corrective-trend-counts">
                <summary>View longest waits</summary>
                <ul class="corrective-follow-up">
                    @foreach($oldest as $row)
                        <li><a href="{{ route('user.objective.detail', $row['id']) }}">
                            <strong class="corrective-follow-up-count">{{ number_format($row['waiting_days']) }}</strong>
                            <span><strong>{{ $row['name'] }}</strong><small>{{ $stageLabels[$row['stage']][0] }} · Waiting since {{ \Carbon\Carbon::parse($row['waiting_since'])->format('d M Y') }}</small></span>
                            <span>days <span aria-hidden="true">→</span></span>
                        </a></li>
                    @endforeach
                </ul>
            </details>
        @else
            <p class="corrective-period-label">No current objectives with a recorded waiting date in this view.</p>
        @endif
        @if($waiting->count() > $datedWaiting->count())
            <p class="corrective-workload-caption">{{ number_format($waiting->count() - $datedWaiting->count()) }} awaiting a decision with no usable waiting date.</p>
        @endif
    </section>

    <section class="corrective-analysis-panel" aria-labelledby="objective-strategy-gaps">
        <h2 id="objective-strategy-gaps">Strategic coverage gaps</h2>
        <p class="corrective-workload-caption">Current approved objectives in this view and strategic objectives for {{ $strategyYear }}.</p>
        <ul class="corrective-follow-up">
            <li><a href="{{ $insightLink('strategic-unlinked', ['period' => 'current']) }}">
                <strong class="corrective-follow-up-count @if($unlinked) objective-workflow-count module-stage-badge--warning @endif">{{ number_format($unlinked) }}</strong>
                <span><strong>Approved objectives without a strategic link</strong><small>{{ number_format($approvedCurrent->count()) }} current approved objectives in scope.</small></span><span aria-hidden="true">→</span>
            </a></li>
            <li><a href="{{ route('objectives.strategy') }}">
                <strong class="corrective-follow-up-count @if($unsupported->isNotEmpty()) objective-workflow-count module-stage-badge--warning @endif">{{ number_format($unsupported->count()) }}</strong>
                <span><strong>Strategic objectives without current approved support</strong><small>{{ number_format($strategies->count()) }} strategic objectives in the planning year.</small></span><span aria-hidden="true">→</span>
            </a></li>
        </ul>
        @if($unsupported->isNotEmpty())
            <details class="corrective-trend-counts">
                <summary>View strategic objectives without support</summary>
                <ul>
                    @foreach($unsupported as $strategy)
                        <li><a href="{{ route('objectives.strategy.show', $strategy->id) }}">{{ $strategy->title }}</a></li>
                    @endforeach
                </ul>
            </details>
        @endif
    </section>

    @include('user.objectives.insights.department-chart', ['departmentObjectives' => $currentObjectives])
</div>
