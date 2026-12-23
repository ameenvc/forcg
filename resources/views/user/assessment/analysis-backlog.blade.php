@php
    $backlog = $priority['backlog'];
    $year = $drilldown['opened_year'] ?? null;
    $metrics = [
        'open' => ['Active assessments', 'folder-open', 'Assessments across active workflow stages.'],
        'overdue' => ['Overdue', 'clock', 'Assessments with overdue follow-up actions.'],
        'review' => ['In review', 'search', $environmental ? 'Assessments awaiting review or approval.' : 'Assessments awaiting initial review.'],
        'verification' => ['Awaiting verification', 'check-circle', 'Assessments with submitted follow-up actions.'],
    ];
    $work = [
        'overdue' => ['My overdue actions', 'Assessments with overdue actions assigned to you.'],
        'review' => ['Assessments in review', 'Assessments you can review.'],
        'verification' => ['Awaiting verification', 'Assessments with actions you can verify.'],
        'open' => ['All my work', 'Assessments with a pending task or decision for you.'],
    ];
    $registerLink = function ($queue = 'open', $personal = false) use ($register, $drilldown) {
        $query = $drilldown + ($queue === 'open' ? [] : ['attention' => $queue]) + ($personal ? ['work' => 1] : []);
        return $register.($query ? '?'.http_build_query($query) : '');
    };
    $attention = $backlog['attention']->concat($priority['queue']->whereNotIn('id', $backlog['attention']->pluck('id')))->take(6);
    $open = $backlog['counts']['open'];
    $review = $backlog['counts']['review'];
    $rate = $open ? (int) round($review * 100 / $open) : null;
@endphp
<section class="record-workflow risk-backlog" id="assessment-overview-attention" aria-label="Assessment backlog">
    <div class="corrective-analysis-overview">
        @include('user.record-workflow.backlog-toolbar', [
            'backlogAsOf' => 'As of '.today()->format('d M Y'),
            'backlogYear' => $year,
            'backlogYears' => $priority['years'],
            'backlogInputId' => 'assessment-backlog-year',
            'backlogAction' => url()->current().'#assessment-overview-attention',
            'backlogFilterContext' => array_diff_key($drilldown, ['opened_year' => true]),
        ])

        <div class="corrective-analysis-metrics">
            @foreach($metrics as $key => [$label, $icon, $description])
                <a class="corrective-analysis-metric" href="{{ $registerLink($key) }}">
                    <span class="corrective-analysis-metric-label"><i class="fas fa-{{ $icon }}" aria-hidden="true"></i>{{ $label }}</span>
                    <strong @if($key === 'overdue') class="corrective-analysis-overdue" @endif>{{ number_format($backlog['counts'][$key]) }}</strong>
                    <span class="corrective-analysis-metric-description">{{ $description }}</span>
                </a>
            @endforeach
        </div>

        <div class="corrective-analysis-grid corrective-attention-grid risk-backlog-grid">
            <section class="corrective-analysis-panel corrective-attention-panel" aria-labelledby="assessment-attention-title">
                <div class="corrective-attention-heading">
                    <div>
                        <h2 id="assessment-attention-title"><span class="corrective-attention-icon" aria-hidden="true">@include('user.audit.shared.icon', ['auditIcon' => 'clipboard'])</span>Needs attention</h2>
                        <p class="corrective-attention-caption">{{ $attention->count() }} shown · {{ number_format($backlog['overdueActions']) }} overdue actions · {{ number_format($review) }} in review</p>
                    </div>
                    <a href="{{ $registerLink('overdue') }}">View overdue actions <span aria-hidden="true">→</span></a>
                </div>
                @if($attention->isNotEmpty())
                    <table class="corrective-attention-table" aria-labelledby="assessment-attention-title">
                        <thead><tr><th scope="col">Assessment</th><th scope="col">Responsible</th><th scope="col">Status</th><th scope="col">Pending for</th></tr></thead>
                        <tbody>
                            @foreach($attention as $item)
                                @php
                                    $isFollowup = isset($item->due);
                                    $stage = $isFollowup ? ($item->submitted_at ? 'Awaiting verification' : 'Open follow-up') : $item->stage;
                                    $legacyStart = !$isFollowup && $stage === 'Review Pending' ? ($item->created ?? null) : ($item->recorded_review ?? null);
                                    $since = \App\Services\AssessmentReviewTrend::validDate($item->stage_entered_at ?? $legacyStart);
                                    $days = $since !== null && $since <= today()->toDateString()
                                        ? (int) abs(\Carbon\Carbon::parse($since)->diffInDays(today())) : null;
                                    $stage = ['Rejected' => 'Changes requested', 'Reviewed' => 'Awaiting approval'][$stage] ?? $stage;
                                @endphp
                                <tr @if($isFollowup) data-priority="overdue" @endif>
                                    <th scope="row">
                                        @include('user.assessment.reference', [
                                            'environmentalReference' => $environmental,
                                            'itemReference' => false,
                                            'referenceId' => $item->id,
                                            'referenceUrl' => route($environmental ? 'enviaspects.assessment' : 'ohsrisk.assessment', ['assessmentId' => $item->id]),
                                        ])
                                        <span class="corrective-attention-issue">{{ $item->action ?? $item->activity }}</span>
                                        @if(isset($item->action))<span class="corrective-attention-target">{{ $item->activity }}</span>@endif
                                    </th>
                                    <td><span class="corrective-attention-mobile-label" aria-hidden="true">Responsible</span>{{ $item->responsible ?: 'Unassigned' }}</td>
                                    <td><span class="corrective-attention-mobile-label" aria-hidden="true">Status</span><span class="status status-secondary">{{ $stage }}</span></td>
                                    <td>
                                        <span class="corrective-attention-mobile-label" aria-hidden="true">Pending for</span>
                                        @if($days !== null)
                                            <strong>{{ number_format($days) }} {{ $days === 1 ? 'day' : 'days' }}</strong>
                                            <time class="corrective-attention-target" datetime="{{ $since }}">Since {{ \Carbon\Carbon::parse($since)->format('d M Y') }}</time>
                                        @else
                                            <span aria-label="Pending start date unavailable">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="corrective-attention-empty">No overdue actions or assessments awaiting a decision in this view.</p>
                @endif
            </section>

            <section class="corrective-analysis-panel corrective-my-work" aria-labelledby="assessment-work-title">
                <div class="corrective-attention-heading">
                    <h2 id="assessment-work-title"><span class="corrective-attention-icon" aria-hidden="true">@include('user.audit.shared.icon', ['auditIcon' => 'users'])</span>My work</h2>
                    <a href="{{ $registerLink('open', true) }}">Open My work <span aria-hidden="true">→</span></a>
                </div>
                <ul class="corrective-follow-up">
                    @foreach($work as $key => [$label, $description])
                        <li><a href="{{ $registerLink($key, true) }}">
                            <strong class="corrective-follow-up-count @if($key === 'overdue') corrective-analysis-overdue @endif">{{ number_format($backlog['myWork'][$key]) }}</strong>
                            <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span><span aria-hidden="true">→</span>
                        </a></li>
                    @endforeach
                </ul>
            </section>

            <section class="risk-profile-summary" aria-labelledby="assessment-backlog-profile-title">
                <div class="risk-profile-heading">
                    <h2 id="assessment-backlog-profile-title">{{ $environmental ? 'Aspect profile' : 'Risk profile' }}</h2>
                    <p>{{ $priority['departments'][$drilldown['department'] ?? 0] ?? 'All departments' }}</p>
                </div>
                <div class="risk-coverage">
                    <div class="risk-coverage-ring" style="--review-angle: {{ ($rate ?? 0) * 3.6 }}deg" aria-hidden="true">
                        <strong>{{ $rate === null ? '—' : $rate.'%' }}</strong>
                    </div>
                    <div>
                        <strong>{{ $environmental ? 'Awaiting review or approval' : 'Awaiting initial review' }}</strong>
                        <p>{{ $open ? number_format($review).' of '.number_format($open).' assessments ('.$rate.'%)' : 'No active assessments in this view' }}</p>
                    </div>
                </div>
                <dl class="risk-profile-metrics">
                    <div><dt>{{ $highLabel }}</dt><dd><strong>{{ number_format((int) $totals->high_count) }}</strong></dd></div>
                    <div><dt>Assessor not recorded</dt><dd><strong>{{ number_format($backlog['unassigned']) }}</strong></dd></div>
                    <div><dt>{{ $environmental ? 'Unrated aspects' : 'Unrated risks' }}</dt><dd><strong>{{ number_format((int) $totals->unrated) }}</strong></dd></div>
                </dl>
                <nav aria-label="Profile sections">
                    <a href="#assessment-overview-ratings">{{ $environmental ? 'Explore significance' : 'Explore risk ratings' }} <span aria-hidden="true">→</span></a>
                </nav>
            </section>
        </div>
    </div>
</section>
