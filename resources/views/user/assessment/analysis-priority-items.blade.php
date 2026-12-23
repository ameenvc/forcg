@php
    $ratingLabels = $environmental ? ['HS' => 'High significance', 'MS' => 'Medium significance', 'NS' => 'No significance']
        : ['High' => 'High residual risk', 'Medium' => 'Medium residual risk', 'Low' => 'Low residual risk'];
    $ratingStyles = $environmental ? ['HS' => 'status-red', 'MS' => 'status-warning', 'NS' => 'status-green']
        : ['High' => 'status-red', 'Medium' => 'status-warning', 'Low' => 'status-green'];
    $recordRoute = $environmental ? 'enviaspects.assessment' : 'ohsrisk.assessment';
@endphp
<section class="assessment-insights-panel assessment-insights-section assessment-priority-items" aria-labelledby="assessment-priority-items-title" @include('user.assessment.illustration-sheets')>
    <h2 id="assessment-priority-items-title">{{ $environmental ? 'Priority aspects' : 'Priority risks' }}</h2>
    @if($priority['priorityItems']->isNotEmpty())
        <ul class="assessment-priority-grid">
            @foreach($priority['priorityItems'] as $item)
                @php($fallbackIcon = $environmental && preg_match('/\b(?:cables?|copper|PVC)\b/i', $item->subject ?? '')
                    ? 'fa-plug' : ($environmental ? 'fa-leaf' : 'fa-shield-alt'))
                <li>
                    <a class="assessment-priority-tile" href="{{ route($recordRoute, ['assessmentId' => $item->assessment_id]) }}"
                        data-assessment-preview data-preview-item="{{ $item->item_id }}">
                        <span class="assessment-priority-visual" aria-hidden="true">
                            @if($item->photo_url)
                                <img src="{{ $item->photo_url }}" alt="" loading="lazy" decoding="async">
                            @elseif($item->illustration)
                                <span class="assessment-hazard-art assessment-hazard-art-{{ $item->illustration['image'] }}"></span>
                            @else
                                <i class="fas {{ $fallbackIcon }}"></i>
                            @endif
                        </span>
                        <span class="assessment-priority-content">
                            <strong>{{ $item->subject ?: $item->activity }}</strong>
                            <span>{{ $priority['departments'][$item->department] ?? 'Unassigned' }}</span>
                            @if($item->illustration)<small class="assessment-priority-illustration-label">Illustrative example</small>@endif
                            <span class="status {{ $ratingStyles[$item->rating] }}">{{ $ratingLabels[$item->rating] }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    @else
        <p class="assessment-insights-empty">{{ $environmental ? 'No rated aspects in this view.' : 'No rated risks in this view.' }}</p>
    @endif
</section>
