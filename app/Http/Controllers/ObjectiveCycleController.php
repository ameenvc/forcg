<?php
namespace App\Http\Controllers;

use App\Objective;
use App\ViewActivity;
use App\Services\ObjectiveCycleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ObjectiveCycleController extends Controller
{
    public function __construct(){$this->middleware(['auth:web,admin','mfa']);}

    private function record($id,ObjectiveCycleService $cycles)
    {
        $model=DB::table('modenadisable')->first();abort_unless($model && (int)($model->objectives??0)===1,403);
        $objective=Objective::where('Oid',$id)->firstOrFail();abort_unless($cycles->mayManage($objective),403);
        return $objective;
    }

    public function edit($id,ObjectiveCycleService $cycles)
    {
        $objective=$this->record($id,$cycles);$model=DB::table('modenadisable')->first();
        $ready=$cycles->ready();$classification=$cycles->describe($objective);
        $options=$ready?DB::table('objectives')->where('department',$objective->department)->where('Oid','<>',$id)->orderBy('objectives')->get(['Oid','objective_id','objectives','fromdate','todate','tardate','objective_cycle_year']):collect();
        return view('user.objectives.cycle',compact('objective','model','ready','classification','options'));
    }

    public function update(Request $request,$id,ObjectiveCycleService $cycles)
    {
        $objective=$this->record($id,$cycles);abort_unless($cycles->ready(),503,'Cycle settings are not available yet.');
        $values=$request->validate(['cycle_tracking'=>'required|in:dated,annual','objective_cycle_year'=>'required_if:cycle_tracking,annual|nullable|integer|between:1900,9998','objective_lifecycle'=>'required|in:open,completed,archived','objective_carry_forward'=>'nullable|boolean','objective_carry_note'=>'required_if:objective_carry_forward,1|nullable|string|min:10|max:500','series_action'=>'required|in:keep,link,independent','series_parent_id'=>'required_if:series_action,link|nullable|integer|exists:objectives,Oid']);
        app(\App\Services\PermanentModuleReferences::class)->validateSeriesChange($objective,$values);
        try{
            DB::transaction(function()use($request,$values,$objective,$cycles,$id){
                $locked=DB::table('objectives')->where('Oid',$id)->lockForUpdate()->first();abort_unless($cycles->mayManage($locked),403);
                $registerIndex=app(\App\Services\ModuleRegisterIndex::class);$priorSeries=$registerIndex->installed()?DB::table('module_register_index')->where(['module'=>'objectives','record_id'=>$id])->value('series_key'):null;
                $key=$cycles->ensureSeries($id);
                if($values['series_action']==='independent')$key=(string)Str::uuid();
                if($values['series_action']==='link'){
                    $parent=DB::table('objectives')->where('Oid',$values['series_parent_id'])->first();
                    if(!$parent || $parent->Oid==$id || (string)$parent->department!==(string)$locked->department)throw ValidationException::withMessages(['series_parent_id'=>'Choose another objective in the same department.']);
                    $key=$cycles->ensureSeries($parent->Oid);
                }
                if($locked->status==='Closed' && $values['objective_lifecycle']!=='archived')throw ValidationException::withMessages(['objective_lifecycle'=>'A closed legacy record stays archived. Repeat it to start a new cycle.']);
                $year=$values['cycle_tracking']==='annual'?(int)$values['objective_cycle_year']:null;
                if($year!==null && $cycles->annualConflict($key,$year,$id))throw ValidationException::withMessages(['objective_cycle_year'=>'This series already has a record for that cycle.']);
                $carry=$request->boolean('objective_carry_forward') && $values['objective_lifecycle']==='open';
                $proposed=(object)array_merge((array)$locked,['objective_cycle_year'=>$year,'objective_carry_forward'=>false,'objective_lifecycle'=>$values['objective_lifecycle']]);
                if($carry && $cycles->describe($proposed)['period']!=='historical')throw ValidationException::withMessages(['objective_carry_forward'=>'Carry forward is for an unfinished objective from an earlier cycle.']);
                $data=['objective_series_key'=>$key,'objective_cycle_year'=>$year,'objective_lifecycle'=>$values['objective_lifecycle'],'objective_carry_forward'=>$carry,'objective_carry_note'=>$carry?$values['objective_carry_note']:($locked->objective_carry_note??null)];
                if(app(\App\Services\PermanentModuleReferences::class)->ready('objective'))$data['objective_id']=app(\App\Services\PermanentModuleReferences::class)->cycleReference($locked,$year);
                DB::table('objectives')->where('Oid',$id)->update($data);
                $registerIndex->refreshObjectiveSeries([(int)$id],[$priorSeries,$key]);
                $audit='Objective cycle settings updated for record '.(int)$objective->Oid.': '.json_encode($data,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE);
                $now=now();ViewActivity::insert(['name'=>Auth::user()->name,'email'=>Auth::user()->email,'date'=>$now->format('Y-m-d'),'time'=>$now->format('H:i:s'),'activity'=>mb_substr($audit,0,1900),'type'=>'user','created_at'=>$now,'updated_at'=>$now]);
            });
        }catch(\Illuminate\Database\QueryException $exception){
            if(strpos($exception->getMessage(),'objective_series_cycle_unique')!==false || strpos($exception->getMessage(),'objectives.objective_series_key, objectives.objective_cycle_year')!==false)throw ValidationException::withMessages(['objective_cycle_year'=>'This series already has a record for that cycle.']);
            throw $exception;
        }
        return redirect()->route('user.objective.detail',$id)->with('msg','Objective cycle settings updated.');
    }
}
