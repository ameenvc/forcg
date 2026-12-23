@unless(request()->routeIs('user.actionsystem.detailopen'))<a class="dropdown-item" href="{{ route('user.actionsystem.detailopen',$finding->id) }}">Open full finding</a>@endunless
@foreach(($findingPolicy??app(\App\Services\AuditFindingActions::class))->menu($finding) as $task=>$item)<a class="dropdown-item" href="{{ $item['url'] }}">{{ $item['label'] }}</a>@endforeach

@if($finding->processstage==='Actions Proposed'&&!($findingPolicy??app(\App\Services\AuditFindingActions::class))->allows($finding,'review'))
<span class="dropdown-item audit-review-unavailable" aria-disabled="true">Review action plan<small>{{ ($findingPolicy??app(\App\Services\AuditFindingActions::class))->reviewUnavailableReason($finding) }}</small></span>
@endif
