@if($owner)
    @include('user.safety.owner', ['owner' => $owner])
@else
    <span class="safety-person-fallback">{{ $fallback }}</span>
@endif
