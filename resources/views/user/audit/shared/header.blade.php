@include('user.audit.shared.assets')
@include('shared.forms.section-navigation-assets')
@php
 $auditForm=$auditForm??false;$auditTab=$auditTab??'schedules';$auditTitle=$auditTitle??'Audit Management';$auditCanSchedule=app(\App\Services\AuditModuleAccess::class)->schedule();
@endphp
<header class="audit-page-header {{ $auditForm?'audit-form-header rf-page-header':'' }}">
@if($auditForm || ($auditDetail ?? false) || ($auditHideNavigation ?? false))
    @php
        $destination = $auditBackLabel ?? 'audit register';
    @endphp
    @include('shared.forms.back-link', [
        'backLinkUrl' => $auditBackUrl ?? route('audit.workspace'),
        'backLinkLabel' => \Illuminate\Support\Str::startsWith($destination, 'Back to ') ? $destination : 'Back to '.lcfirst($destination),
        'backLinkFixed' => $auditFixedBack ?? false,
    ])
@endif
<div class="audit-heading-row"><div class="audit-heading"><span class="audit-header-icon" aria-hidden="true">@include('user.audit.shared.icon',['auditIcon'=>['mine'=>'users','schedules'=>'calendar','closed'=>'calendar','analysis'=>'chart','auditors'=>'users'][$auditTab]??'clipboard'])</span><div>
@include('shared.forms.module-label',['moduleName'=>'Audit management'])
<h1>{{ $auditTitle }}</h1>@if(isset($auditSubtitle))<p>{{ $auditSubtitle }}</p>@endif</div></div><div class="audit-header-actions">
@if(isset($auditNcrFinding))@include('user.audit.shared.ncr-assistance',['dat'=>$auditNcrFinding,'ncrFormId'=>$auditNcrFormId??null,'ncrReadOnly'=>empty($auditNcrFormId),'ncrHeader'=>true])@endif

@if(!$auditForm&&$auditCanSchedule&&($auditShowSchedule??($auditTab==='schedules'&&!($auditDetail??false))))<a class="btn audit-primary" href="{{ route('audit.schedule.create') }}">@include('user.audit.shared.icon',['auditIcon'=>'plus']) Schedule audit</a>@endif
@if($auditCanSchedule&&$auditTab==='schedules'&&!($auditDetail??false)&&(!$auditForm||($auditBulkOnForm??false)))<a class="btn audit-secondary audit-program-link" href="{{ route('audit.program.create') }}">@include('user.audit.shared.icon',['auditIcon'=>'layers']) Schedule all departments</a>@endif
@if($auditPrimaryUrl??null)<a class="btn audit-primary" href="{{ $auditPrimaryUrl }}">@include('user.audit.shared.icon',['auditIcon'=>'plus']) {{ $auditPrimaryLabel??'Add record' }}</a>@endif
@if($auditAnalysisExport??false)
<div class="dropdown"><button class="btn audit-secondary dropdown-toggle" type="button" id="audit-analysis-export" aria-label="Export Audit Overview" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">@include('user.audit.shared.icon',['auditIcon'=>'download']) <span data-audit-export-label>Export</span></button><div class="dropdown-menu dropdown-menu-right" aria-labelledby="audit-analysis-export"><button class="dropdown-item" type="button" data-audit-analysis-export="pptx">@include('user.audit.shared.icon',['auditIcon'=>'file'])PowerPoint with charts (.pptx)</button><button class="dropdown-item" type="button" data-audit-analysis-export="print">@include('user.audit.shared.icon',['auditIcon'=>'file'])Print / save PDF with charts</button><div class="dropdown-divider"></div><button class="dropdown-item" type="button" data-audit-analysis-export="csv">@include('user.audit.shared.icon',['auditIcon'=>'file'])Data spreadsheet (.csv)</button><button class="dropdown-item" type="button" data-audit-analysis-export="word">@include('user.audit.shared.icon',['auditIcon'=>'file'])Word report with graphs (.docx)</button><div class="dropdown-divider"></div>@if($auditIndividualExport ?? false)<button class="dropdown-item" type="button" data-toggle="modal" data-target="#audit-single-chart-export">Export one graph…</button>@endif<button class="dropdown-item" type="button" data-audit-charts-select="all">Select all graphs</button><button class="dropdown-item" type="button" data-audit-charts-select="none">Clear graph selection</button></div></div>
@endif
@if(!($auditHideAssist??in_array($auditTab,['schedules','closed'],true)))<button class="btn audit-secondary" type="button" data-toggle="modal" data-target="#audit-assist-modal">@include('user.audit.shared.icon',['auditIcon'=>\App\Services\ModuleAiProvider::available()?'sparkles':'book']) {{ \App\Services\ModuleAiProvider::available()?($auditForm?'AI Assist':'AI review'):'Audit guidance' }}</button>@endif
<button class="btn audit-secondary audit-help-button" type="button" data-toggle="modal" data-target="#audit-help-modal" aria-label="How Audit Management works" title="How Audit Management works">@include('user.audit.shared.icon',['auditIcon'=>'help'])<span class="audit-tool-label"> Help</span></button>
</div></div>
@unless($auditHideNavigation??false)
<nav class="audit-navigation module-section-navigation" data-module-navigation="audit" aria-label="Audit Management sections">@foreach(['analysis'=>['audit.analysis','Audit Overview'],'schedules'=>['audit.workspace','Audit schedule register'],'mine'=>['audit.mine','My audits'],'findings'=>['action.viewlist','Audit findings & actions']] as $key=>$tab)<a href="{{ route($tab[0]) }}" @if($auditTab===$key||($auditTab==='closed'&&$key==='schedules'))aria-current="page"@endif>@include('user.audit.shared.icon',['auditIcon'=>['analysis'=>'chart','schedules'=>'calendar','mine'=>'users','findings'=>'clipboard'][$key]]) {{ $tab[1] }}</a>@endforeach<a href="{{ url('/user/checklistlibrary') }}" @if($auditTab==='checklists')aria-current="page"@endif>@include('user.audit.shared.icon',['auditIcon'=>'book']) Audit checklist library</a><a href="{{ route('internalaudit.auditorslist') }}" @if($auditTab==='auditors')aria-current="page"@endif>@include('user.audit.shared.icon',['auditIcon'=>'users']) Auditor register</a></nav>
@endunless
</header>
@include('user.audit.shared.help')
@if(($auditCatalogNotice??false)&&session('msg'))<div class="alert alert-success" role="status">{{ strip_tags(session('msg')) }}</div>@endif
@if(session('audit_notification_warning'))<div class="alert alert-warning" role="alert"><button class="close" type="button" data-dismiss="alert" aria-label="Dismiss">×</button><strong>Email notification unavailable.</strong> {{ session('audit_notification_warning') }}</div>@endif
@if(!($auditHideAssist??in_array($auditTab,['schedules','closed'],true)))@include('user.audit.shared.assist')@endif
