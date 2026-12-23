@extends('pages.datatables')
@section('content')
@include('user.objectives.shared.assets')
<div class="content objective-workspace risk-module-page">
@include('user.objectives.shared.header',['objectivePageTitle'=>'Objective periods','objectivePageKind'=>'table'])
<div class="content objective-module-page"><div class="block block-rounded"><div class="block-content"><div class="objective-department-grid">
@forelse($years as $year)<article class="objective-department-card"><span class="objective-header-icon" aria-hidden="true"><i class="fa fa-calendar"></i></span><div><h3><a href="{{ url('/user/objectives/listofobjectives/'.rawurlencode(Session::get('objdept')).($type ? '/'.$type : '')).'?year='.$year }}">{{ $year }} objectives</a></h3><p>View objectives by target year</p></div></article>@empty<p>No objective periods recorded.</p>@endforelse
</div></div></div></div>
</div>
@endsection
