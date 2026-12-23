<li class="py-2">
    <strong>{{ $item['label'] }} · {{ number_format($item['count']) }}</strong>
    <small>{{ $item['decision_status'] }}@if($item['escalated']) · Escalated by management @endif</small>
    <p class="mb-2">{{ $item['prompt'] }}</p>
    <div class="d-flex flex-wrap">
        @if($canReviewDirectly)
            <a class="btn btn-sm btn-primary d-inline-block text-white px-2 py-1 mr-2" href="{{ route('management.brief', ['year' => $year, 'decision' => $item['source']]) }}#record-decision">Record decision</a>
        @endif
        <a class="btn btn-sm btn-outline-primary d-inline-block px-2 py-1" href="{{ $item['url'] }}">View records</a>
    </div>
</li>
