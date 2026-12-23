@php
    $correctiveWork = app(\App\Services\CorrectiveWorkQueue::class);
@endphp
@if($correctiveWork->canManage($issue, 'attachment'))
    <button type="button" class="dropdown-item" onclick="theAlert({{ $issue->id }})"><i class="si si-paper-clip" aria-hidden="true"></i> Add attachment</button>
@endif
@if($correctiveWork->canManage($issue, 'team'))
    <button type="button" class="js-change-investigation-team dropdown-item" data-url="{{ route('corrective.change.investigation.team', $issue->id) }}"><i class="fa fa-users" aria-hidden="true"></i> Change investigation team</button>
@endif
@if($correctiveWork->canManage($issue, 'responsibility'))
    <a class="dropdown-item" href="{{ url('/user/corrective/editresp?val='.$issue->id) }}"><i class="fa fa-user-edit" aria-hidden="true"></i> Responsibility change</a>
@endif
