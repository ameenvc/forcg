        @if($proposal)
            <p><strong>Changes requested</strong> {{ $proposal }}</p>
        @endif
        @php($nextAction = collect(['Resubmit', 'Initial review', 'Approve assessment', 'Periodic review'])->first(function ($label) use ($actions) { return isset($actions[$label]); }))
        <div class="assessment-detail-action-bar">
            <div class="assessment-detail-actions">
                @foreach($detailActions as $label => $url)
                    <a class="btn rd-button {{ $label === $nextAction ? 'btn-primary' : '' }}" href="{{ $url }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>
