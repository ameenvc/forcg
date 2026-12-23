@extends('layouts.backend')

@section('content')
@component('user.managementreview.frame', ['reviewTitle' => 'Management Review Brief', 'reviewIcon' => 'fa-clipboard-list'])
@include('user.managementreview.year-toolbar')
@if(session('management_review_message'))
    <p class="alert alert-success" role="status">{{ session('management_review_message') }}</p>
@endif
<div class="management-review-brief">
    <div class="management-review-card mb-3 d-flex flex-wrap justify-content-between">
        <div class="mr-3"><strong>Live position</strong><br>{{ today('Asia/Riyadh')->format('d M Y') }} · Riyadh</div>
        <div class="mr-3"><strong>Review year {{ $year }}</strong><br>{{ $actions['overdue'] }} overdue meeting actions</div>
        <div><strong>Scheduled review · {{ $year }}</strong><br>
            @if($scheduledMeeting)
                <a href="{{ route('management.recordminutes', $scheduledMeeting->id) }}">{{ \Carbon\Carbon::parse($scheduledMeeting->date)->format('d M Y') }}</a>
            @else
                <a href="{{ route('management.addmanagementreview') }}">Schedule a meeting</a>
            @endif
        </div>
    </div>
    <div class="management-review-brief-grid">
        <div class="management-review-brief-stack">
            <section class="management-review-card" aria-labelledby="brief-decisions-title">
                <h2 id="brief-decisions-title"><i class="fa fa-gavel" aria-hidden="true"></i>Decisions needed</h2>
                @if($selectedDecision)
                    <section id="record-decision" class="management-review-decision-editor mb-3" tabindex="-1">
                        <h3 class="h5">{{ $selectedDecision['label'] }}</h3>
                        <a href="{{ route('management.brief', ['year' => $year]) }}#brief-decisions-title">Close editor</a>
                        @include('user.managementreview.direct-review-form', ['input' => $selectedDecision, 'decisionEditor' => true])
                    </section>
                @endif
                <div data-management-decisions data-refresh-url="{{ route('management.brief', ['year' => $year, 'decisions_only' => 1]) }}">
                    @include('user.managementreview.decision-list')
                </div>
            </section>
            <section class="management-review-card" aria-labelledby="brief-actions-title">
                <h2 id="brief-actions-title"><i class="fa fa-tasks" aria-hidden="true"></i>Action follow-up</h2>
                <p class="management-review-empty mb-2">Meeting actions for {{ $year }}, including open decisions carried forward.</p>
                <div class="corrective-analysis-overview">
                    @include('user.managementreview.metrics', ['metrics' => [
                        ['Overdue', $actions['overdue'], 'fa-clock', 'corrective-analysis-overdue'],
                        ['Open', $actions['open'], 'fa-tasks', ''],
                        ['Completed', $actions['completed'], 'fa-check-circle', ''],
                    ]])
                </div>
                <a class="btn btn-sm btn-outline-primary" href="{{ route('management.actions', ['year' => $year, 'carry' => 1]) }}">
                    View follow-up actions <i class="fa fa-arrow-right ml-1" aria-hidden="true"></i>
                </a>
                @if($directReviewsAvailable)
                    <hr>
                    <h3 class="h6">Live assigned actions</h3>
                    <ul class="list-unstyled">
                        @forelse(array_slice($assignedFollowUp, 0, 4) as $assignment)
                            <li class="py-2">
                                <a href="{{ route('management.actions', ['source' => 'direct', 'action_id' => $assignment->id]) }}">{{ \Illuminate\Support\Str::limit($assignment->action, 150) }}</a>
                                <small class="d-block">{{ optional($assignment->owner)->name ?: 'Owner unavailable' }} · {{ $assignment->due_date ? 'Due '.\Carbon\Carbon::parse($assignment->due_date)->format('d M Y') : 'No due date' }}</small>
                            </li>
                        @empty
                            <li class="management-review-empty">No open assigned actions for the live inputs you can access.</li>
                        @endforelse
                    </ul>
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('management.actions', ['year' => today('Asia/Riyadh')->year, 'source' => 'direct', 'carry' => 1]) }}">View direct actions</a>
                @endif
            </section>
            <section class="management-review-card" aria-labelledby="brief-performance-title">
                <h2 id="brief-performance-title"><i class="fa fa-chart-line" aria-hidden="true"></i>Overall performance</h2>
                <p class="management-review-empty mb-2">Each insight states its reporting period or current scope.</p>
                @forelse($performanceInsights as $insight)
                    <div class="management-review-insight">
                        <h3>{{ $insight['title'] }}</h3>
                        <p>{{ $insight['evidence'] }}</p>
                        <div class="management-review-insight-links">
                            @foreach($insight['links'] as [$label, $url])
                                <a href="{{ $url }}">{{ $label }} <span aria-hidden="true">→</span></a>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="management-review-empty">There isn’t enough recorded performance or follow-up data to summarize yet.</p>
                @endforelse
            </section>
            <section class="management-review-card" aria-labelledby="brief-inputs-title" data-review-item-picker>
                <h2 id="brief-inputs-title"><i class="fa fa-chart-line" aria-hidden="true"></i>Review inputs</h2>
                <p class="management-review-empty mb-2">Live position as of {{ today('Asia/Riyadh')->format('d M Y') }}.</p>
                @if(!$decisionsAvailable)
                    <p class="management-review-empty mb-2">Adding review items to the agenda is unavailable until the decisions database update is installed.</p>
                @elseif(!$scheduledMeeting)
                    <p class="management-review-empty mb-2">Select an item to schedule a meeting and add it to the agenda.</p>
                @endif
                @if($reviewInputs && ($decisionsAvailable || $canReviewDirectly))
                    <div class="management-review-selection-toolbar">
                        <span class="management-review-empty" data-review-selection-status role="status">Select an item</span>
                        @if($decisionsAvailable)
                            <form method="post" action="{{ $scheduledMeeting ? route('management.agenda.add', $scheduledMeeting->id) : '' }}" data-review-agenda-form>
                                @csrf
                                <input type="hidden" name="source">
                                @if($scheduledMeetings->isNotEmpty())
                                    <label class="mb-0" for="review-agenda-meeting">Meeting</label>
                                    <select class="form-control form-control-sm" id="review-agenda-meeting" data-review-agenda-meeting>
                                        @if($scheduledMeetings->count() > 1)<option value="">Choose a meeting</option>@endif
                                        @foreach($scheduledMeetings as $meeting)
                                            @php
                                                $existing = $agendaByMeeting->get($meeting->id, collect())->mapWithKeys(fn ($item) => [
                                                    $item->source => route('management.recordminutes', $meeting->id).'#decision-'.$item->id,
                                                ]);
                                            @endphp
                                            <option value="{{ route('management.agenda.add', $meeting->id) }}" data-agenda-items="{{ $existing->toJson() }}">
                                                {{ \Carbon\Carbon::parse($meeting->date)->format('d M Y') }}{{ $meeting->time ? ' · '.$meeting->time : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                                <button class="btn btn-sm btn-outline-primary" type="submit" disabled data-review-agenda-action>{{ $scheduledMeeting ? 'Add to agenda' : 'Schedule and add' }}</button>
                            </form>
                        @endif
                        @if($canReviewDirectly)
                            <button class="btn btn-sm btn-outline-primary" type="button" disabled data-review-direct-action aria-expanded="false">Review directly</button>
                        @endif
                    </div>
                @endif
                @php
                    $pillars = collect($reviewInputs)->pluck('esg_pillar')->filter()->unique();
                    $coverage = collect($reviewInputs)->firstWhere('source', 'esg-evidence-pending');
                @endphp
                @if($pillars->isNotEmpty())
                    <div class="form-inline my-2">
                        <label class="mr-2" for="review-esg-filter">ESG matters</label>
                        <select class="form-control form-control-sm" id="review-esg-filter" data-review-esg-filter>
                            <option value="">All review inputs</option>
                            <option value="esg">All ESG matters</option>
                            @foreach(\App\Services\ManagementReviewInputs::ESG_PILLARS as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="management-review-empty mb-2" data-review-esg-empty hidden>No review inputs match this pillar.</p>
                @endif
                @if(!empty($coverage['coverage_note']))
                    <p class="management-review-empty mb-2" data-review-esg-coverage>
                        <strong>Environmental</strong> · <a href="{{ $coverage['coverage_url'] }}">{{ $coverage['coverage_note'] }}</a>
                    </p>
                @endif
                <ul class="management-review-inputs management-review-indicators">
                    @forelse($reviewInputs as $input)
                        <li id="review-input-{{ $input['source'] }}" class="management-review-input-item" data-review-esg-pillar="{{ $input['esg_pillar'] ?? '' }}">
                            <div class="management-review-input-line">
                                @if($decisionsAvailable || $canReviewDirectly)
                                    <input type="checkbox" class="management-review-input-checkbox" data-review-item-choice
                                        value="{{ $input['source'] }}" aria-label="Select {{ $input['name'] }} · {{ $input['label'] }}"
                                        data-review-item-label="{{ $input['label'] }}"
                                        @if($decisionsAvailable && !$scheduledMeeting)
                                            data-review-agenda-link="{{ route('management.addmanagementreview', ['review_source' => $input['source']]) }}"
                                            data-review-agenda-label="Schedule and add"
                                        @endif
                                        @if($canReviewDirectly && old('source') === $input['source'] && old('submission_key')) checked @endif>
                                @endif
                                <a href="{{ $input['url'] }}">
                                    <span class="management-review-indicator-count {{ $input['count'] ? 'has-items' : '' }}">{{ number_format($input['count']) }}</span>
                                    <span>
                                        <small>{{ $input['name'] }}@if(!empty($input['esg_pillar'])) · {{ \App\Services\ManagementReviewInputs::ESG_PILLARS[$input['esg_pillar']] }}@endif</small>
                                        <strong>{{ $input['label'] }}</strong>
                                        @if($input['count'])<small>{{ $input['prompt'] }}</small>@endif
                                    </span>
                                    <i class="fa fa-chevron-right" aria-hidden="true"></i>
                                </a>
                            </div>
                            @if(($selectedDecision['source'] ?? null) !== $input['source'])
                                @include('user.managementreview.direct-review-form')
                            @endif
                        </li>
                    @empty
                        <li class="management-review-empty">No review indicators are available with your module access.</li>
                    @endforelse
                </ul>
            </section>
        </div>
        <aside class="management-review-brief-stack" aria-label="Review preparation">
            <section class="management-review-card" aria-labelledby="brief-minutes-title">
                <h2 id="brief-minutes-title"><i class="fa fa-history" aria-hidden="true"></i>Previous review</h2>
                @if($completedMeeting)
                    <p>{{ \Carbon\Carbon::parse($completedMeeting->date)->format('d M Y') }}</p>
                    <a class="d-block" href="{{ route('management.recordminutes', $completedMeeting->id) }}">Open completed meeting minutes <span aria-hidden="true">→</span></a>
                    <a class="d-block" href="{{ route('management.meetings', ['year' => $year, 'status' => 'Completed']) }}">View all completed meetings <span aria-hidden="true">→</span></a>
                    @if($completedMeeting->brief_snapshot)
                        <a class="d-block" href="{{ route('management.recordminutes', $completedMeeting->id) }}#saved-review-snapshot">Open saved review snapshot <span aria-hidden="true">→</span></a>
                    @endif
                @else
                    <p class="management-review-empty">No completed review is recorded for {{ $year }}.</p>
                @endif
            </section>
            <section class="management-review-card" aria-labelledby="brief-scheduled-title">
                <h2 id="brief-scheduled-title"><i class="fa fa-calendar-alt" aria-hidden="true"></i>Scheduled meetings · {{ $year }}</h2>
                @if($scheduledMeetings->isNotEmpty())
                    <ul class="management-review-inputs">
                        @foreach($scheduledMeetings as $meeting)
                            @php($location = is_numeric($meeting->location) ? optional($meeting->managementLocation)->name : $meeting->location)
                            <li>
                                <a href="{{ route('management.recordminutes', $meeting->id) }}">
                                    <i class="fa fa-calendar-day" aria-hidden="true"></i>
                                    <span>
                                        <strong>{{ \Carbon\Carbon::parse($meeting->date)->format('d M Y') }}{{ $meeting->time ? ' · '.$meeting->time : '' }}</strong>
                                        @if($location)<small>{{ $location }}</small>@endif
                                        @if($meeting->date < today('Asia/Riyadh')->toDateString())<small>Still open after scheduled date</small>@endif
                                    </span>
                                    <i class="fa fa-chevron-right" aria-hidden="true"></i>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="management-review-empty mb-2">No meetings are scheduled for {{ $year }}.</p>
                @endif
                <a class="btn btn-sm btn-outline-primary mt-2" href="{{ route('management.addmanagementreview') }}"><i class="fa fa-plus mr-1" aria-hidden="true"></i>Schedule meeting</a>
            </section>
        </aside>
    </div>
    @include('user.managementreview.iso-review-guide')
</div>
@endcomponent
@endsection
