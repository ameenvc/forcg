@php
    $assignedEmails = array_filter(array_map('trim', explode(',', (string) $finding->responsibility)));
    $auditBadgeIds = [];
    $assignedNames = array_map(function ($email) use ($people) {
        return $people[$email] ?? $email;
    }, $assignedEmails);
    foreach ($assignedEmails as $index => $email) {
        $name = $assignedNames[$index];
        $id = $badgeIds[$email] ?? null;
        $auditBadgeIds[$name] = array_key_exists($name, $auditBadgeIds) ? null : $id;
    }
@endphp
@if($compactPeople ?? false)
    @include('user.audit.shared.people', [
        'auditPeople' => $assignedNames,
        'compactAuditPeople' => true,
        'auditPeopleLabel' => 'Responsible people',
        'auditBadgeIds' => $auditBadgeIds,
    ])
@else
    @forelse($assignedNames as $assignedName)
        @if($detailAvatars ?? false)
            @include('shared.people.person', ['person' => $assignedName])
            @if($auditBadgeIds[$assignedName] ?? null)
                @include('shared.people.badges', ['badgeEmployeeId' => $auditBadgeIds[$assignedName]])
            @endif
        @else
            @include('user.audit.shared.people', ['auditPeople' => [$assignedName], 'auditBadgeIds' => $auditBadgeIds])
        @endif
    @empty
        <span class="audit-muted">Not assigned</span>
    @endforelse
@endif
