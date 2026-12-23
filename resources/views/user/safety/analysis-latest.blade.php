<section class="safety-analysis-panel safety-analysis-latest" id="safety-latest" aria-labelledby="safety-latest-heading">
    <header class="safety-analysis-panel-heading"><h2 id="safety-latest-heading">Latest actions</h2></header>
    <div class="safety-analysis-table-scroll">
        <table class="table safety-analysis-table mb-0">
            <thead><tr><th scope="col">Record</th><th scope="col">Department</th><th scope="col">Process stage</th><th scope="col">Updated</th></tr></thead>
            <tbody>
                @forelse($data as $record)
                    @php
                        $department = $safetyModule === 'hseobservation'
                            ? ($record->departmentHse->departmentname ?? $record->department)
                            : $record->department;
                        $stage = (getProcessStageValue($record->processstage) ?: null)
                            ?? ($record->processstage ?: 'Not recorded');
                        $tone = preg_match('/rejected|need more action/i', $stage) ? 'High'
                            : (preg_match('/closed|completed|accomplished|approved/i', $stage) ? 'Low' : 'Moderate');
                        $updatedAt = strtotime($record->getRawOriginal('updated_at') ?? '');
                    @endphp
                    <tr>
                        <td><a class="safety-analysis-record" href="{{ route($safetyModule . '.detail', $record->id) }}">{{ $record->register_reference }}</a></td>
                        <td>{{ $department ?: '—' }}</td>
                        <td><span class="badge" data-safety-tone="{{ $tone }}">{{ $stage }}</span></td>
                        <td>@if($updatedAt !== false)<time datetime="{{ date('c', $updatedAt) }}">{{ date('d M Y', $updatedAt) }}</time>@else — @endif</td>
                    </tr>
                @empty
                    <tr><td colspan="4">No recent actions.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
