@include('user.record-workflow.record-actions', ['workflowActions' => app(\App\Services\RegisterWorkflowActions::class)->incident($incident, Auth::user())])
<div class="incident-record-detail">
    <section class="record-analysis-card incident-record-section" aria-labelledby="incident-overview-title">
        <div class="incident-record-heading">
            <h2 id="incident-overview-title">Incident overview</h2>
            <div class="incident-record-stage">
                <span>Stage</span>
                @include('user.incident._quick-view-status', ['investigationOnly' => false])
            </div>
        </div>
        <dl class="incident-record-facts">
            @foreach(['Record ID', 'Report number', 'Incident type', 'Incident date', 'Department', 'Investigation lead', 'Incident location'] as $label)
                <div @if($label === 'Incident location') class="incident-record-location" @endif>
                    <dt>{{ $label }}</dt>
                    <dd>
                        @if($label === 'Record ID')
                            <span class="module-record-reference">{{ $facts[$label] }}</span>
                        @else
                            {{ filled($facts[$label] ?? null) ? $facts[$label] : '—' }}
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section class="record-analysis-card incident-record-section" aria-labelledby="incident-response-title">
        <h2 id="incident-response-title">Incident and response</h2>
        @foreach(['Description', 'Immediate actions'] as $label)
            <div class="incident-record-narrative">
                <h3>{{ $label }}</h3>
                <div class="incident-record-text">{{ filled($facts[$label] ?? null) ? $facts[$label] : '—' }}</div>
            </div>
        @endforeach
    </section>

    <section class="record-analysis-card incident-record-section" aria-labelledby="incident-investigation-title">
        <h2 id="incident-investigation-title">Investigation findings</h2>
        <div class="incident-record-findings">
            @foreach(['Root cause', 'Investigation recommendations'] as $label)
                <div class="incident-record-narrative">
                    <h3>{{ $label }}</h3>
                    <div class="incident-record-text">{{ filled($facts[$label] ?? null) ? $facts[$label] : '—' }}</div>
                </div>
            @endforeach
        </div>
    </section>
</div>
