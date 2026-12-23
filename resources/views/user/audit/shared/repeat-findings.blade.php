<section class="corrective-analysis-panel" aria-labelledby="audit-repeat-findings">
    <h3 id="audit-repeat-findings">Repeat finding candidates by department</h3>
    <p class="corrective-workload-caption">Identical finding titles across separate linked audits in the current findings view. Confirm recurrence against the individual records.</p>
    @forelse($overview['repeatFindings'] as $department => $matches)
        <details class="corrective-trend-counts">
            <summary>{{ $department }} · {{ count($matches) }} matching {{ count($matches) === 1 ? 'title' : 'titles' }}</summary>
            <ul class="list-unstyled mt-2 mb-2">
                @foreach($matches as $match)
                    <li class="py-1">
                        <strong>{{ $match['title'] }}</strong> · {{ $match['audits'] }} audits
                        <ul>
                            @foreach($match['findings'] as $finding)
                                <li><a href="{{ route('user.actionsystem.detailopen', $finding->id) }}">{{ $finding->audit_reference }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>
        </details>
    @empty
        <p class="corrective-workload-caption">No matching titles across separate linked audits in this view.</p>
    @endforelse
</section>
