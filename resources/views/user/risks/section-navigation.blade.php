@if(!request()->boolean('_dialog'))
@include('shared.forms.section-navigation-assets')
@php
    $riskSection = $riskSection ?? ($registerPage ?? null);
    if (request()->routeIs('risk.mine')) $riskSection='mine';
    elseif (request()->routeIs('risk.kri.*')) $riskSection='indicators';
    elseif (request()->routeIs('risk.controls.*')) $riskSection='controls';
    elseif ((request()->routeIs('mitigations.*') || request()->routeIs('risk.create.mitigation'))) $riskSection='mitigation';
    elseif (request()->routeIs('racm.*')) $riskSection='criteria';
    elseif (request()->routeIs('risk.analysis')) $riskSection='analysis';
    elseif (request()->routeIs('risk.closedrisks')) $riskSection='closed';
    if (!in_array($riskSection,['register','mine','mitigation','analysis','indicators','controls','closed','criteria'])) $riskSection='register';
    $riskSections=['analysis'=>['Risk Overview','risk.analysis'],'register'=>['Register','risk.index'],'mine'=>['My risks','risk.mine'],'mitigation'=>['Mitigation actions','mitigations.index'],'indicators'=>['Risk indicators','risk.kri.index'],'controls'=>['Controls & testing','risk.controls.index'],'closed'=>['Closed risks','risk.closedrisks'],'criteria'=>['Assessment criteria','racm.index']];
@endphp
<nav class="register-navigation module-section-navigation" aria-label="Risk module pages" data-module-navigation="risk">
@foreach($riskSections as $key=>$section)<a href="{{ route($section[1]) }}" @if($riskSection===$key)aria-current="page"@endif>@include('user.audit.shared.icon',['auditIcon'=>['register'=>'list','mine'=>'clipboard','mitigation'=>'clipboard','analysis'=>'chart','indicators'=>'chart','controls'=>'lock','closed'=>'check','criteria'=>'layers'][$key]]) {{ $section[0] }}</a>@endforeach
@if($showRiskLearn??false)<button type="button" class="video-btn" id="learn_btn" aria-label="Learn module" title="Learn module" data-toggle="modal" data-src="https://youtube.com/embed/M2qMFyvFPTI" data-target="#modal-learn-module"><i class="fa fa-video mr-1" aria-hidden="true"></i><span id="learn">Learn module</span></button>@endif
</nav>
@endif
