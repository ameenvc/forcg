@extends('pages.datatables')
@section('content')
@include('user.objectives.shared.assets')
<div class="content objective-workspace risk-module-page">
@include('user.objectives.shared.header',['objectivePageTitle'=>'Divisional objectives','objectivePageKind'=>'table'])
<div class="content objective-module-page"><div class="block block-rounded"><div class="block-content">
 <p><a href="{{ url('/user/objectives/listofobjectives/'.rawurlencode($dep->departmentname)) }}">View all {{ $dep->departmentname }} objectives ({{ $dep->numberOfObjectives }}) <i class="fa fa-arrow-right ml-1" aria-hidden="true"></i></a></p>
 <div class="objective-department-grid">@forelse($divisions as $division)<article class="objective-department-card"><span class="objective-header-icon" aria-hidden="true"><i class="fa fa-sitemap"></i></span><div><h3><a href="{{ url('/user/objectives/listofobjectives/'.rawurlencode($dep->departmentname).'/divisional/'.$division->id) }}">{{ $division->name }}</a></h3><a href="{{ url('/user/objects/getsub-subdivsionfolder/'.$division->id.'/'.rawurlencode($dep->departmentname).'/'.$division->id) }}">Browse subdivisions <i class="fa fa-arrow-right ml-1" aria-hidden="true"></i></a></div></article>@empty<p>No divisions recorded. Use the department register above.</p>@endforelse</div>
</div></div></div>
</div>
@endsection
