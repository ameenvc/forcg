<div data-decision-list>
<p class="management-review-empty mb-2">{{ count($decisionsNeeded) }} awaiting management · Live as of {{ now('Asia/Riyadh')->format('d M Y H:i') }} Riyadh</p>
<ul class="management-review-inputs">
    @forelse(array_slice($decisionsNeeded, 0, 4) as $item)
        @include('user.managementreview.decision-row')
    @empty
        <li class="management-review-empty">No new priority exceptions or escalations are recorded.</li>
    @endforelse
</ul>
@if(count($decisionsNeeded) > 4)
    <details class="mt-2">
        <summary>Show {{ count($decisionsNeeded) - 4 }} more</summary>
        <ul class="management-review-inputs">
            @foreach(array_slice($decisionsNeeded, 4) as $item)
                @include('user.managementreview.decision-row')
            @endforeach
        </ul>
    </details>
@endif
</div>
