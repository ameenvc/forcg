<section class="admin-home-panel mb-3" id="evaluation-history">
    <div class="admin-home-panel-heading">
        <h2>Evaluation history</h2>
        @if(($showHistoryLink ?? false) && !$vendor->is_deleted)
            <a href="{{ url('/user/vendor/history') }}?val={{ $vendor->id }}" class="btn btn-outline-primary">Open evaluation records</a>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter">
            <thead><tr><th scope="col">Cycle</th><th scope="col">Evaluation date</th><th scope="col">Period</th><th scope="col">Evaluators</th><th scope="col">Score</th><th scope="col">Result</th><th scope="col">Follow-up notes</th><th scope="col">Details</th></tr></thead>
            <tbody>
                @forelse($evaluations as $evaluation)
                    <tr>
                        <td>{{ $evaluation['cycle'] ?? '—' }}</td>
                        <td>{{ \App\Helpers\SafetyDisplay::date($evaluation['date']) }}</td>
                        <td>{{ $evaluation['period'] ?: '—' }}</td>
                        <td>{{ $evaluation['evaluator'] ?: '—' }}</td>
                        <td>{{ $evaluation['score'] !== null ? $evaluation['score'].'%' : '—' }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $evaluation['result'] ?? '')) ?: '—' }}</td>
                        <td class="text-wrap" style="white-space: pre-line">{{ $evaluation['notes'] ?: '—' }}</td>
                        <td>
                            @if($evaluation['cycle_id'] && !$vendor->is_deleted && (auth('admin')->check() || Gate::any(['approve-vendor', 'vendor-all-pages', 'enable-all'])))
                                <a href="{{ route('vendor.cycle.review', $evaluation['cycle_id']) }}">View submissions</a>
                            @elseif($evaluation['legacy_id'] && !$vendor->is_deleted)
                                <a href="{{ url('/user/vendor/history') }}?val={{ $vendor->id }}&amp;legacy=1&amp;evaluation={{ $evaluation['legacy_id'] }}">View record</a>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8">No completed evaluations recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($evaluations->hasPages()){{ $evaluations->links() }}@endif
</section>
