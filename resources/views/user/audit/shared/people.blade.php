@php
 $auditNames=array_values(array_filter(array_unique(array_map('trim',(is_array($auditPeople) ? $auditPeople : explode(',', (string) $auditPeople))))));
 $visibleAuditNames=($compactAuditPeople??false)?array_slice($auditNames,0,1):$auditNames;
@endphp
<div class="audit-people-group">
@forelse($visibleAuditNames as $auditName)
@php $auditWords=preg_split('/\s+/u',$auditName);$auditInitials=mb_strtoupper(mb_substr($auditWords[0],0,1).(count($auditWords)>1?mb_substr(end($auditWords),0,1):'')); @endphp
@php
    $employeeId = $auditBadgeIds[$auditName] ?? null;
    $earnedBadges = $employeeId ? app('employee.avatar.badges')->forEmployee((int) $employeeId) : [];
    $personTitle = implode(' · ', array_merge([$auditName], array_column($earnedBadges, 0)));
@endphp
<span class="audit-person" title="{{ $personTitle }}">
    <span class="audit-person-avatar" aria-hidden="true">{{ $auditInitials }}</span>
    <span>{{ $auditName }}</span>
    @if($earnedBadges)
        @include('shared.people.badges', ['badgeEmployeeId' => $employeeId])
    @endif
</span>
@empty<span class="audit-muted">Not assigned</span>@endforelse
@if(($compactAuditPeople??false)&&count($auditNames)>1)
<button type="button" class="audit-extra-people" data-assigned-people="{{ json_encode($auditNames) }}" data-assigned-people-label="{{ $auditPeopleLabel??'Assigned people' }}" aria-haspopup="dialog" aria-label="Show all {{ count($auditNames) }} assigned people">+{{ count($auditNames)-1 }}</button>
@endif
</div>
