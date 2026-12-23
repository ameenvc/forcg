@extends('pages.datatables')
@section('content')
@include('user.objectives.shared.assets')
<div class="content objective-workspace risk-module-page">
@include('user.objectives.shared.header',['objectivePageTitle'=>'Subdivision objectives','objectivePageKind'=>'table'])
<div class="content objective-module-page"><div class="block block-rounded"><div class="block-content">
 <p><a href="{{ url('/user/objectives/listofobjectives/'.rawurlencode(Session::get('objdept')).'/divisional/'.$division) }}">View {{ $division_name }} objectives <i class="fa fa-arrow-right ml-1" aria-hidden="true"></i></a></p>
 <div class="objective-department-grid">@forelse($subdivisions as $subdivision)<article class="objective-department-card"><span class="objective-header-icon" aria-hidden="true"><i class="fa fa-folder-open"></i></span><div><h3><a href="{{ url('/user/objectives/listofobjectives/'.rawurlencode(Session::get('objdept')).'/subdivisional/'.$division.'/'.$subdivision->id) }}">{{ $subdivision->name }}</a></h3><p>Subdivision objective register</p></div></article>@empty<p>No subdivisions recorded. Use the division register above.</p>@endforelse</div>
</div></div></div>
</div>
@endsection
