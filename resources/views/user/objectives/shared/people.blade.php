<div class="objective-detail-people">
@forelse($people as $person)
 @include('shared.people.person',['person'=>$person])
@empty
 <span>{{ $fallback }}</span>
@endforelse
</div>
