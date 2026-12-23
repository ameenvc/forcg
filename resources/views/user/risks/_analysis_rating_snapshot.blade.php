@php
    $highShare = $counts['total'] ? round(100 * $counts['High'] / $counts['total']) : 0;
@endphp
<div class="analysis-overview">
    <section class="analysis-card"><div class="analysis-card-heading"><div><h2><span class="risk-analysis-section-icon" aria-hidden="true">@include('user.audit.shared.icon',['auditIcon'=>'chart'])</span>Rating distribution</h2><p id="analysis-selected-scope">All groups</p></div><span class="analysis-current">Current snapshot</span></div>
        <div class="analysis-distribution"><div class="analysis-donut" id="analysis-donut" role="img" aria-label="Risk distribution"><div><strong id="analysis-donut-total">{{ $counts['total'] }}</strong><span>recorded risks</span></div></div><div class="analysis-legend">
            @foreach(['High', 'Moderate', 'Low', 'Unassessed'] as $rating)<div><span><i data-rating="{{ $rating }}" aria-hidden="true"></i>{{ $rating }}</span><strong data-analysis-legend="{{ $rating }}">{{ $counts[$rating] }}</strong><small data-analysis-percent="{{ $rating }}">{{ $counts['total'] ? round(100 * $counts[$rating] / $counts['total']) : 0 }}%</small></div>@endforeach
        </div></div><p class="analysis-note" id="analysis-rating-note">{{ $highShare }}% of recorded risks are rated High. Ratings use the approved 3 × 3 matrix.</p>
    </section>
    <section class="analysis-card" id="risk-analysis-groups"><div class="analysis-card-heading"><div><h2><span class="risk-analysis-section-icon" aria-hidden="true">@include('user.audit.shared.icon',['auditIcon'=>'layers'])</span>Risk groups</h2><p>Select a group to explore its profile.</p></div><button type="button" class="analysis-reset" id="analysis-reset">Reset view</button></div>
        <p class="analysis-group-hint">Swipe to see all ratings</p>
        <div class="analysis-group-scroll" role="region" aria-label="Risk group ratings; scroll for more columns" tabindex="0">
            <table class="analysis-group-table risk-count-table" aria-label="Risk groups by rating">
                <thead><tr><th scope="col">Group</th><th scope="col">Total</th><th scope="col">High</th><th scope="col">Moderate</th><th scope="col">Low</th><th scope="col">Unassessed</th></tr></thead>
                <tbody>
                    @forelse($analysisData['groups'] as $group => $groupData)
                        <tr data-analysis-group-row="{{ $group }}">
                            <th scope="row"><button type="button" data-analysis-group="{{ $group }}" aria-pressed="false">{{ $group }}</button></th>
                            @foreach(['total', 'High', 'Moderate', 'Low', 'Unassessed'] as $rating)
                                <td data-severity="{{ strtolower($rating) }}"><strong>{{ number_format($groupData['counts'][$rating]) }}</strong></td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="6">No risk groups to display yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
