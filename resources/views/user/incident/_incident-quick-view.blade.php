@include('user.record-workflow.record-actions', ['workflowActions' => app(\App\Services\RegisterWorkflowActions::class)->incident($incident, Auth::user())])
@php
    $hasReview = in_array($incident->reviewed, ['Reviewed', 'Approved', 'Under Secondary Review', 'Need Improvement', 'Closed'], true);
    $hasInvestigation = in_array($incident->investigation_status, ['Investigation Completed', 'Need Improvement', 'Approved'], true);
    $reportedInjury = strcasecmp((string) $incident->any_person_injured, 'yes') === 0;
    $otherInjuredPerson = $incident->injuredperson === 'other';
    $attachmentDirectory = rawurlencode(str_replace('/', '_', $incident->report_no));
    $attachmentGroups = ['Reporter attachments' => $incident->attachmentby_reporter];
    if ($hasReview) {
        $attachmentGroups['Reviewer attachments'] = $incident->attachmentby_reviewer;
    }
@endphp
@include('user.record-workflow.quick-view-heading', [
    'quickViewLabel' => 'Incident · ' . $incident->report_no,
    'quickViewTitle' => $incident->title ?? \App\Services\IncidentTitles::fromReport($incident),
    'quickViewTitleId' => 'incident-quick-title-' . $incident->id,
])
<div class="modal-body rq-body">
    <section class="rq-section">
        <h3>Incident overview</h3>
        <div class="rq-assessment">
            <div>
                <span>Record ID</span>
                <strong><span class="module-record-reference">{{ sprintf('INC-%06d', $incident->id) }}</span></strong>
            </div>
            <div>
                <span>Incident type</span>
                <strong>{{ $incident->incident_type ?: '—' }}</strong>
            </div>
            <div>
                <span>Process stage</span>
                @include('user.incident._quick-view-status')
            </div>
        </div>
        @include('user.incident._quick-view-facts', ['facts' => [
            'Incident date' => $incident->incidentdate,
            'Incident time' => $incident->time,
            'Location' => $incident->incidentplace,
            'Department' => optional($incident->departmentOfIncident)->departmentname ?? $incident->department,
            'Division' => optional($incident->division)->name,
            'Subdivision' => optional($incident->subdiv)->name,
            'Area' => $incident->area,
            'Injury reported' => $incident->any_person_injured,
        ]])
    </section>
    <div class="rq-columns">
        <section class="rq-section">
            <h3>Description</h3>
            <p class="rq-prose">{{ $incident->incidentdesc ?: '—' }}</p>
        </section>
        <section class="rq-section">
            <h3>Immediate actions</h3>
            <p class="rq-prose">{{ $incident->actions ?: '—' }}</p>
        </section>
    </div>

    @if($reportedInjury || filled($incident->hospital) || filled($incident->emplyoer) || filled($incident->trade_or_occupation))
        <section class="rq-section">
            <h3>Injury and treatment</h3>
            @include('user.incident._quick-view-facts', ['facts' => ($reportedInjury ? [
                'Injured person' => $otherInjuredPerson ? $incident->injured_person_oth_name : $incident->injuredperson,
                'Employee ID' => $otherInjuredPerson ? $incident->injured_person_oth_empid : $incident->empid,
                'Position' => $otherInjuredPerson ? $incident->injured_person_oth_position : $incident->injured_person_position,
                'Department' => $otherInjuredPerson
                    ? (optional($incident->injuredPersonOthDepartment)->departmentname ?? $incident->injured_person_oth_dept)
                    : (optional($incident->injuredPersonDepartment)->departmentname ?? $incident->injured_person_dept),
            ] : []) + [
                'Hospital' => $incident->hospital,
                'Employer' => $incident->emplyoer,
                'Trade or occupation' => $incident->trade_or_occupation,
            ]])
        </section>
    @endif

    @if($hasReview)
        <section class="rq-section">
            <h3>Review and investigation decision</h3>
            @include('user.incident._quick-view-facts', ['facts' => [
                'Further investigation needed' => $incident->further_investigate,
                'Reviewed by' => $incident->reviewed_by,
                'Reviewed on' => $incident->reviewed_at,
            ] + ($incident->further_investigate === 'yes' && $incident->investigator ? [
                'Investigation lead' => optional($incident->investigator->user)->name,
                'Team members' => $incident->investigator->tmembersnames,
                'Investigation due date' => $incident->investigator->targetdate,
            ] : [])])
            @if($incident->further_investigate !== 'yes' && filled($incident->justification))
                <p class="rq-prose mt-3">{{ $incident->justification }}</p>
            @endif
        </section>
        <section class="rq-section">
            <h3>Review assessment</h3>
            @include('user.incident._quick-view-facts', ['facts' => [
                'Control measures' => $incident->eval,
                'Public reaction' => $incident->pubrec,
                'Probability of occurrence' => $incident->probablity,
                'Financial loss severity' => $incident->finloss,
                'Community impact' => $incident->efcom,
                'Human trauma severity' => $incident->humtur,
                'Potential for loss' => $incident->potloss,
                'Potential loss severity' => $incident->sevpotloss,
                'Probability of recurrence' => $incident->porbocc,
                'Potential risk factor' => $incident->severity,
            ]])
        </section>
    @endif

    @if(filled($incident->improve_investigation) || ($incident->reviewed === 'Need Improvement' && filled($incident->improve_justification)))
        <section class="rq-section">
            <h3>Review feedback</h3>
            <p class="rq-prose">{{ $incident->improve_investigation }}</p>
            @if($incident->reviewed === 'Need Improvement')
                <p class="rq-prose">{{ $incident->improve_justification }}</p>
            @endif
        </section>
    @endif

    @if($hasInvestigation)
        @php
            $prevention = array_map('trim', explode(',', (string) $incident->prevent));
            $prevention = array_map(function ($method) use ($incident) {
                return $method === 'Other' ? $incident->prevent_other : $method;
            }, $prevention);
        @endphp
        <section class="rq-section">
            <h3>Investigation findings</h3>
            <p class="rq-prose mb-3">{{ $incident->investigatordisc ?: '—' }}</p>
            @include('user.incident._quick-view-facts', ['facts' => [
                'Activity at time of incident' => $incident->activity,
                'Body parts affected' => $incident->bodypart,
                'Unsafe work condition' => $incident->unsafework,
                'Unsafe act' => $incident->unsafeact,
                'Protective equipment' => $incident->ppkit,
            ]])
        </section>
        <section class="rq-section">
            <h3>Work controls and prevention</h3>
            @include('user.incident._quick-view-facts', ['facts' =>
                ['Risk assessment completed' => $incident->riskassessment]
                + ($incident->riskassessment === 'yes' ? ['Risk assessment number' => $incident->riskassess] : [])
                + ['Toolbox briefing held' => $incident->toolbox]
                + ($incident->toolbox === 'yes' ? ['Toolbox briefing date' => $incident->tooldate] : [])
                + ['Worker trained' => $incident->training]
                + ($incident->training === 'yes' ? ['Training date' => $incident->traindate] : [])
                + ['Worker authorized' => $incident->autherised, 'Target date' => $incident->currective_targdate],
            ])
            @if(array_filter($prevention))
                <h4 class="font-size-sm mt-3 mb-1">Prevention measures</h4>
                <p class="rq-prose">{{ implode(', ', array_filter($prevention)) }}</p>
            @endif
        </section>
    @endif

    @include('user.incident._linked-actions', ['quickActions' => true])
    @foreach($attachmentGroups as $label => $attachments)
        @php($files = array_filter(array_map('trim', explode(',', (string) $attachments))))
        @if($files)
            <section class="rq-section">
                <h3>{{ $label }}</h3>
                <div class="rq-tags">
                    @foreach($files as $filename)
                        <a href="{{ asset('storage/IncidentFiles/' . $attachmentDirectory . '/' . rawurlencode($filename)) }}" download="{{ $filename }}">
                            <i class="fa fa-download" aria-hidden="true"></i> {{ $filename }}
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach

    <section class="rq-section">
        <h3>Record history</h3>
        @include('user.incident._quick-view-facts', ['facts' => [
            'Report number' => $incident->report_no,
            'Added by' => $incident->addedby,
            'Added on' => $incident->addeddate,
            'Local regulation' => $incident->local_regulation,
        ]])
    </section>
</div>
<footer class="modal-footer rq-footer">
    <button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>
    <a class="btn rq-button rq-primary" href="{{ route('operational.detail', ['module' => 'incident', 'id' => $incident->id]) }}">Open full record <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
</footer>
