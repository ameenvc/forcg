<link rel="stylesheet" href="{{ versionedCache('css/corrective-analysis.css') }}">
<div class="record-workflow">
    <div class="corrective-analysis-overview">
        @include('user.record-workflow.backlog-toolbar', [
            'backlogAnchor' => 'incident-overview',
            'backlogAsOf' => 'As of '.$incidentOverview['asOf'],
            'backlogYear' => $incidentOverview['year'],
            'backlogYears' => $incidentOverview['years'],
            'backlogAction' => route('operational.analysis', ['module' => 'incident']).'#incident-overview',
            'backlogFilterContext' => [],
            'backlogInputId' => 'incident-opened-year',
        ])
        <div class="corrective-analysis-metrics">
            @foreach($incidentOverview['counts'] as $label => $count)
                <a class="corrective-analysis-metric" href="#incident-{{ \Illuminate\Support\Str::slug($label) }}" data-incident-queue-link>
                    <span class="corrective-analysis-metric-label">{{ $label }}</span>
                    <strong @if($label === 'Overdue corrective actions') class="corrective-analysis-overdue" @endif>{{ number_format($count) }}</strong>
                </a>
            @endforeach
        </div>
        <div class="corrective-analysis-grid corrective-attention-grid">
            <section class="corrective-analysis-panel" aria-labelledby="incident-attention">
                <h3 id="incident-attention">Needs attention</h3>
                @foreach($incidentOverview['groups'] as $label => $records)
                    @include('user.record-workflow.exception-records', [
                        'label' => $label, 'records' => $records,
                        'recordGroupId' => 'incident-'.\Illuminate\Support\Str::slug($label),
                    ])
                @endforeach
                @foreach($incidentOverview['headlineRecords'] as $label => $records)
                    @include('user.record-workflow.exception-records', [
                        'label' => $label, 'records' => $records,
                        'recordGroupId' => 'incident-'.\Illuminate\Support\Str::slug($label),
                    ])
                @endforeach
                @include('user.record-workflow.exception-records', [
                    'label' => 'Closed incidents', 'records' => $incidentOverview['closedRecords'], 'recordGroupId' => 'incident-closed',
                ])
            </section>
            @include('user.record-workflow.overview-profile', [
                'profileId' => 'incident-closure-profile',
                'profileTitle' => 'Incident closure',
                'profileMetric' => 'Incidents closed',
                'profileCount' => count($incidentOverview['closedRecords']),
                'profileTotal' => $incidentOverview['closureTotal'],
                'profileUnit' => 'incidents closed',
                'profileLinks' => ['#incident-closed' => 'View closed incidents'],
            ])
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('[data-incident-queue-link], a[href="#incident-closed"]').forEach(link => {
        link.addEventListener('click', () => {
            const queue = document.getElementById(link.hash.slice(1));
            if (queue) queue.open = true;
        });
    });
</script>
