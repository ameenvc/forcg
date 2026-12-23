@if($person)
@php($personPhoto=(string)($person->profile_picture??''))
<div class="compliance-person" title="{{ $person->name }}">
@if($personPhoto&&basename($personPhoto)===$personPhoto&&is_file(public_path('storage/profile/'.$personPhoto)))<img class="compliance-person-avatar" src="{{ asset('storage/profile/'.$personPhoto) }}" alt="">@else<span class="compliance-person-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($person->name,0,1)) }}</span>@endif
@if($person instanceof \App\User)@include('shared.people.badges', ['badgeEmployeeId' => $person->id])@endif
<span class="compliance-person-name">{{ $person->name }}</span>
</div>
@else<span class="compliance-unassigned">Not assigned</span>@endif
