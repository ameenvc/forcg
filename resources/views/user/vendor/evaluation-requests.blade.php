    <section class="admin-home-panel mb-3">
        <div class="admin-home-panel-heading"><h2>Evaluation requests</h2></div>
        <div class="table-responsive">
            <table class="table table-vcenter mb-0">
                <thead><tr><th scope="col">Cycle</th><th scope="col">Requested</th><th scope="col">Due date at request</th><th scope="col">Request status</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                    @forelse($cycles as $cycle)
                        @php
                            $cycleDecision = $cycleDecisions->get($cycle->id)->decision ?? '';
                            $allSubmitted = (int) $cycleSubmissionCounts->get($cycle->id, 0) >= count(\App\Http\Controllers\VendorCycleController::ROLES);
                            $requestState = ['approved' => 'Approved', 'changes_requested' => 'Changes requested'][$cycleDecision]
                                ?? ($cycle->superseded_at ? 'Replaced by a later request' : ($allSubmitted ? 'Awaiting approval' : 'Awaiting evaluations'));
                        @endphp
                        <tr><td>{{ $cycleNumbers[$cycle->id] ?? '—' }}</td><td>{{ \App\Helpers\SafetyDisplay::date($cycle->requested_at) }}</td>
                            <td>{{ \App\Helpers\SafetyDisplay::date($cycle->due_date) }}</td>
                            <td>@include('shared.tables.workflow-status', ['stageMayWrap' => false, 'workflowStatus' => $requestState])</td>
                            <td>@if(!$vendor->is_deleted && $cycleDecisionsReady && (auth('admin')->check() || Gate::allows('approve-vendor')))
                                <a href="{{ route('vendor.cycle.review', $cycle->id) }}">Review submissions</a>
                            @endif</td></tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">No evaluation requests have been recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
