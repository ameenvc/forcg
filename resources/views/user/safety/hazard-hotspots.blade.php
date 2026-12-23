@php($hazards = $overview['exceptions'])
<div class="corrective-analysis-grid corrective-workload-grid">
    <section class="corrective-analysis-panel" aria-labelledby="hazard-hotspots">
        <h3 id="hazard-hotspots">Hazard hotspots</h3>
        <p class="corrective-workload-caption">High-rated open observations in the selected creation years, grouped by area and category. Unassigned means no responsible person is recorded.</p>
        <p><strong>{{ number_format($hazards['totals']['open']) }}</strong> open · <strong>{{ number_format($hazards['totals']['overdue']) }}</strong> overdue · <strong>{{ number_format($hazards['totals']['unassigned']) }}</strong> unassigned</p>
        @if($hazards['hotspots'])
            <div class="table-responsive">
                <table class="table table-sm mb-2">
                    <thead><tr><th scope="col">Area</th><th scope="col">Category</th><th scope="col">Open</th><th scope="col">Overdue</th><th scope="col">Unassigned</th></tr></thead>
                    <tbody>
                        @foreach($hazards['hotspots'] as $hotspot)
                            <tr><th scope="row">{{ $hotspot['area'] }}</th><td>{{ $hotspot['category'] }}</td><td>{{ $hotspot['open'] }}</td><td>{{ $hotspot['overdue'] }}</td><td>{{ $hotspot['unassigned'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="corrective-workload-caption">No high-rated open observations in this view.</p>
        @endif
    </section>
    <section class="corrective-analysis-panel" aria-labelledby="hazard-trend">
        <h3 id="hazard-trend">High-rated observations reported by area and category</h3>
        <p class="corrective-workload-caption">{{ $overview['periods']['activity'] }} · Includes open and closed observations.</p>
        <form method="get" action="{{ url()->current() }}#hazard-trend" class="d-flex flex-wrap align-items-end mb-3" style="gap: 8px">
            @foreach(\Illuminate\Support\Arr::except($filters, ['from', 'to']) as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <div><label for="hazard-from">From</label><input class="form-control" type="date" id="hazard-from" name="from" value="{{ $overview['periodFrom'] ?? $filters['from'] ?? '' }}"></div>
            <div><label for="hazard-to">To</label><input class="form-control" type="date" id="hazard-to" name="to" value="{{ $overview['periodTo'] ?? $filters['to'] ?? '' }}"></div>
            <button class="btn btn-primary" type="submit">Apply</button>
        </form>
        @forelse($hazards['trend'] as $row)
            <details class="corrective-trend-counts">
                <summary>{{ $row['area'] }} · {{ $row['category'] }} <strong>{{ number_format(array_sum($row['counts'])) }}</strong></summary>
                <ul class="corrective-category-bars">
                    @foreach($row['counts'] as $month => $count)
                        <li>
                            <span>{{ \Carbon\Carbon::parse($month.'-01')->format('M Y') }}</span>
                            <div class="corrective-department-track" aria-hidden="true">
                                <span style="--bar-width: {{ 100 * $count / max($row['counts']) }}%"></span>
                            </div>
                            <strong>{{ number_format($count) }}</strong>
                        </li>
                    @endforeach
                </ul>
            </details>
        @empty
            <p class="corrective-workload-caption">No high-rated observations reported in this period.</p>
        @endforelse
    </section>
</div>
