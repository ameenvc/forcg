<div class="modal fade risk-quick-view objective-performance-modal" tabindex="-1" role="dialog" aria-labelledby="objective-performance-title">
 <div class="modal-dialog modal-xl" role="document"><div class="modal-content">
  <div class="modal-header"><div><span class="risk-detail-eyebrow">PERFORMANCE · {{ $objective->objective_id }}</span><h2 class="modal-title" id="objective-performance-title">{{ $objective->objectives }}</h2></div><button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button></div>
  <div class="modal-body rq-body">@include('user.objectives.shared.performance-content')</div>
  <div class="modal-footer rq-footer"><button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>@if(in_array($objective->status,['Approved','Review Pending','Reviewed']))<a class="btn rq-button" href="{{ url('/user/objectives/add?val='.$objective->Oid) }}">Record results</a>@endif<a class="btn rq-button rq-primary" href="{{ url('/user/objectives/viewreport/'.$objective->Oid) }}">Open full report <i class="fa fa-arrow-right" aria-hidden="true"></i></a></div>
 </div></div>
</div>
