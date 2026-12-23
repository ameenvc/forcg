<section id="compliance-renewals" class="corrective-analysis-panel" aria-labelledby="compliance-renewals-title">
    <p class="corrective-analysis-eyebrow">Follow-up</p>
    <h3 id="compliance-renewals-title">Licence renewal priorities</h3>
    <p class="corrective-workload-caption">Recorded expiry dates as of {{ $licenceRenewals['as_of'] }}.</p>
    <ul class="corrective-follow-up">
        @foreach([
            ['Expired', 'expired', 'Review renewal or closure.'],
            ['Due within 30 days', 'due30', 'Includes licences due today.'],
            ['Due within 90 days', 'due90', 'Includes licences due within the next 30 days.'],
            ['Missing or invalid expiry', 'missing', 'Complete the expiry date for renewal planning.'],
        ] as [$label, $key, $note])
            <li><a href="{{ route('user.compliance.viewlicensepermit', ['renewal' => $key]) }}">
                <strong class="corrective-follow-up-count {{ $key === 'expired' ? 'corrective-analysis-overdue' : '' }}">{{ number_format($licenceRenewals[$key]) }}</strong>
                <span><strong>{{ $label }}</strong><small>{{ $note }}</small></span><span aria-hidden="true">→</span>
            </a></li>
        @endforeach
    </ul>
</section>
