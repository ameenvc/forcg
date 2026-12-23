<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ModuleDraftController extends Controller
{
 public function __construct(){$this->middleware(['auth:web,admin','mfa']);}
 private function query($module,$key){
  abort_unless(in_array($module,['risk','objectives','audit','ohsrisk','enviaspects','complaint','corrective','opportunity'],true)&&preg_match('/^[a-z0-9_-]{1,64}$/',$key),404);
  abort_unless(Schema::hasTable('module_form_drafts'),503,'Draft storage is unavailable.');
  $flag=['audit'=>'auditmanagement','risk'=>'riskmanagement','complaint'=>'complaintmanagement','corrective'=>'correctiveaction'][$module]??$module;$enabled=DB::table('modenadisable')->first();abort_unless($enabled&&(int)($enabled->$flag??0)===1,403);
  return DB::table('module_form_drafts')->where(['owner_type'=>Auth::guard('admin')->check()?'admin':'user','owner_id'=>(Auth::guard('admin')->check()?Auth::guard('admin')->id():Auth::id()),'module'=>$module,'form_key'=>$key]);
 }
 public function show($module,$key){$draft=$this->query($module,$key)->first();return response()->json($draft?['found'=>true,'fields'=>json_decode(Crypt::decryptString($draft->payload),true),'version'=>$draft->version,'saved_at'=>$draft->updated_at]:['found'=>false,'version'=>0]);}
 public function save(Request $request,$module,$key){
  $query=$this->query($module,$key);$data=$request->validate(['version'=>'required|integer|min:0','fields'=>'required|array|max:100','fields.*'=>'nullable']);$allowed=$module==='audit'?explode(' ','department scope auditor_ids contact_ids checklist checklist_name coverage_division coverage_area date enddate time budgeted focus title observation description reason proposal responsibility reviewers approver division area risk type category correction rootcause root_cause correctiveaction corrective_action action target_date due_date remarks findings methodology resources auditorsemail experience overall_experience certifications_licensing specialization_area delete_reason other_reason agreedaction action_modified action_remarks duedate resp responsi items_verified items_verified_new purpose suggest_improvements pointsname point title_value checklist_name_value frequency notification is_need_verify related_risks'):($module==='risk'?['riskname','riskdec','riskdri','existing_controls','riskgroup','riskscr','riskarea','division','area','risk_response','riskreviewer_id','impa','like','riskowner','action_name','action_description','priority_level','process','owner','department_id','due_date','link_other_risk','resource_required','cost_estimate']:['objectives','objname','description','baseline','otarget','target','nature','range_lower','range_upper','completion_criteria','desired_answer','unit','otherunit','span','fromdate','todate','tardate','frequency','methodology','resources','department','division_select','area_select','objective_type','responsibility','reviewers','approver','cycle_tracking','objective_cycle_year']);
  if (in_array($module, ['ohsrisk', 'enviaspects'], true)) {
   $allowed = ['assessment'];
  }
  if (in_array($module, ['complaint', 'corrective', 'opportunity'], true)) {
   $request->validate(['fields.intake' => 'required|string|json|max:65435']);
   $allowed = ['intake'];
  }
  $fields=array_intersect_key($data['fields'],array_flip($allowed));
  foreach($fields as $name=>$value){if(is_array($value)){if(count($value)>100||array_filter($value,function($v){return !is_scalar($v)||strlen((string)$v)>1000;}))throw ValidationException::withMessages(['fields'=>'Invalid draft selections.']);}elseif($value!==null&&(!is_scalar($value)||strlen((string)$value)>65435))throw ValidationException::withMessages(['fields'=>'Invalid draft value.']);}
  abort_if(strlen(json_encode($fields))>262144,422,'Draft is too large.');
  try{$version=DB::transaction(function()use($query,$data,$fields,$module,$key){$current=(clone $query)->lockForUpdate()->first();abort_if((int)($current->version??0)!==(int)$data['version'],409,'A newer draft exists. Reload it before saving.');$version=($current->version??0)+1;$values=['payload'=>Crypt::encryptString(json_encode($fields)),'version'=>$version,'updated_at'=>now()];if($current)$query->update($values);else DB::table('module_form_drafts')->insert(array_merge($values,['owner_type'=>Auth::guard('admin')->check()?'admin':'user','owner_id'=>(Auth::guard('admin')->check()?Auth::guard('admin')->id():Auth::id()),'module'=>$module,'form_key'=>$key,'created_at'=>now()]));return $version;});}
  catch(\Illuminate\Database\QueryException $e){if($e->getCode()==='23000')abort(409,'A newer draft exists. Reload it before saving.');throw $e;}
  return response()->json(['saved'=>true,'version'=>$version,'saved_at'=>now()->toIso8601String()]);
 }
 public function clearAssessmentDraft(Request $request, string $module, string $key): void
 {
  $version = filter_var($request->input('_assessment_draft_version'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
  if ($version !== false && Schema::hasTable('module_form_drafts')) {
   DB::table('module_form_drafts')->where([
    'owner_type' => Auth::guard('admin')->check() ? 'admin' : 'user',
    'owner_id' => Auth::guard('admin')->check() ? Auth::guard('admin')->id() : Auth::id(),
    'module' => $module, 'form_key' => $key, 'version' => $version,
   ])->delete();
  }
 }
 public function destroy(Request $request,$module,$key){$data=$request->validate(['version'=>'required|integer|min:1']);$query=$this->query($module,$key);$current=(clone $query)->first();abort_if($current&&(int)$current->version!==(int)$data['version'],409,'A newer draft exists.');$query->where('version',$data['version'])->delete();return response()->json(['deleted'=>true]);}
}
