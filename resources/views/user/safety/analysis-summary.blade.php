@php
    $workflow = [
        ['Open records', $opencount, null, 'inbox', 'primary'],
        ['Due records', $nmdue, 'due', 'clock', 'attention'],
        ['Awaiting action', $actions, 'awaiting', 'clipboard-list', 'primary'],
        ['Awaiting review', $proposed, 'proposed', 'clipboard-check', 'primary'],
        ['Awaiting closure', $awaitingclosure, 'closure', 'check-circle', 'primary'],
    ];
@endphp
<nav class="safety-analysis-jump" aria-label="Analysis sections">
    <a href="#safety-departments">Departments</a>
    <a href="#safety-action-progress">Action progress</a>
    <a href="#safety-trends">Trends</a>
    <a href="#safety-department-summary">Scoreboard</a>
    @if($safetyModule === 'nearmiss')<a href="#safety-contributors">Contributors</a>@endif
    <a href="#safety-latest">Latest actions</a>
</nav>
<section class="safety-analysis-overview" aria-labelledby="safety-overview-title">
    <h2 id="safety-overview-title">Workflow overview</h2>
    <div class="safety-analysis-metrics">
        @foreach($workflow as [$label, $count, $type, $icon, $tone])
            @php($url = route($safetyModule . '.index', $type ? ['type' => $type] : []))
            <a href="{{ $url }}" class="safety-analysis-metric" data-tone="{{ $tone }}">
                <i class="fa fa-{{ $icon }}" aria-hidden="true"></i>
                <span>{{ $label }}</span>
                <strong>{{ number_format((int) $count) }}</strong>
            </a>
        @endforeach
    </div>
    @if(count($ratings))
        <div class="safety-analysis-ratings" aria-label="Open records by rating">
            @foreach($ratings as [$label, $count])
                <a href="{{ route($safetyModule . '.index', ['type' => $label]) }}">
                    @include('user.safety.rating-badge', ['rating' => $label])
                    <strong>{{ number_format((int) $count) }}</strong>
                </a>
            @endforeach
        </div>
    @endif
</section>
