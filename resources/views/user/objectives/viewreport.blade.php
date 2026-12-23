@extends('layouts.backend')
@section('content')
@include('user.objectives.shared.assets')
<div class="content objective-workspace risk-module-page">
@include('user.objectives.shared.header',['objectivePageTitle'=>'Objective performance','objectivePageKind'=>'performance','objectiveShowAi'=>false])
<div class="content objective-module-page objective-performance-page">
 @if(Session::has('msg'))<div class="alert alert-success" role="status">{{ Session::get('msg') }}</div>@endif
 <div class="objective-report-toolbar"><form method="get" class="objective-insight-filters"><div><label for="performance-year">Reporting year</label><select id="performance-year" name="year" class="form-control"><option value="">All recorded years</option>@foreach($performance['years'] as $year)<option value="{{ $year }}" {{ (string)$year===(string)$performance['year']?'selected':'' }}>{{ $year }}</option>@endforeach</select></div><button class="btn objective-primary" type="submit">Apply</button></form><div class="objective-report-tools"><button class="btn objective-secondary" type="button" data-performance-export><i class="fa fa-download" aria-hidden="true"></i>Export CSV</button><button class="btn objective-secondary" type="button" onclick="window.print()"><i class="fa fa-print" aria-hidden="true"></i>Print / PDF</button></div></div>
 @if($objective->description)<p class="objective-performance-description">{{ $objective->description }}</p>@endif
 @include('user.objectives.shared.performance-content')
</div></div>
@endsection
