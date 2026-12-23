@if($showActionCounts ?? true)
<p class="d-flex flex-wrap mb-3">
    <span class="badge badge-primary mr-2 p-2">{{ $actions['open'] }} open</span>
    <span class="badge {{ $actions['overdue'] ? 'badge-danger' : 'badge-secondary' }} mr-2 p-2">{{ $actions['overdue'] }} overdue</span>
    <span class="badge badge-success p-2">{{ $actions['completed'] }} completed</span>
</p>
@endif
@if($actions['rows'])
    <div data-review-table>
    @include('user.managementreview.table-filters', [
        'filterPlaceholder' => 'Search actions or owners…',
        'filterOptions' => ['open' => 'Open', 'completed' => 'Completed'],
    ])
    <div class="management-review-table table-responsive" role="region" aria-label="Action follow-up table" tabindex="0">
        <table class="table table-vcenter risk-module-table mb-0">
            <thead><tr><th scope="col">Action</th><th scope="col">Owner</th><th scope="col">Due</th><th scope="col">Status</th></tr></thead>
            <tbody>
                @foreach($actions['rows'] as $action)
                    <tr data-review-row="{{ in_array(strtolower(trim((string) $action['status'])), ['closed', 'closed after due', 'completed'], true) ? 'completed' : 'open' }}">
                        <td><strong>{{ $action['issueid'] }}</strong> {{ $action['title'] }}
                            <a class="d-block small" href="{{ route('management.recordminutes', $action['management_review_schedule_id']) }}{{ isset($action['decision_id']) ? '#decision-'.$action['decision_id'] : '' }}">{{ isset($action['decision_id']) ? 'Open decision' : 'Meeting minutes' }}</a>
                        </td>
                        <td>{{ $action['correction_responsibility'] ?: 'Unassigned' }}</td>
                        <td>{{ $action['correction_target_date'] ?: 'Not set' }}</td>
                        <td>{{ !$action['status'] || $action['status'] === 'NULL' ? 'Open' : ucfirst($action['status']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="management-review-empty mt-2" data-review-no-match hidden>No displayed actions match these filters.</p>
    </div>
    @if(count($actions['rows']) < $actions['open'] + $actions['completed'])
        <p class="small text-muted mb-0 mt-2">Showing {{ count($actions['rows']) }} actions, with overdue actions first.</p>
    @endif
@else
    <p class="mb-0 text-muted">No linked actions are recorded.</p>
@endif
