@php
    $review = $analysisData['reviewQueue'];
@endphp
<section class="risk-profile-summary" aria-labelledby="risk-profile-title">
    <div class="risk-profile-heading">
        <h2 id="risk-profile-title">Risk profile</h2>
        <p data-risk-profile-scope>All groups</p>
    </div>
    <div class="risk-coverage">
        <div class="risk-coverage-ring" data-risk-review-ring style="--review-angle: {{ ($review['rate'] ?? 0) * 3.6 }}deg" aria-hidden="true">
            <strong data-risk-review-rate>{{ $review['rate'] === null ? '—' : $review['rate'].'%' }}</strong>
        </div>
        <div>
            <strong>Pending periodic review</strong>
            <p data-risk-review-caption>
                @if($review['total'])
                    {{ number_format($review['pending']) }} of {{ number_format($review['total']) }} risks awaiting review ({{ $review['rate'] }}%)
                @else
                    No active risks or risks awaiting periodic review
                @endif
            </p>
        </div>
    </div>
    <dl class="risk-profile-metrics">
        <div><dt>High-rated risks</dt><dd><strong data-analysis-count="High">{{ number_format($counts['High']) }}</strong></dd></div>
        <div><dt>Owner not recorded</dt><dd><strong data-analysis-quality="unassigned_owner">{{ number_format($analysisData['quality']['unassigned_owner']) }}</strong></dd></div>
        <div><dt>Response not recorded</dt><dd><strong data-analysis-quality="missing_response">{{ number_format($analysisData['quality']['missing_response']) }}</strong></dd></div>
    </dl>
    <nav aria-label="Risk profile sections">
        <a href="#risk-analysis-groups">Explore risk groups <span aria-hidden="true">→</span></a>
    </nav>
</section>
