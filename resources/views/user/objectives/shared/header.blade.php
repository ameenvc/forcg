@php
    $headerRecord = $objective ?? (isset($data) && $data instanceof \App\Objective ? $data : (isset($data) && $data instanceof \Illuminate\Support\Collection ? $data->first() : null));
@endphp
@if(($objectivePageKind ?? '')==='form')
<header class="objective-page-header rf-page-header objective-form-banner" @if($headerRecord && isset($headerRecord->Oid)) data-record-kind="objectives" data-record-id="{{ $headerRecord->Oid }}" data-module-version="{{ app(\App\Services\ModuleRecordVersion::class)->token($headerRecord) }}" @endif>
 @include('shared.forms.back-link', ['backLinkUrl' => route('objectives.portfolio'), 'backLinkLabel' => 'Back to objective register'])
 <div class="rf-page-heading"><div class="objective-heading rf-title-group"><span class="objective-header-icon rf-header-icon" aria-hidden="true"><i class="fa fa-bullseye"></i></span><div>
@include('shared.forms.module-label',['moduleName'=>'Objectives management'])
<h1>{{ $objectivePageTitle }}</h1>@if($headerRecord && isset($headerRecord->objective_id))<p>{{ $headerRecord->objective_id }} · {{ $headerRecord->objectives }}</p>@endif</div></div>
 @if($objectiveShowAi ?? true)<div class="rf-header-actions"><button type="button" class="btn objective-secondary" data-toggle="modal" data-target="#objectives-example-modal"><i class="far fa-lightbulb" aria-hidden="true"></i>Example library</button><button type="button" class="btn objective-ai-trigger" data-toggle="modal" data-target="#objective-ai-modal"><i class="fa fa-magic" aria-hidden="true"></i>AI Assist</button></div>@endif</div>
</header>
@else
<header class="objective-page-header {{ !in_array(($objectivePageKind ?? ''),['form','detail','performance']) ? 'objective-page-header-with-tabs' : '' }}">
    @if(in_array($objectivePageKind ?? '', ['detail', 'performance'], true))
        @include('shared.forms.back-link', ['backLinkUrl' => route('objectives.portfolio'), 'backLinkLabel' => 'Back to objective register', 'backLinkClass' => 'objective-back'])
    @endif
    @if(($objectivePageKind ?? '')==='detail' && isset($objective))
    @include('user.objectives.shared.detail-heading')
    @else
    <div class="objective-heading"><span class="objective-header-icon" aria-hidden="true"><i class="fa fa-bullseye"></i></span><div>
@include('shared.forms.module-label',['moduleName'=>'Objectives management'])
<h1>{{ $objectivePageTitle }}</h1>@if(in_array(($objectivePageKind ?? ''), ['form','performance']) && $headerRecord && isset($headerRecord->objective_id))<p>{{ $headerRecord->objective_id }} · {{ $headerRecord->objectives }}</p>@endif @if(!($objectiveGlobalPage ?? false) && Session::get('objdept') && ($objectivePageKind ?? '') !== 'form')<p>{{ Session::get('objdept') }}</p>@endif</div></div>
    @endif
    <div class="objective-header-actions">
        @if(($objectiveNav ?? '') === 'analysis')
            @component('shared.forms.dashboard-export', ['exportId' => 'objective-overview-export', 'exportButtonClass' => 'objective-secondary'])
                <button type="button" class="dropdown-item" onclick="window.print()">Print / save PDF</button>
                <button type="button" class="dropdown-item" data-objective-analysis-export="excel">Excel</button>
                <button type="button" class="dropdown-item" data-objective-analysis-export="powerpoint">PowerPoint</button>
            @endcomponent
        @endif
        @if(($objectivePageKind ?? '')==='detail' && isset($objective))
        @include('user.objectives.shared.detail-actions')
        @else
        @if(in_array(($objectivePageKind ?? ''), ['performance','detail']) && isset($objective) && app(\App\Services\ModuleWorkflowAccess::class)->objective($objective,'report'))<a class="btn objective-primary" href="{{ url('/user/objectives/add/?val='.$objective->Oid) }}"><i class="fa fa-plus" aria-hidden="true"></i>Record results</a>
        @elseif(($objectiveNav ?? '') === 'strategy')
            @if(($objectiveStrategicAdd ?? false) && Auth::guard('admin')->check())
                <a class="btn objective-primary" href="{{ route('objectives.strategy',['add'=>1]) }}#strategy-form"><i class="fa fa-plus" aria-hidden="true"></i> Add strategic objective</a>
            @endif
        @elseif(($objectivePageKind ?? '') !== 'form')<a class="btn objective-primary" href="{{ url('/user/objectives/addobjectives').(request('department')?'?'.http_build_query(['department'=>request('department')]):'') }}"><i class="fa fa-plus" aria-hidden="true"></i>Add objective</a>@endif
        @endif
        @if($objectiveShowAi ?? true)<button type="button" class="btn objective-ai-trigger" data-toggle="modal" data-target="#objective-ai-modal"><i class="fa fa-magic" aria-hidden="true"></i>{{ ($objectivePageKind ?? '') === 'form' ? 'AI Assist' : 'AI review' }}</button>@endif

    </div>
</header>
@endif
@if($objectiveShowAi ?? true)@include('user.objectives.shared.ai-modal')@endif
@if(($objectivePageKind ?? '') !== 'form')
@include('user.objectives.insights.navigation',['objectiveNav'=>$objectiveNav ?? 'portfolio'])
@endif

@if(Session::has('objective_mail_warning'))
<div class="alert alert-warning" role="alert">{{ Session::get('objective_mail_warning') }}</div>
@endif
