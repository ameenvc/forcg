@extends('pages.datatables')
@section('content')
@include('user.objectives.shared.assets')
<link rel="stylesheet" href="{{ asset('css/risk-tables.css') }}?v={{ filemtime(public_path('css/risk-tables.css')) }}">
<div class="content objective-workspace risk-module-page objective-register-shell">
@include('user.objectives.shared.header',['objectivePageTitle'=>'Objective register','objectivePageKind'=>'table','objectiveGlobalPage'=>true,'objectiveShowAi'=>false,'objectiveNav'=>'portfolio'])
<div class="content objective-module-page">
 <section class="block block-rounded"><div class="block-content">
  @if(!empty($filters['cycle_start_year']))
      <div class="objective-series-context"><strong>Reporting cycle start {{ $filters['cycle_start_year'] }}</strong>
          <a href="{{ route('objectives.portfolio', \Illuminate\Support\Arr::except($filters, ['cycle_start_year'])) }}">Clear cycle start filter</a>
      </div>
  @endif
  @if(session('msg'))<p class="alert alert-info" role="status">{{ session('msg') }}</p>@endif
  @include('user.objectives.shared.register-tools')
  @if(!empty($filters['strategy']) && $strategicObjectives->has($filters['strategy']))
      <p><strong>{{ $strategicObjectives->get($filters['strategy'])->title }}</strong> · Supporting objectives</p>
  @endif
  @if(!empty($filters['series']))<div class="objective-series-context"><div><strong>Linked cycles · {{ $snapshot['rows']->first()['name']??'Selected objective series' }}</strong><small>{{ $snapshot['cycle_summary']['all'] }} cycle records in this series. Each cycle retains its own targets and results.</small></div><a href="{{ route('objectives.analysis',array_merge(array_intersect_key($filters,array_flip(['department','division','area','owner','series'])),['period'=>'all'])) }}">Compare cycles</a><a href="{{ route('objectives.portfolio',array_diff_key($filters,['series'=>true])) }}">Clear series filter</a></div>@endif
  @include('user.objectives.shared.column-filter-form')
<div class="objective-register-cycle-row">
 @include('user.objectives.insights.cycle-navigation', [
     'cycleBaseUrl' => route('objectives.portfolio'),
     'cycleLabels' => ['current' => 'Current objectives', 'historical' => 'Past objectives'],
 ])
<div class="objective-register-table-options"><span hidden data-objective-table-info role="status" aria-live="polite"></span><label for="objective-register-rows">Rows <select class="form-control" id="objective-register-rows"><option value="10">10</option><option value="25" selected>25</option><option value="50">50</option><option value="100">100</option></select></label></div>
</div>

  @if($errors->any())<div class="alert alert-warning" role="alert">Check the selected filters.</div>@endif
  <div class="table-responsive objective-register-table-wrap"><table class="table js-dataTable-full objective-portfolio-table risk-module-table" id="objective-portfolio" data-order='[[0,"desc"]]'>@include('user.objectives.shared.portfolio-head')<tbody>
   @include('user.objectives.shared.portfolio-rows')
  </tbody></table></div>
  <p class="objective-method-note">Targets and actuals refer to the same reported period. Where no period exists, the overall target is shown separately. Use the performance icon for history and the action menu for linked cycles.</p>
 </div></section>
</div>
</div>
<div id="objective-register-view"></div>
@include('user.objectives.shared.assignment-modal')
@include('user.objectives.shared.ai-modal')
@endsection
