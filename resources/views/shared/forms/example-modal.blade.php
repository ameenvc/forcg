@include('shared.forms.quick-view-assets')
<div class="modal fade risk-quick-view form-library-modal" id="{{ $exampleModule }}-example-modal" tabindex="-1" role="dialog" aria-labelledby="{{ $exampleModule }}-example-modal-title">
 <div class="modal-dialog modal-lg" role="document"><div class="modal-content">
  <div class="modal-header"><div><span class="risk-detail-eyebrow">READY-TO-ADAPT STARTING POINTS</span><h2 class="modal-title" id="{{ $exampleModule }}-example-modal-title">Example library</h2></div><button type="button" class="close" data-dismiss="modal" aria-label="Close example library">&times;</button></div>
  <div class="modal-body rq-body">@include('shared.forms.example-library')</div>
  <div class="modal-footer rq-footer"><button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button></div>
 </div></div>
</div>
