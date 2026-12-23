<section class="profile-card profile-permissions" aria-labelledby="profile-permissions-title">
    <div class="profile-section-heading">
        @include('user.audit.shared.icon', ['auditIcon' => 'shield'])
        <div>
            <h2 id="profile-permissions-title">My permissions</h2>
            <p>Privileges and roles granted to your account.</p>
        </div>
    </div>
    @if($isProfileAdmin)
        <p class="profile-note">This account also has access through the Administrator role.</p>
    @endif
    @php($groups = $profilePrivilegeGroups ?? (!empty($profilePrivileges) ? ['Permissions' => $profilePrivileges] : []))
    @if($groups)
        <details class="profile-permission-group profile-permissions-disclosure">
            <summary><span>View granted permissions</span><span class="profile-status">{{ array_sum(array_map('count', $groups)) }} granted</span></summary>
            <div class="profile-permission-groups">
            @foreach($groups as $module => $privileges)
                <details class="profile-permission-group" @if(count($groups) === 1) open @endif>
                    <summary><span>{{ $module }}</span><span class="profile-status">{{ count($privileges) }} granted</span></summary>
                    <ul class="profile-privilege-list">
                        @foreach($privileges as $privilege)
                            <li>{{ $privilege }}</li>
                        @endforeach
                    </ul>
                </details>
            @endforeach
            </div>
        </details>
    @else
        <p class="profile-note">No individual privileges are recorded for this account.</p>
    @endif
</section>
