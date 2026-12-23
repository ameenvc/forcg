@php
 $auditLeaf=basename(str_replace('.', '/', $auditLegacyView??''));
 $auditTitles=['addaudit'=>'Schedule audit','editschedule'=>'Edit audit schedule','update'=>'Record audit results','propose'=>'Propose schedule changes','reschedule'=>'Reschedule audit','auditschedule'=>'Audit schedule register','folder'=>'Audit Management','closedaudits'=>'Closed audits','auditorslist'=>'Auditor register','addauditors'=>'Add auditor','editauditor'=>'Edit auditor','auditlog'=>'Audit history','analysis'=>'Audit Overview','issues'=>'Audit findings & actions','openissue'=>'Open audit findings','closedissue'=>'Closed findings','addissue'=>'Record audit finding','addauditobservation'=>'Record audit observation','detailopen'=>'Finding details','hodreview'=>'Review finding','statusreview'=>'Review action progress','closurereview'=>'Review closure','editresp'=>'Change responsible people'];
 $auditTitles+=['checklistlibraryindex'=>'Checklist library','checklistnewrecordregister'=>'Checklist record register','checklistnewrecorddisplay'=>'Checklist record details','checklistcreatenewrecord'=>'Create checklist record','editchecklistnewrecords'=>'Edit checklist record','checklistdetails'=>'Checklist details','checklisterror'=>'Checklist access','checklistexcelupload'=>'Import checklist','addchecklistpoints'=>'Add checklist questions','addchecklistpointsitemsverified'=>'Items to verify','addchecklistpointspurpose'=>'Checklist purpose','addchecklistsuggestions'=>'Suggest checklist improvements','checklistpointsedit'=>'Edit checklist question','editchecklisttitle'=>'Edit checklist title','deletechecklistname'=>'Request checklist removal','linkchecklist'=>'Link audit checklists','viewdeletedchecklistrecords'=>'Removed checklist records','addobservations'=>'Record audit observations','summary'=>'Audit summary','editopen'=>'Edit audit finding','editrequest'=>'Request finding changes','editrespondedissue'=>'Edit finding response','notok_remarks'=>'Request action improvements','reopen'=>'Reopen finding','suggestchanges'=>'Suggest finding changes','notauth'=>'Audit access'];
 if(strpos($auditLegacyView??'','user.internalaudit.')===0&&$auditLeaf==='editrequest')$auditTitles['editrequest']='Request audit schedule changes';
 $auditForm=!in_array($auditLeaf,['folder','subfolder','issues','openissue','closedissue','auditschedule','closedaudits','auditorslist','auditlog','analysis','summary','checklistlibraryindex','checklistnewrecordregister','detailopen','notauth']);
 $auditTab=strpos($auditLegacyView??'','user.action.')===0?'findings':(strpos($auditLeaf,'checklist')!==false?'checklists':(strpos($auditLeaf,'auditor')!==false?'auditors':($auditLeaf==='analysis'?'analysis':($auditLeaf==='closedaudits'?'closed':'schedules'))));
$auditBackUrl=$auditTab==='findings'?route('action.viewlist'):($auditTab==='auditors'?route('internalaudit.auditorslist'):($auditTab==='checklists'?url('/user/checklistlibrary'):route('audit.workspace')));$auditBackLabel=$auditTab==='findings'?'Findings register':($auditTab==='auditors'?'Auditor register':($auditTab==='checklists'?'Checklist library':'Audit register'));
if($auditLeaf==='editchecklistnewrecords'&&isset($audits->id)){$auditBackUrl=route('audit.record',$audits->id);$auditBackLabel='Back to audit details';$auditFixedBack=true;}
@endphp
@include('user.audit.shared.header',['auditTitle'=>$auditTitles[$auditLeaf]??ucfirst(preg_replace('/(?<!^)([A-Z])/',' $1',$auditLeaf))])

@php
 $workflowFinding=null;
 if($auditTab==='findings'){
  if(isset($issue)&&$issue instanceof \App\Issue)$workflowFinding=$issue;
  elseif(isset($data)&&$data instanceof \App\Issue)$workflowFinding=$data;
  elseif(isset($data)&&$data instanceof \Illuminate\Support\Collection&&$data->first() instanceof \App\Issue)$workflowFinding=$data->first();
 }
@endphp
@if($workflowFinding&&$workflowFinding->category==='Internal Audit')
 @include('user.audit.shared.ncr-workflow',['workflowFinding'=>$workflowFinding])
@elseif($auditTab==='findings'&&in_array($auditLeaf,['addissue','addauditobservation'],true))
 @include('user.audit.shared.ncr-workflow',['workflowFinding'=>null])
@endif
