@if($owner)
    @php($photo = (string) $owner->profile_picture)
    <div class="register-owner">
        @if($photo !== '' && basename($photo) === $photo && is_file(public_path('storage/profile/' . $photo)))
            <img class="register-avatar" src="{{ asset('storage/profile/' . rawurlencode($photo)) }}" alt="" loading="lazy">
        @else
            <span class="register-avatar register-avatar-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($owner->name), 0, 1)) }}</span>
        @endif
        <span class="register-owner-label">
            <span class="register-owner-name-line">
                <span class="register-owner-name-text">{{ $owner->name }}</span>
                @include('shared.people.badges', ['badgeEmployeeId' => $owner->id])
            </span>
            @if($owner->employeeid)<small>{{ $owner->employeeid }}</small>@endif
        </span>
    </div>
@else
    <span class="register-muted">Unassigned</span>
@endif
