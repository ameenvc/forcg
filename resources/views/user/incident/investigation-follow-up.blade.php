<section class="corrective-analysis-panel incident-investigation-panel" aria-labelledby="incident-investigation-title">
    <p class="corrective-analysis-eyebrow">Follow-up</p>
    <h3 id="incident-investigation-title">Investigation status</h3>
    <p class="corrective-workload-caption">Expand a status to view the matching incidents.</p>
    @php
        $byStatus = $incidentOverview['investigationRecords'];
        $priority = ['Under Investigation', 'Need Improvement', 'Reviewed'];
        $statusDescriptions = [
            'Under Investigation' => 'The assigned team is investigating the incident.',
            'Reviewed' => 'The investigation has been reviewed.',
            'Not Needed' => 'A separate investigation was deemed unnecessary.',
            'Approved' => 'The investigation has been approved.',
            'Unspecified' => 'No investigation status has been recorded.',
            'Need Improvement' => 'The investigation needs changes before it can proceed.',
            'Rejected' => 'The investigation was returned for further work.',
            'Investigation Completed' => 'The investigation findings have been submitted.',
        ];
        $statuses = array_unique(array_merge(array_intersect($priority, $chart['labels']), $chart['labels']));
    @endphp
    @if($statuses)
        <ul class="corrective-follow-up">
            @foreach($statuses as $status)
                <li>
                    <details>
                        <summary>
                            <strong class="corrective-follow-up-count">{{ number_format($byStatus[$status]->count()) }}</strong>
                            <span><strong>{{ $status }}</strong><small>{{ $statusDescriptions[$status] ?? 'View incidents with this recorded status.' }}</small></span>
                            <span aria-hidden="true">→</span>
                        </summary>
                        <ul class="list-unstyled pl-3">
                            @foreach($byStatus[$status] as $record)
                                <li class="py-1"><a class="d-inline p-0 border-0" href="{{ $record['url'] }}">{{ $record['reference'] }} · {{ $record['title'] }}</a></li>
                            @endforeach
                        </ul>
                    </details>
                </li>
            @endforeach
        </ul>
    @else
        <p class="corrective-workload-caption">No incidents match this view.</p>
    @endif
</section>
