@extends('pages.datatables')
@section('content')
@include('user.objectives.shared.assets')
<div class="content objective-workspace risk-module-page">
@include('user.objectives.shared.header',['objectivePageTitle'=>'Strategic objective details','objectivePageKind'=>'table','objectiveGlobalPage'=>true,'objectiveShowAi'=>false,'objectiveNav'=>'strategy'])
<section class="block block-rounded">
    <div class="block-content block-content-full">
        <h2 class="h4 mb-3">{{ $record->title }}</h2>
        <dl class="row mb-3">
            <dt class="col-sm-3">Management owner</dt><dd class="col-sm-9">{{ $record->owner ?: 'Unassigned' }}</dd>
            <dt class="col-sm-3">Planning period</dt><dd class="col-sm-9">{{ \Carbon\Carbon::parse($record->planning_start ?? ($record->planning_year.'-01-01'))->format('M Y') }} – {{ \Carbon\Carbon::parse($record->planning_end ?? ($record->planning_year.'-12-01'))->format('M Y') }}</dd>
            <dt class="col-sm-3">Management assessment</dt><dd class="col-sm-9 text-break">{{ $record->assessment ?: 'Pending assessment' }}</dd>
        </dl>
        <div class="objective-summary-strip" aria-label="Linked objectives and results">
            @foreach(['linked'=>'Linked objectives','measured'=>'Measured','not_measured'=>'Not measured','met'=>'Target met','below'=>'Target not met'] as $key=>$label)
                <div><span>{{ $label }}</span> <strong>{{ $counts[$key] }}</strong></div>
            @endforeach
        </div>
        <div class="objective-strategy-actions mt-3">
            <a class="btn objective-primary" href="{{ route('objectives.portfolio',['strategy'=>$record->id,'period'=>'all']) }}">View linked objectives</a>
            @if(Auth::guard('admin')->check())
                <a class="btn objective-secondary" href="{{ route('objectives.strategy.link',$record->id) }}">Link objectives</a>
                <a class="btn objective-secondary" href="{{ route('objectives.strategy',['edit'=>$record->id]) }}#strategy-form">Edit</a>
            @endif
            <a class="btn objective-secondary" href="{{ route('objectives.strategy') }}">Back to Strategic Objectives</a>
        </div>
    </div>
</section>
</div>
@endsection
