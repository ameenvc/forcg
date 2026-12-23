<?php
namespace App\Http\Middleware;
use Closure;
use App\AuditChecklist;
use App\Services\AuditModuleAccess;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
/** Older audit forms must respect the same role, scope and template-state rules. */
class AuditLegacyConditions
{
 public function handle($request,Closure $next){
  $access=app(AuditModuleAccess::class);$access->enabled();$method=$request->route()->getActionMethod();$admin=Auth::guard('admin')->check();
  if(in_array($method,['addauditors','insertauditors','editauditor','updateauditor'],true)){abort_unless($access->schedule(),403,'Only audit coordinators maintain the auditor roster.');if(in_array($method,['editauditor','updateauditor'],true))abort_unless($admin||Gate::allows('edit-audit')||Gate::allows('edit-all'),403);}
  $retired=['deletechecklistnewrecordattachments','ajaxdeletechecklistnewrecordattachments','deletechecklistnewrecords','movechecklistnewrecords','deletechecklistnewrecordsfr'];
  if(in_array($method,$retired,true))abort(405,'Legacy GET links no longer modify retained audit evidence. Open the current checklist editor.');
  $parent=null;$points=['checklistpointpurpose','insertchecklistpointpurpose','checklistitemsverified','insertchecklistitemsverified','checklistpointsedit','checklistpointsupdate'];$sections=['editchecklisttitle','updatechecklisttitle'];
  if(in_array($method,array_merge($points,$sections),true)){$section=in_array($method,$sections,true);$id=$request->isMethod('get')?$request->route('id'):$request->input($section?'titleid':'pointid');$child=DB::table($section?'audit_checklist_titles':'audit_checklist_points')->where('id',$id)->first();abort_unless($child,404);$parent=$child->checklist_id;if($request->filled('checklistid'))abort_unless((int)$request->checklistid===(int)$parent,422,'The item belongs to another checklist.');}
  if(in_array($method,['addchecklistpoint','checklistexcelupload','deletechecklistname','addchecklistsuggestions'],true))$parent=$request->route('id');
  if(in_array($method,['insertchecklistexcelupload','confirmdeletechecklistname','storechecklistimprovements'],true))$parent=$request->input('checklistid');
  if($method==='addchecklisttitle')$parent=$request->input('checkid');if($method==='editchecklistname')$parent=$request->input('checklisteditid');
  if($method==='insertchecklistpoint'){
   $request->validate(['title'=>'required|integer|exists:audit_checklist_titles,id','checklistid'=>'required|integer|exists:audit_checklist,id','doc'=>'required|array|min:1|max:100','doc.*.point'=>'required|string|max:65435','purpose'=>'nullable|string|max:65435','items_verified'=>'nullable|string|max:65435'],['title.required'=>'Choose a section before adding questions. If none exist, add a section first.','title.exists'=>'This section is no longer available. Choose a section from this checklist.','doc.*.point.required'=>'Enter a question, or remove the empty question row.']);
   $section=DB::table('audit_checklist_titles')->where('id',$request->input('title'))->first();if((int)$section->checklist_id!==(int)$request->input('checklistid'))throw ValidationException::withMessages(['title'=>'Choose a section belonging to this checklist.']);$parent=$section->checklist_id;
  }
  if(!$parent)return $next($request);
  $run=function()use($request,$next,$parent,$method){$query=AuditChecklist::where('id',$parent);if(!$request->isMethod('get'))$query->lockForUpdate();$checklist=$query->firstOrFail();abort_if($checklist->is_deleted,409,'Removed templates are retained for reference.');app(\App\Http\Controllers\AuditCatalogController::class)->checklistPermission($checklist,$method==='editchecklistname'?'rename':'add_section');if(in_array($method,['deletechecklistname','confirmdeletechecklistname'],true))abort_unless(Auth::guard('admin')->check()||Gate::allows('audit-checklist-delete'),403);$response=$next($request);if(!$request->isMethod('get')&&!session()->has('errors')&&$response->getStatusCode()<400&&!in_array($method,['confirmdeletechecklistname','storechecklistimprovements'],true))AuditChecklist::where('id',$parent)->update(['status'=>'Awaiting Approval','approved_by_user_id'=>null,'approved_date'=>null]);return $response;};
  return $request->isMethod('get')?$run():DB::transaction($run);
 }
}
