@include('user.objectives.shared.assets')
<div id="viewModal{{ $value->Oid }}" class="modal fade risk-quick-view objective-quick-view" tabindex="-1" role="dialog" aria-labelledby="objective-view-title-{{ $value->Oid }}" aria-hidden="true">
 <div class="modal-dialog modal-lg" role="document"><div class="modal-content">
  <div class="modal-header"><div><span class="risk-detail-eyebrow">OBJECTIVE DETAILS · {{ $value->objective_id }}</span><h2 class="modal-title" id="objective-view-title-{{ $value->Oid }}">{{ $value->objectives }}</h2></div><button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button></div>
  <div class="modal-body rq-body">@include('user.objectives.shared.record-sections')</div>
  <div class="modal-footer rq-footer"><button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>@include('user.objectives.shared.direct-decisions', ['objective' => $value])<a class="btn rq-button rq-primary"  href="{{ route('user.objective.detail',$value->Oid) }}">Open full record <i class="fa fa-arrow-right ml-1" aria-hidden="true"></i></a></div>
 </div></div>
</div>
