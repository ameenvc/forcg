@php
    $isObservation = $safetyModule === 'hseobservation';
    $rating = $isObservation ? ($hsetypes[$issue->type] ?? $issue->type) : $issue->type;
    $tone = ['high' => 'high', 'moderate' => 'moderate', 'medium' => 'moderate', 'low' => 'low'][strtolower(trim((string) $rating))] ?? 'neutral';
    $display = function ($value) {
        $value = trim((string) $value);
        return $value === '' || strcasecmp($value, 'null') === 0 ? 'Not recorded' : $value;
    };
    $reference = $issue->register_reference;
    $responsiblePerson = $issue->responsible;
    $reportingAccount = $isObservation ? $issue->postedBy : $issue->postedByUser;
    $reportedName = $isObservation ? null : ($issue->reporter_name ?: $issue->reportedName);
    $reportingPerson = !$reportedName || $reportedName === ($reportingAccount->name ?? null) ? $reportingAccount : null;
    $approvingPerson = $isObservation ? $issue->approvedByHse : $issue->approvedByUser;
    $closingPerson = $isObservation ? $issue->closedByHse : $issue->closedByUser;
    $person = $responsiblePerson->name ?? $issue->responsibility;
    $reporter = $reportedName ?: ($reportingAccount->name ?? $issue->postedby);
    $reviewer = $approvingPerson->name ?? $issue->approvedby;
    $closedBy = $closingPerson->name ?? $issue->closedby;
    $department = $isObservation ? ($issue->departmentHse->departmentname ?? $issue->department) : $issue->department;
    $attachments = $isObservation ? [
        'Report evidence' => ($safetyIssueFiles ?? collect($issuedocs ?? [])->groupBy('id'))->get($issue->id, collect())->pluck('issue_file'),
        'Action evidence' => ($safetyActionFiles ?? collect($actiondocs ?? [])->groupBy('id'))->get($issue->id, collect())->pluck('action_file'),
    ] : [
        'Report evidence' => explode(',', (string) $issue->file),
        'Action evidence' => explode(',', (string) $issue->action_file),
    ];
    $attachments = collect($attachments)->map(function ($names) {
        return collect($names)->map(function ($name) { return trim((string) $name); })
            ->filter(function ($name) {
                return $name !== '' && strcasecmp($name, 'null') !== 0
                    && !in_array($name, ['.', '..'], true) && basename($name) === $name && strpos($name, '\\') === false;
            })->unique()->values();
    });
    $facts = [
        'Department' => $department, 'Area' => $issue->area,
        'Division' => $issue->division->name ?? null, 'Subdivision' => $issue->subdiv->name ?? null,
        'Due date' => \App\Helpers\SafetyDisplay::date($isObservation ? $issue->duedate : $issue->targetdate),
        'Implementation' => $issue->impl_status,
    ];
    if ($issue->issueid && $issue->issueid !== $reference) {
        $facts['Previous reference'] = $issue->issueid;
    }
    if ($isObservation) {
        $facts = ['Category' => $issue->categoryName] + $facts;
    } else {
        $facts += ['Reporter type' => $issue->reporter_type, 'Employee reference' => $issue->reportedId ?: $issue->employeeid,
            'Company' => $issue->company_name, 'Contact email' => $issue->email, 'Contact phone' => $issue->mobile_number,
            'Review authority' => $issue->reviewauthority, 'Closure authority' => $issue->closureauthority];
        if ($issue->employeeid) {
            $facts += ['Employee ID' => $issue->employeeid, 'Employee name' => $issue->employeeDetails->emp_name ?? null,
                'Employee department' => $issue->employeeDetails->department->departmentname ?? null];
        }
    }
@endphp
<div class="safety-detail-main">
    <section class="rq-section">
        <h3>Assessment &amp; context</h3>
        <div class="rq-assessment">
            <div><span>Rating</span><strong class="rq-tone-{{ $tone }}">{{ $display($rating) }}</strong></div>
            <div><span>Process stage</span><strong>{{ $display(\App\Helpers\SafetyDisplay::stage($issue->processstage)) }}</strong></div>
            <div><span>Record status</span><strong>{{ $display($issue->status) }}</strong></div>
        </div>
        <dl class="rq-facts">
            @foreach($facts as $label => $value)
                <div><dt>{{ $label }}</dt><dd>{{ $display($value) }}</dd></div>
            @endforeach
        </dl>
    </section>
    <section class="rq-section">
        <h3>{{ $isObservation ? 'Observation' : 'What happened' }}</h3>
        <p class="rq-prose">{{ $display($issue->observation) }}</p>
    </section>
    <div class="rq-columns{{ $isObservation ? ' safety-description-stack' : '' }}">
        @foreach(['Recommended action' => $issue->agreedaction, 'Correction' => $issue->correction,
            'Root cause' => $issue->rootcause, 'Corrective action' => $issue->correctiveaction] as $label => $value)
            @if($display($value) !== 'Not recorded')
                <section class="rq-section"><h3>{{ $label }}</h3><p class="rq-prose">{{ $display($value) }}</p></section>
            @endif
        @endforeach
    </div>
    <section class="rq-section">
        <h3>Evidence</h3>
        @forelse($attachments->filter(function ($files) { return $files->isNotEmpty(); }) as $group => $files)
            <h4 class="safety-evidence-heading">{{ $group }}</h4>
            @foreach($files as $file)
                @php
                    $directory = $isObservation ? 'issue_hse'
                        : (is_file(public_path('storage/nearmiss/' . $file)) ? 'nearmiss' : 'issue_files');
                    $url = $isObservation ? route('hseobservation.attachment.download', ['name' => $file]) : asset('storage/' . $directory . '/' . rawurlencode($file));
                    $isImage = in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'bmp'], true);
                @endphp
                <div class="rq-action-row safety-attachment">
                    <div class="safety-attachment-label">
                        @if($isImage)
                            <span class="safety-attachment-preview">
                                <img src="{{ $url }}" alt="" loading="lazy" decoding="async" width="64" height="48">
                            </span>
                        @endif
                        <span>{{ $file }}</span>
                    </div>
                    <a href="{{ $url }}" download="{{ $file }}" aria-label="Download {{ $file }}">Download</a>
                </div>
            @endforeach
        @empty
            <p class="rq-prose">No attachments recorded.</p>
        @endforelse
    </section>
    @foreach(['Action review feedback' => $issue->action_remarks, 'Closure review feedback' => $issue->remarks,
        'Initial review feedback' => $isObservation ? null : $issue->initial_reviewed_rejection] as $label => $feedback)
        @if(filled($feedback) && strcasecmp(trim((string) $feedback), 'null') !== 0)
            <section class="rq-section"><h3>{{ $label }}</h3><p class="rq-prose">{{ $feedback }}</p></section>
        @endif
    @endforeach
</div>
<div class="safety-detail-side">
    <section class="rq-section">
        <h3>Accountability</h3>
        <dl class="rq-facts rq-two">
            <div><dt>Responsible person</dt><dd>@include('user.safety.detail-person', ['owner' => $responsiblePerson, 'fallback' => $display($person)])</dd></div>
            <div><dt>Approved by</dt><dd>@include('user.safety.detail-person', ['owner' => $approvingPerson, 'fallback' => $display($reviewer)])</dd></div>
        </dl>
    </section>
    <section class="rq-section">
        <h3>Record history</h3>
        <div class="rq-audit">
            <div><span>Reported by</span>@include('user.safety.detail-person', ['owner' => $reportingPerson, 'fallback' => $display($reporter)])<time>{{ $isObservation && $issue->created_at ? $issue->created_at->format('d M Y, h:i A') : \App\Helpers\SafetyDisplay::date($isObservation ? $issue->postdate : $issue->created_at) }}</time></div>
            @if($closedBy)<div><span>Closed by</span>@include('user.safety.detail-person', ['owner' => $closingPerson, 'fallback' => $display($closedBy)])@if($isObservation)<time>{{ $issue->closed_at ? \Illuminate\Support\Carbon::parse($issue->closed_at)->format('d M Y, h:i A') : \App\Helpers\SafetyDisplay::date($issue->closed) }}</time>@endif</div>@endif
            @if(!$isObservation && $issue->initial_reviewed_at)
                <div><span>Initial review</span>@include('user.safety.detail-person', ['owner' => $issue->initialReviewByUser, 'fallback' => $display(null)])<time>{{ $issue->initial_reviewed_at }}</time></div>
            @endif
        </div>
    </section>
</div>
