<div class="dropdown audit-generate-report"><button class="btn audit-primary" type="button" data-toggle="dropdown" aria-expanded="false" aria-haspopup="true">@include('user.audit.shared.icon',['auditIcon'=>'file']) Generate audit report @include('user.audit.shared.icon',['auditIcon'=>'chevron'])</button><div class="dropdown-menu dropdown-menu-right">
@foreach(['pdf'=>'PDF report (.pdf)','word'=>'Word report (.docx)'] as $reportFormat=>$reportLabel)
<a class="dropdown-item" href="{{ route('audit.document',['kind'=>'audit-report','format'=>$reportFormat,'id'=>$reportAuditId]) }}">{{ $reportLabel }}</a>
@endforeach
</div></div>
