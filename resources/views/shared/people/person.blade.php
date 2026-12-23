@php($avatarPerson=app('person.avatar')->present($person))
@php($resolvedEmployeeId = $avatarPerson['employee_id'] ?? $employeeIdentity ?? null)
@if($avatarPerson['known'])
    @php($personBadges = $resolvedEmployeeId ? app('employee.avatar.badges')->forEmployee((int) $resolvedEmployeeId) : [])
    <span class="module-person" @if($personBadges) title="{{ implode(' · ', array_merge([$avatarPerson['name']], array_column($personBadges, 0))) }}" @endif>
        <span class="module-person-avatar" aria-hidden="true">
            <span>{{ $avatarPerson['initials'] }}</span>
            @if($avatarPerson['photo'])<img src="{{ $avatarPerson['photo'] }}" alt="" loading="lazy" decoding="async" onerror="this.hidden=true">@endif
        </span>
        @if($personShowName ?? true)<span class="module-person-name">{{ $avatarPerson['name'] }}</span>@endif
        @if($personBadges)@include('shared.people.badges', ['badgeEmployeeId' => $resolvedEmployeeId])@endif
    </span>
@else
    <span>{{ $avatarPerson['name'] }}</span>
@endif
