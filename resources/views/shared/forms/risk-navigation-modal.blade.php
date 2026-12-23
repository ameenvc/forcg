@include('shared.forms.risk-assets')
<div class="risk-module-form modal fade" id="one-modal-apps" tabindex="-1" role="dialog" aria-labelledby="risk-navigation-title" aria-hidden="true">
<div class="modal-dialog modal-lg" role="document"><div class="modal-content">
<div class="modal-header"><h2 class="modal-title" id="risk-navigation-title"><span class="rf-modal-icon" aria-hidden="true"><i class="fa fa-shield-alt"></i></span>Enterprise risk management</h2><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
<nav class="modal-body rf-module-navigation" aria-label="Risk module">
@foreach([
    ['risk.analysis','fa-chart-bar','Risk Overview'],
    ['risk.index','fa-list-alt','Risk register'],
    ['mitigations.index','fa-tasks','Mitigation actions'],
    ['risk.closedrisks','fa-check-circle','Closed risks'],
    ['racm.index','fa-sliders-h','Assessment criteria']
] as $item)
<a href="{{ route($item[0]) }}"><i class="fa {{ $item[1] }}" aria-hidden="true"></i><span>{{ $item[2] }}</span><i class="fa fa-angle-right" aria-hidden="true"></i></a>
@endforeach
</nav>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button><a class="btn btn-primary" href="{{ url('/user/risks/addrisk') }}"><i class="fa fa-plus" aria-hidden="true"></i> Add risk</a></div>
</div></div></div>
