<?php
namespace App\Http\Controllers;

use App\Services\RiskControlService;
use App\Services\ModuleWorkflowAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RiskControlController extends RiskMonitoringController
{
    private function ready(){abort_unless(app(RiskControlService::class)->ready(),503,'Control testing storage is not enabled.');}
    private function control($id){$this->ready();return DB::table('risk_controls')->where('id',$id)->first()??abort(404);}
    private function actorType(): string{return Auth::guard('admin')->check()?'admin':'user';}
    private function canTest($risk,$control): bool{return !$control->archived&&$risk->action_status!=='Closed'&&($this->actorType()==='admin'||(int)$control->tester_id===(int)Auth::id());}

    public function index(Request $request)
    {
        $request->validate(['risk'=>'nullable|integer|min:1','q'=>'nullable|string|max:190','state'=>'nullable|in:active,archived']);
        $ready=app(RiskControlService::class)->ready();$risk=$request->filled('risk')?$this->risk($request->input('risk')):null;$controls=null;
        if($ready){
            $query=app(RiskControlService::class)->query()->where('c.archived',$request->input('state')==='archived');
            if($risk)$query->where('c.risk_id',$risk->Rid);
            elseif($request->input('state')!=='archived')$query->where(function($q){$q->where('r.action_status','!=','Closed')->orWhereNull('r.action_status');});
            if($request->filled('q'))$query->where(function($q)use($request){$term='%'.$request->input('q').'%';$q->where('c.name','like',$term)->orWhere('r.riskname','like',$term)->orWhere('r.grp_id','like',$term);});
            $controls=$query->orderBy('c.name')->paginate(25)->appends($request->only('risk','q','state'));
            $controls->setCollection(app(RiskControlService::class)->summaries($controls->getCollection()));
        }
        return $this->page('user.risks.controls.index',compact('ready','risk','controls'));
    }

    public function create(Request $request)
    {
        $request->validate(['risk'=>'required|integer|min:1']);$this->ready();$risk=$this->risk($request->input('risk'));$this->manage($risk);$control=null;$users=$this->owners();
        return $this->page('user.risks.controls.form',compact('risk','control','users'));
    }

    public function edit($id)
    {
        $control=$this->control($id);$risk=$this->risk($control->risk_id);$this->manage($risk);$users=$this->owners();
        return $this->page('user.risks.controls.form',compact('risk','control','users'));
    }

    private function values(Request $request,$riskId,$ignore=null): array
    {
        $data=$request->validate(['name'=>['required','string','max:190',Rule::unique('risk_controls','name')->where('risk_id',$riskId)->ignore($ignore)],'owner_id'=>'required|integer','tester_id'=>'required|integer','control_type'=>'required|in:preventive,detective,corrective','execution'=>'required|in:manual,automated,mixed','description'=>'required|string|min:10|max:2000','testing_method'=>'required|string|min:10|max:2000','expected_result'=>'required|string|min:10|max:2000','interval_days'=>'required|integer|min:1|max:730','archived'=>'required|boolean','expected_version'=>'sometimes|required|integer|min:1']);
        foreach(['owner_id','tester_id'] as $field)app(\App\Services\ModuleInputValidation::class)->validateUser($data[$field],$field);
        $reviewer=DB::table('risks')->where('Rid',$riskId)->value('riskreviewer_id');
        if($reviewer&&(int)$reviewer===(int)$data['tester_id'])throw \Illuminate\Validation\ValidationException::withMessages(['tester_id'=>'Choose a tester different from the assigned risk reviewer.']);
        return $data;
    }

    public function store(Request $request)
    {
        $request->validate(['risk_id'=>'required|integer|min:1']);$this->ready();$risk=$this->risk($request->input('risk_id'));$this->manage($risk);
        $data=$this->values($request,$risk->Rid);unset($data['expected_version']);$data['risk_id']=$risk->Rid;
        $id=app(RiskControlService::class)->change(null,$data,Auth::id(),$this->actorType());
        return redirect()->route('risk.controls.show',$id)->with('msg','Control created. Record and review a test before treating it as effective.');
    }

    public function update(Request $request,$id)
    {
        $control=$this->control($id);$risk=$this->risk($control->risk_id);$this->manage($risk);$request->validate(['reason'=>'required|string|min:10|max:2000','expected_version'=>'required|integer|min:1']);
        app(RiskControlService::class)->change($id,$this->values($request,$risk->Rid,$id),Auth::id(),$this->actorType(),$request->input('reason'));
        return redirect()->route('risk.controls.show',$id)->with('msg','Definition saved. A changed definition requires a fresh test.');
    }

    public function show($id)
    {
        $control=$this->control($id);$risk=$this->risk($control->risk_id);
        $row=app(RiskControlService::class)->summaries(collect([app(RiskControlService::class)->query()->where('c.id',$id)->first()]))->first();$summary=$row->summary;
        $tests=DB::table('risk_control_tests')->where('control_id',$id)->orderByDesc('tested_on')->orderByDesc('id')->paginate(15);
        $changes=DB::table('risk_control_changes')->where('control_id',$id)->orderByDesc('id')->limit(20)->get();
        $people=DB::table('users')->whereIn('id',[$control->owner_id,$control->tester_id,$risk->riskreviewer_id])->pluck('name','id');
        $actorNames=[];foreach(['user'=>'users','admin'=>'admins'] as $type=>$table)if(\Illuminate\Support\Facades\Schema::hasTable($table)){
            $ids=collect($tests->items())->merge($changes)->pluck('actor_id')->merge(collect($tests->items())->pluck('reviewer_id'))->filter()->unique();
            foreach(DB::table($table)->whereIn('id',$ids)->pluck('name','id') as $actorId=>$name)$actorNames[$type.':'.$actorId]=$name;
        }
        $mayManage=$risk->action_status!=='Closed'&&app(ModuleWorkflowAccess::class)->risk($risk,'edit');$mayTest=$this->canTest($risk,$control);
        $mayReview=!$control->archived&&$risk->action_status!=='Closed'&&app(ModuleWorkflowAccess::class)->risk($risk,'review');
        $actorType=$this->actorType();
        return $this->page('user.risks.controls.show',compact('control','risk','summary','tests','changes','people','actorNames','mayManage','mayTest','mayReview','actorType'));
    }

    public function record(Request $request,$id)
    {
        $control=$this->control($id);$risk=$this->risk($control->risk_id);abort_unless($this->canTest($risk,$control),403);
        $data=$request->validate(['tested_on'=>'required|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:today','outcome'=>'required|in:effective,partially_effective,ineffective,inconclusive','test_scope'=>'required|string|min:10|max:2000','findings'=>'required|string|min:10|max:5000','evidence_reference'=>'required|string|max:500','correction_reason'=>'nullable|string|max:2000','definition_version'=>'required|integer|min:1','submission_key'=>'required|string|regex:/^[a-f0-9-]{32,64}$/i']);
        app(RiskControlService::class)->record((int)$id,$data,Auth::id(),$this->actorType());
        return redirect()->route('risk.controls.show',$id)->with('msg','Test recorded and awaiting a different reviewer.');
    }

    public function test($id,$testId)
    {
        $control=$this->control($id);$risk=$this->risk($control->risk_id);$test=DB::table('risk_control_tests')->where('control_id',$id)->where('id',$testId)->first();abort_unless($test,404);
        $snapshot=json_decode($test->definition_snapshot,true)?:[];
        $mayReview=!$control->archived&&$risk->action_status!=='Closed'&&$test->review_state==='pending'&&app(ModuleWorkflowAccess::class)->risk($risk,'review')&&!((int)$test->actor_id===(int)Auth::id()&&$test->actor_type===$this->actorType());
        $people=DB::table('users')->whereIn('id',[$test->actor_id,$test->reviewer_id])->pluck('name','id');
        return $this->page('user.risks.controls.test',compact('control','risk','test','snapshot','mayReview','people'));
    }

    public function review(Request $request,$id,$testId)
    {
        $control=$this->control($id);$risk=$this->risk($control->risk_id);abort_unless(!$control->archived&&$risk->action_status!=='Closed'&&app(ModuleWorkflowAccess::class)->risk($risk,'review'),403);
        abort_unless(DB::table('risk_control_tests')->where('id',$testId)->where('control_id',$id)->exists(),404);
        $data=$request->validate(['decision'=>'required|in:accepted,returned','review_notes'=>'required|string|min:10|max:2000']);
        app(RiskControlService::class)->review((int)$testId,$data['decision'],$data['review_notes'],Auth::id(),$this->actorType());
        return redirect()->route('risk.controls.show',$id)->with('msg','Test review recorded. The risk rating remains a separate assessment.');
    }
}
