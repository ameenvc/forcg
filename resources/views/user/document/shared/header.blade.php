@include('shared.forms.quick-view-assets')
@include('shared.forms.notice-assets')
<script defer src="{{ asset('js/document-procedure-search.js') }}?v={{ sha1_file(public_path('js/document-procedure-search.js')) }}"></script>
@once
<script>if(!window.jQuery)document.write('<script src="{{ asset('js/core/jquery.min.js') }}"><\/script>');</script>
<script src="{{ asset('js/plugins/select2/js/select2.full.js') }}"></script>
<link rel="stylesheet" href="{{ asset('js/plugins/select2/css/select2.min.css') }}">
@endonce
<link rel="stylesheet" href="{{ asset('css/risk-layout.css') }}">
<link rel="stylesheet" href="{{ asset('css/risk-forms.css') }}?v={{ filemtime(public_path('css/risk-forms.css')) }}">
<link rel="stylesheet" href="{{ asset('css/document-workspace.css') }}?v={{ sha1_file(public_path('css/document-workspace.css')) }}">
<link rel="stylesheet" href="{{ asset('css/document-theme.css') }}?v={{ sha1_file(public_path('css/document-theme.css')) }}">
<script defer src="{{ asset('js/document-workspace.js') }}?v={{ sha1_file(public_path('js/document-workspace.js')) }}"></script>
@if(request()->routeIs('doc.procedures','doc.procedures_draft','doc.searchprocedures'))
<link rel="stylesheet" href="{{ asset('css/document-procedure-reader.css') }}?v={{ sha1_file(public_path('css/document-procedure-reader.css')) }}">
<script defer src="{{ asset('js/document-procedure-reader.js') }}?v={{ sha1_file(public_path('js/document-procedure-reader.js')) }}"></script>
@endif
@php
 $documentAccess=app(\App\Services\DocumentWorkspace::class);
 $documentTitle=$documentTitle??'Document management';
 $documentAction=request()->route()->getActionMethod();
 $documentIsForm=request()->routeIs('doc.draftuploadcontent','doc.documentuploadcontent','doc.import.*')||in_array($documentAction,['add','addmaster','changereq','removereq','editreq','editdocument','editDraft','addContent','addContentDraft','documentuploadcontent','draftuploadcontent','creview','rreview','addss','masterreview','removereview','resubmit','reviewDraft','approveDraftdetails','reviewRejectDraft','approveRejectDraft'],true);
 $recordKind=request()->route('kind');$recordId=request()->route('id');
 if(in_array($documentAction,['procedures','searchprocedures','documentuploadcontent','published','addContent'],true)){$recordKind='hub';$recordId=$id??$recordId??request('id');}
 if(in_array($documentAction,['proceduresDraft','editDraft','draftuploadcontent','addContentDraft','reviewDraft','approveDraftdetails','reviewRejectDraft','approveRejectDraft'],true)||request()->routeIs('doc.draftuploadcontent')){$recordKind='draft';$recordId=$id??$recordId;}
 if($documentAction==='open'){$recordKind='request';$recordId=$id??$recordId;}
 $recordExport=in_array($recordKind,['hub','draft','master','request'],true)&&is_numeric($recordId);
 $documentBrand=app(\App\Services\ExportBranding::class)->resolve();
@endphp
<div class="document-print-brand">@if($documentBrand['logo'])<img src="{{ $documentBrand['logo'] }}" alt="Company logo">@endif<strong>{{ $documentBrand['name'] }}</strong></div>
<header class="document-header">
@if($documentIsForm || $recordExport || in_array($documentAction, ['open', 'searchprocedures'], true))
    @include('shared.forms.back-link', [
        'backLinkUrl' => $documentBackUrl ?? route(in_array($recordKind, ['hub','draft'], true) ? 'doc.governancehub' : ($recordKind === 'request' || $documentAction === 'open' ? 'doc.register' : 'doc.home')),
        'backLinkLabel' => $documentBackLabel ?? ($recordKind === 'request' || $documentAction === 'open' ? 'Back to requests' : (in_array($recordKind, ['hub','draft'], true) ? 'Back to Governance Hub' : 'Back to master list')),
        'backLinkClass' => 'document-back',
    ])
@endif
<div class="document-heading"><span class="document-heading-icon" aria-hidden="true">@include('user.audit.shared.icon',['auditIcon'=>'file'])</span><div>
@include('shared.forms.module-label',['moduleName'=>'Document management'])
<h1>{{ $documentTitle }}</h1></div></div><div class="document-header-actions">
@if(request()->routeIs('doc.analysis'))
    @component('shared.forms.dashboard-export', ['exportId' => 'document-analysis-export', 'exportButtonClass' => 'document-secondary'])
        @foreach(['pdf' => 'PDF', 'word' => 'Word', 'excel' => 'Excel', 'print' => 'Print'] as $format => $label)
            <a class="dropdown-item" href="{{ route('doc.analysis', ['export' => $format]) }}">{{ $label }}</a>
        @endforeach
    @endcomponent
@endif
@if(request()->routeIs('doc.document_draft'))<a class="btn document-secondary" href="{{ route('doc.governancehub') }}">Back to Governance Hub</a>@if($documentAccess->canDelete(Auth::user()))<a class="btn document-secondary" href="{{ route('doc.trashdraftlist') }}">Trash</a>@endif
@endif

@if(!$documentIsForm&&!request()->routeIs('doc.standard-library*','doc.sample*')&&$documentAccess->canControl(Auth::user()))
@if(request()->routeIs('doc.document_draft'))<a class="btn document-primary" href="{{ route('doc.standard-library') }}#procedure-ai">Draft a procedure / samples</a>
@elseif(request()->routeIs('doc.governancehub'))<button type="button" class="btn document-primary" data-toggle="modal" data-target="#adddocumentModal">@include('user.audit.shared.icon',['auditIcon'=>'plus']) Add document</button>
@else
<a class="btn document-primary" href="{{ route('doc.addmaster') }}">@include('user.audit.shared.icon',['auditIcon'=>'plus']) Add document</a>
@endif
@endif
@if($documentIsForm){{-- The back link is above the page heading. --}}
@elseif(request()->routeIs('doc.standard-library*','doc.sample*'))<a class="btn document-secondary" href="{{ route('doc.document_draft') }}">Back to Drafts</a>
@elseif(!request()->routeIs('doc.home','doc.governancehub','doc.document_draft')&&$documentAccess->canAccess(Auth::user()))<a class="btn document-secondary" href="{{ route('doc.add') }}">Request a document</a>@endif</div></header>
<nav class="document-navigation" aria-label="Document management">
@foreach([['doc.home','Master list','list'],['doc.governancehub','Governance Hub','book'],['doc.register','Requests','clipboard'],['doc.analysis','Analysis','chart']] as $documentNav)
@if($documentAccess->canAccess(Auth::user(),$documentNav[0]==='doc.analysis'))
<a href="{{ route($documentNav[0]) }}" @if($documentNav[0]==='doc.home'&&request()->routeIs('doc.home')) id="document-records-tab" data-document-tab="records" aria-controls="document-records" @endif @if(request()->routeIs($documentNav[0])||($documentNav[0]==='doc.governancehub'&&(request()->routeIs('doc.standard-library*','doc.sample*')||\Illuminate\Support\Str::contains(request()->route()->getName(),'draft')))) aria-current="page" @endif>@include('user.audit.shared.icon',['auditIcon'=>$documentNav[2]]) {{ $documentNav[1] }}</a>
@endif
@endforeach
@if($documentAccess->canAccess(Auth::user()))
<a href="{{ route('doc.files') }}" id="document-files-tab" @if(request()->routeIs('doc.files')) aria-current="page" @endif>@include('user.audit.shared.icon',['auditIcon'=>'file']) Document files</a>
@endif
</nav>

@if($recordExport)
<div class="document-detail-actions" data-record-export-bar><details class="document-columns document-export-menu" data-document-record-export><summary class="btn document-secondary">Export</summary><div class="document-column-options">@foreach(['print'=>'Print','pdf'=>'PDF','word'=>'Word','excel'=>'Excel'] as $format=>$label)<a href="{{ route('doc.record.export',[$recordKind,$recordId,$format]) }}" {{ $format==='print'?'target=_blank':'' }}>{{ $label }}</a>@endforeach</div></details></div>
@endif


<script type="application/json" data-document-old-input>@json(session()->getOldInput())</script>

<form hidden method="post" action="{{ route('doc.register.export') }}" data-document-export-form target="_blank">@csrf</form>

@if(session('document_notification_warning'))
<div class="alert alert-warning" role="alert"><button class="close" type="button" data-dismiss="alert" aria-label="Dismiss">×</button><strong>Email notification unavailable.</strong> {{ session('document_notification_warning') }}</div>
@endif

@if(session('document_workflow_warning'))<div class="alert alert-warning" role="alert">{{ session('document_workflow_warning') }}</div>@endif
