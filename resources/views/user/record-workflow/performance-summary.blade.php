<section class="corrective-performance-banner" aria-labelledby="{{ $summaryId }}">
    <h2 id="{{ $summaryId }}">Performance overview</h2>
    <p>{{ $summaryPeriod }}</p>

    <div class="corrective-banner-score">
        <div class="corrective-banner-ring" aria-hidden="true" style="--workload-closure-angle: {{ ($summaryRate ?? 0) * 3.6 }}deg">
            <strong>{{ $summaryRate === null ? '—' : round($summaryRate).'%' }}</strong>
        </div>
        <strong>12-month workload closure</strong>
        @if($summaryRate === null)
            <p>No {{ $summaryRecords }} in this workload.</p>
        @else
            <p>{{ round($summaryRate) }}% · {{ number_format($summaryClosed) }} closed · {{ number_format($summaryOpen) }} still open</p>
        @endif
    </div>

    <nav class="corrective-banner-shortcuts" aria-label="Overview charts">
        @foreach($summaryLinks as $anchor => $label)
            <a href="#{{ $anchor }}">{{ $label }} <span aria-hidden="true">→</span></a>
        @endforeach
    </nav>
</section>
