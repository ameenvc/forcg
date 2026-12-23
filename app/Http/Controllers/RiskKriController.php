<?php
namespace App\Http\Controllers;
use App\Risk;
use App\Services\RiskKriService;
use App\Services\ModuleWorkflowAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RiskKriController extends RiskMonitoringController
{
 private function ready(){abort_unless(app(RiskKriService::class)->ready(),503,'KRI storage requires the risk KRI migration.');}
 private function indicator($id){$this->ready();return DB::table('risk_kri_indicators')->where('id',$id)->first()??abort(404);}
 public function index(Request $request){
  $request->validate(['risk'=>'nullable|integer|min:1','q'=>'nullable|string|max:190','state'=>'nullable|in:active,archived']);
  $ready=app(RiskKriService::class)->ready();$risk=$request->filled('risk')?$this->risk($request->input('risk')):null;$indicators=null;
  if($ready){$query=app(RiskKriService::class)->query();if($risk)$query->where('k.risk_id',$risk->Rid);$query->where('k.archived',$request->input('state')==='archived');if(!$risk&&$request->input('state')!=='archived')$query->where(function($q){$q->where('r.action_status','!=','Closed')->orWhereNull('r.action_status');});$search=trim(substr((string)$request->input('q'),0,190));if($search!=='')$query->where(function($q)use($search){$q->where('k.name','like','%'.$search.'%')->orWhere('r.riskname','like','%'.$search.'%')->orWhere('r.grp_id','like','%'.$search.'%');});$indicators=$query->orderBy('k.name')->paginate(25)->appends($request->only('risk','q','state'));$indicators->setCollection(app(RiskKriService::class)->summaries($indicators->getCollection()));}
  return $this->page('user.risks.kri.index',compact('ready','risk','indicators'));
 }
 public function create(Request $request){$request->validate(['risk'=>'required|integer|min:1']);$this->ready();$risk=$this->risk($request->input('risk'));$this->manage($risk);$indicator=null;$users=$this->owners();return $this->page('user.risks.kri.form',compact('risk','indicator','users'));}
 public function edit($id){$indicator=$this->indicator($id);$risk=$this->risk($indicator->risk_id);$this->manage($risk);$users=$this->owners();return $this->page('user.risks.kri.form',compact('risk','indicator','users'));}
 private function values(Request $request,$riskId,$ignore=null): array{
  $number=['required','numeric','regex:/^-?\d{1,12}(\.\d{1,6})?$/'];
  $data=$request->validate(['name'=>['required','string','max:190',\Illuminate\Validation\Rule::unique('risk_kri_indicators','name')->where('risk_id',$riskId)->ignore($ignore)],'unit'=>'required|string|max:60','direction'=>'required|in:above,below','warning_threshold'=>$number,'critical_threshold'=>$number,'interval_days'=>'required|integer|min:1|max:365','data_source'=>'required|string|max:2000','owner_id'=>'required|integer','archived'=>'required|boolean','reason'=>'nullable|string|max:2000','expected_version'=>'sometimes|required|integer|min:1']);
  app(\App\Services\ModuleInputValidation::class)->validateUser($data['owner_id'],'owner_id');
  $warning=app(RiskKriService::class)->scaled($data['warning_threshold']);$critical=app(RiskKriService::class)->scaled($data['critical_threshold']);
  if(($data['direction']==='above'&&$warning>=$critical)||($data['direction']==='below'&&$warning<=$critical))throw ValidationException::withMessages(['critical_threshold'=>'For an upper limit, critical must exceed warning. For a lower limit, critical must be below warning.']);
  return $data;
 }
 public function store(Request $request){$request->validate(['risk_id'=>'required|integer|min:1']);$this->ready();$risk=$this->risk($request->input('risk_id'));$this->manage($risk);$values=$this->values($request,$risk->Rid);unset($values['reason'],$values['expected_version']);$values['risk_id']=$risk->Rid;$id=app(RiskKriService::class)->change(null,$values,Auth::id(),Auth::guard('admin')->check()?'admin':'user');return redirect()->route('risk.kri.show',$id)->with('msg','Indicator created. Record its first reading.');}
 public function update(Request $request,$id){$indicator=$this->indicator($id);$risk=$this->risk($indicator->risk_id);$this->manage($risk);$request->validate(['reason'=>'required|string|min:10|max:2000','expected_version'=>'required|integer|min:1']);$values=$this->values($request,$risk->Rid,$id);$reason=$values['reason'];unset($values['reason']);app(RiskKriService::class)->change($id,$values,Auth::id(),Auth::guard('admin')->check()?'admin':'user',$reason);return redirect()->route('risk.kri.show',$id)->with('msg','Definition saved. Review the current signal and reading due date.');}
 public function show($id){$indicator=$this->indicator($id);$risk=$this->risk($indicator->risk_id);$indicator->action_status=$risk->action_status;$readings=DB::table('risk_kri_readings')->where('indicator_id',$id)->orderByDesc('observed_on')->orderByDesc('id')->paginate(20);$latest=DB::table('risk_kri_readings')->where('indicator_id',$id)->orderByDesc('observed_on')->orderByDesc('id')->first();$summary=app(RiskKriService::class)->present($indicator,$latest);$trend=DB::table('risk_kri_readings')->where('indicator_id',$id)->where('definition_version',$indicator->version)->orderByDesc('observed_on')->orderByDesc('id')->limit(30)->get()->unique('observed_on')->take(13)->reverse()->values();$changes=DB::table('risk_kri_changes')->where('indicator_id',$id)->orderByDesc('id')->limit(20)->get();$owner=DB::table('users')->where('id',$indicator->owner_id)->value('name');$actorNames=[];
  foreach(['user'=>'users','admin'=>'admins'] as $type=>$table)if(\Illuminate\Support\Facades\Schema::hasTable($table)){$ids=collect($readings->items())->merge($changes)->where('actor_type',$type)->pluck('actor_id')->unique();foreach(DB::table($table)->whereIn('id',$ids)->pluck('name','id') as $actorId=>$name)$actorNames[$type.':'.$actorId]=$name;}
  $mayManage=$risk->action_status!=='Closed'&&app(ModuleWorkflowAccess::class)->risk($risk,'edit');$mayRecord=!$indicator->archived&&$risk->action_status!=='Closed'&&($mayManage||(!Auth::guard('admin')->check()&&(int)Auth::id()===(int)$indicator->owner_id));return $this->page('user.risks.kri.show',compact('indicator','risk','readings','summary','changes','owner','mayManage','mayRecord','trend','actorNames'));}
 public function reading(Request $request,$id){
  $indicator=$this->indicator($id);$risk=$this->risk($indicator->risk_id);abort_unless($risk->action_status!=='Closed'&&(!$indicator->archived)&&(app(ModuleWorkflowAccess::class)->risk($risk,'edit')||(!Auth::guard('admin')->check()&&(int)Auth::id()===(int)$indicator->owner_id)),403);
  $data=$request->validate(['value'=>['required','numeric','regex:/^-?\d{1,12}(\.\d{1,6})?$/'],'observed_on'=>'required|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:today','evidence_reference'=>'required|string|max:500','notes'=>'nullable|string|max:2000','correction_reason'=>'nullable|string|max:2000','submission_key'=>'required|string|regex:/^[a-f0-9-]{32,64}$/i','definition_version'=>'required|integer|min:1']);
  app(RiskKriService::class)->record((int)$id,$data,Auth::id(),Auth::guard('admin')->check()?'admin':'user');return redirect()->route('risk.kri.show',$id)->with('msg','Reading recorded. Previous readings are retained.');
 }
}
