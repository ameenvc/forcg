@php
    $ratings = $checks->flatten(1)->countBy('status');
    $total = $ratings->sum();
    $colors = ['pending' => '#64748b', 'ready' => '#16803c', 'partial' => '#c27a05', 'gap' => '#c43553', 'na' => '#6d55ae'];
    $stops = [];
    $offset = 0;
    foreach ($statuses as $key => $label) {
        $count = $ratings->get($key, 0);
        if ($count > 0) {
            $start = round(100 * $offset / $total, 4);
            $offset += $count;
            $end = round(100 * $offset / $total, 4);
            $stops[] = $colors[$key].' '.$start.'% '.$end.'%';
        }
    }
    $ring = $stops ? 'conic-gradient('.implode(', ', $stops).')' : $colors['pending'];
@endphp
<section class="audit-panel readiness-summary p-4 mb-3" aria-labelledby="readiness-summary-title">
    <h2 id="readiness-summary-title" class="h5 mb-1">Assessment status</h2>
    <p class="text-muted mb-3">Saved assessor ratings across all selected standards.</p>
    <div class="readiness-summary-content">
        <div class="readiness-status-ring" style="background: {{ $ring }}" aria-hidden="true">
            <div class="readiness-status-ring-center">
                <strong>{{ $total }}</strong>
                <span>Checks</span>
            </div>
        </div>
        <dl class="readiness-status-legend mb-0">
            @foreach($statuses as $key => $label)
                <div>
                    <dt><span class="readiness-status-swatch" style="background-color: {{ $colors[$key] }}" aria-hidden="true"></span>{{ $label }}</dt>
                    <dd>{{ $ratings->get($key, 0) }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
</section>
