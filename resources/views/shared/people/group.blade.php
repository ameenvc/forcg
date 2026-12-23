@php
 $avatarNames=array_values(array_unique(array_filter(array_map('trim',explode(',',(string)$personNames)))));
 app(\App\Services\PersonAvatar::class)->prime($avatarNames);
@endphp
<div class="module-person-group">@forelse($avatarNames as $avatarName)@include('shared.people.person',['person'=>$avatarName])@empty<span>Not assigned</span>@endforelse</div>
