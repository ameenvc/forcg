@php
    $metrics = [
        'open' => ['Open risks', 'folder-open', 'Risks across all open workflow stages.'],
        'overdue' => ['Overdue', 'clock', 'Open risks with a past target or mitigation due date.'],
        'review' => ['In review', 'search', 'Risks awaiting initial, action, or periodic review.'],
        'closure' => ['Awaiting closure', 'check-circle', 'Completed risks awaiting closure review.'],
    ];
    $queues = [
        'overdue' => ['Overdue risks', 'Risks with a past target or mitigation due date.'],
        'review' => ['Risks in review', 'Initial, action, and periodic reviews.'],
        'closure' => ['Awaiting closure', 'Completed risks awaiting closure review.'],
        'open' => ['All my open risks', 'Risks you own or are assigned to review.'],
    ];
    $yearQuery = $openedYear ? ['opened_year' => $openedYear] : [];
@endphp

<section class="record-workflow risk-backlog" id="risk-backlog" aria-label="Risk backlog">
    <div class="corrective-analysis-overview">
        @include('user.record-workflow.backlog-toolbar', [
            'backlogAsOf' => 'As of '.$backlogDate->format('d M Y'),
            'backlogYear' => $openedYear,
            'backlogYears' => array_map(fn ($date) => substr($date, 0, 4), array_keys($analysisData['dates'] ?? [])),
            'backlogInputId' => 'risk-backlog-year',
            'backlogAction' => route('risk.analysis').'#risk-backlog',
            'backlogFilterContext' => [
                'review_period' => ($reviewPeriod ?? 'monthly') === 'yearly' ? 'yearly' : null,
                'rating_year' => $ratingYear ?? null,
            ],
        ])

        <div class="corrective-analysis-metrics">
            @foreach($metrics as $key => [$label, $icon, $description])
                <a class="corrective-analysis-metric" href="{{ route('risk.index', $yearQuery + ['backlog' => $key]) }}">
                    <span class="corrective-analysis-metric-label"><i class="fas fa-{{ $icon }}" aria-hidden="true"></i>{{ $label }}</span>
                    <strong @if($key === 'overdue') class="corrective-analysis-overdue" @endif>{{ number_format($backlog['counts'][$key]) }}</strong>
                    <span class="corrective-analysis-metric-description">{{ $description }}</span>
                </a>
            @endforeach
        </div>

        <div class="corrective-analysis-grid corrective-attention-grid risk-backlog-grid">
            <section class="corrective-analysis-panel corrective-attention-panel" aria-labelledby="risk-backlog-attention">
                <div class="corrective-attention-heading">
                    <div>
                        <h2 id="risk-backlog-attention"><span class="corrective-attention-icon" aria-hidden="true">@include('user.audit.shared.icon', ['auditIcon' => 'clipboard'])</span>Needs attention</h2>
                        @if($backlog['attention'])
                            <p class="corrective-attention-caption">{{ count($backlog['attention']) }} shown · {{ number_format($backlog['workload']['overdueMitigations']) }} overdue actions · {{ number_format($backlog['missingMitigationCount']) }} high risks without mitigation</p>
                        @endif
                    </div>
                    <a href="{{ route('mitigations.index', $yearQuery + ['queue' => 'overdue']) }}">View overdue actions <span aria-hidden="true">→</span></a>
                </div>
                @if($backlog['attention'])
                    <table class="corrective-attention-table" aria-labelledby="risk-backlog-attention">
                        <thead><tr><th scope="col">Mitigation / risk</th><th scope="col">Responsible</th><th scope="col">Status</th><th scope="col">Due</th></tr></thead>
                        <tbody>
                            @foreach($backlog['attention'] as $item)
                                @php
                                    $risk = $item['risk'];
                                    $riskUrl = route('risk.detail', $risk->Rid);
                                    $action = $item['action'];
                                @endphp
                                <tr @if($action) data-priority="overdue" @endif>
                                    <th scope="row">
                                        @if($action)
                                            <a href="{{ route('mitigations.detail', $action->id) }}">{{ $action->action_id ?: 'Mitigation action' }}</a>
                                            <span class="corrective-attention-issue">{{ $action->action_name ?: 'Untitled action' }}</span>
                                        @else
                                            <a href="{{ $riskUrl }}">{{ $risk->grp_id ?: $risk->Rid }}</a>
                                            <span class="corrective-attention-issue">{{ $risk->riskname ?: 'Untitled risk' }}</span>
                                        @endif
                                    </th>
                                    <td><span class="corrective-attention-mobile-label" aria-hidden="true">Responsible</span>{{ $item['responsible'] ?: 'Unassigned' }}</td>
                                    <td>
                                        <span class="corrective-attention-mobile-label" aria-hidden="true">Status</span>
                                        @if($action)
                                            <span class="status {{ $action->status === 'not_started' ? 'status-warning' : 'status-secondary' }}">{{ $action->status === 'not_started' ? 'Not started' : 'In progress' }}</span>
                                        @else
                                            <span class="status status-red">High risk · No mitigation</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="corrective-attention-mobile-label" aria-hidden="true">Due</span>
                                        @if($action)
                                            <span class="corrective-attention-deadline" data-due-state="overdue">{{ number_format($item['days']) }} {{ $item['days'] === 1 ? 'day' : 'days' }} overdue</span>
                                            <time class="corrective-attention-target" datetime="{{ $item['due'] }}">{{ \Carbon\Carbon::parse($item['due'])->format('d M Y') }}</time>
                                        @else
                                            <span aria-label="No mitigation due date">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="corrective-attention-empty">No overdue mitigation actions or high risks without mitigation in this view.</p>
                @endif
            </section>

            <section class="corrective-analysis-panel corrective-my-work" aria-labelledby="risk-backlog-my-work">
                <div class="corrective-attention-heading">
                    <h2 id="risk-backlog-my-work"><span class="corrective-attention-icon" aria-hidden="true">@include('user.audit.shared.icon', ['auditIcon' => 'users'])</span>My work</h2>
                    <a href="{{ route('risk.mine', $yearQuery + ['backlog' => 'open']) }}">Open My risks <span aria-hidden="true">→</span></a>
                </div>
                <ul class="corrective-follow-up">
                    @foreach($queues as $key => [$label, $description])
                        <li><a href="{{ route('risk.mine', $yearQuery + ['backlog' => $key]) }}">
                            <strong class="corrective-follow-up-count @if($key === 'overdue') corrective-analysis-overdue @endif">{{ number_format($backlog['myWork'][$key]) }}</strong>
                            <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span><span aria-hidden="true">→</span>
                        </a></li>
                    @endforeach
                </ul>
            </section>
            @include('user.risks._analysis_dashboard')
        </div>
    </div>
</section>
