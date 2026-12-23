@if(!request()->boolean('_dialog'))
@include('shared.forms.section-navigation-assets')
<nav class="objective-module-navigation module-section-navigation" data-module-navigation="objectives" aria-label="Objective module">
 @foreach(['portfolio'=>['Objective Register',route('objectives.portfolio')],'departments'=>['Objectives by department',route('objectives.departments')],'analysis'=>['Analysis',route('objectives.analysis')],'strategy'=>['Strategic objectives',route('objectives.strategy')]] as $key=>$item)<a href="{{ $item[1] }}" @if(($objectiveNav ?? '')===$key)aria-current="page"@endif>@include('user.audit.shared.icon',['auditIcon'=>$key==='analysis'?'chart':'list']) {{ $item[0] }}</a>@endforeach
</nav>

@endif
