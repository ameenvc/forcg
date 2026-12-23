@php($percentage = $profileTotal ? (int) round(100 * $profileCount / $profileTotal) : null)
<section class="corrective-performance-banner" aria-labelledby="{{ $profileId }}">
    <h2 id="{{ $profileId }}">{{ $profileTitle }}</h2>
    <div class="corrective-banner-score">
        <div class="corrective-banner-ring" style="--workload-closure-angle: {{ ($percentage ?? 0) * 3.6 }}deg">
            <strong>{{ $percentage === null ? '—' : $percentage.'%' }}</strong>
        </div>
        <strong>{{ $profileMetric }}</strong>
        <p>{{ number_format($profileCount) }} of {{ number_format($profileTotal) }} {{ $profileUnit }}</p>
        @isset($profileNote)<p>{{ $profileNote }}</p>@endisset
    </div>
    <div class="corrective-banner-shortcuts">
        @foreach($profileLinks as $link => $label)
            <a href="{{ $link }}">{{ $label }} <span aria-hidden="true">→</span></a>
        @endforeach
    </div>
</section>
