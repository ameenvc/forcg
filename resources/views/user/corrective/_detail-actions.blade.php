<section class="corrective-detail-section" id="record-root-cause" aria-labelledby="record-corrective-actions">
    <h2 id="record-corrective-actions">Root cause and corrective actions</h2>
    @php($actionIndexes = collect(array_merge(array_keys($rootcause), array_keys($correctiveaction)))->unique()->sort())
    @if($actionIndexes->isEmpty())
        <p class="text-muted mb-0">No root causes or corrective actions recorded.</p>
    @else
        <div class="table-responsive">
            <table class="table table-vcenter risk-module-table corrective-detail-action-table mb-0">
                <thead><tr>
                    <th scope="col">#</th><th scope="col">Root cause</th><th scope="col">Corrective action</th>
                    <th scope="col">Department</th><th scope="col">Responsible person</th><th scope="col">Target date</th>
                </tr></thead>
                <tbody>
                    @foreach($actionIndexes as $index)
                        <tr>
                            <th scope="row">{{ $index + 1 }}</th>
                            <td>{{ $rootcause[$index] ?? '—' }}</td>
                            <td>{{ $correctiveaction[$index] ?? '—' }}</td>
                            <td>{{ optional($stepPeople['departments']->get($department[$index] ?? ''))->departmentname ?: 'Unassigned' }}</td>
                            <td>{{ optional($stepPeople['people']->get($responsibility[$index] ?? ''))->name ?: 'Unassigned' }}</td>
                            <td>{{ \App\Helpers\SafetyDisplay::date($target_date[$index] ?? null) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
