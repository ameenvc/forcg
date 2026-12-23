@php($avatarBadges = app('employee.avatar.badges')->forEmployee((int) $badgeEmployeeId))
@if($avatarBadges)
    @once
        <link rel="stylesheet" href="{{ asset('css/user/employee-avatar-badges.css') }}?v={{ filemtime(public_path('css/user/employee-avatar-badges.css')) }}">
    @endonce
    <span class="employee-avatar-badges">
        @foreach($avatarBadges as $badge => [$label, $icon])
            <span class="employee-avatar-badge employee-avatar-badge-{{ $badge }}" tabindex="0" role="img" title="{{ $label }}" aria-label="{{ $label }}">
                <i class="fas {{ $icon }}" aria-hidden="true"></i>
                <span class="employee-avatar-badge-label" aria-hidden="true">{{ $label }}</span>
            </span>
        @endforeach
    </span>
@endif
