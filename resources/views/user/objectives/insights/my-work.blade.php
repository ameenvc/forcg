<section class="corrective-analysis-panel corrective-my-work" aria-labelledby="objective-my-work">
    <div class="corrective-attention-heading">
        <h2 id="objective-my-work"><span class="corrective-attention-icon" aria-hidden="true">@include('user.audit.shared.icon', ['auditIcon' => 'users'])</span>My work</h2>
        <a href="{{ $insightLink('my-open') }}">Open my objectives <span aria-hidden="true">→</span></a>
    </div>
    <ul class="corrective-follow-up">
        @foreach([
            'my-overdue' => ['Overdue objectives', 'Open objectives assigned to you that are past due.'],
            'my-review' => ['Awaiting my review', 'Assigned reviews you still need to complete.'],
            'my-approval' => ['Awaiting my approval', 'Reviewed objectives assigned to you for approval.'],
            'my-open' => ['All my open objectives', 'Your assigned objectives and pending decisions.'],
        ] as $metric => [$label, $description])
            @php($count = $insights->selectRows($snapshot, $metric)->count())
            <li><a href="{{ $insightLink($metric) }}">
                <strong class="corrective-follow-up-count @if($count && $metric === 'my-overdue') corrective-analysis-overdue @endif">{{ number_format($count) }}</strong>
                <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span><span aria-hidden="true">→</span>
            </a></li>
        @endforeach
    </ul>
</section>
