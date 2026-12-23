<?php
namespace App\Http\Controllers;

use App\Objective;
use Illuminate\Support\Facades\DB;

class ObjectiveFormController extends Controller
{
    public function __construct(){ $this->middleware(['auth:web,admin','mfa']); }

    public function template($id)
    {
        $model=DB::table('modenadisable')->first();
        abort_unless($model && (int)($model->objectives??0)===1,403);
        $objective=Objective::where('Oid',$id)->firstOrFail();
        $fields=$objective->only(['department','objectives','description','baseline','otarget','methodology','resources','frequency']);
        $types=$objective->objective_type_id;
        if(is_string($types))$types=json_decode($types,true);
        $fields['objective_type[]']=is_array($types)?array_map('strval',array_filter($types,'is_scalar')):[];
        $fields['nature']=isset(\App\Services\ObjectiveMeasurement::METHODS[$objective->target_nature])?$objective->target_nature:null;
        $config=app(\App\Services\ObjectiveMeasurement::class)->config($objective);foreach(['range_lower'=>'lower','range_upper'=>'upper','completion_criteria'=>'completion_criteria','desired_answer'=>'desired'] as $field=>$key)$fields[$field]=$config[$key]??null;
        $fields['unit']=$objective->unit===null||$objective->unit===''?null:($objective->unit==='%'?'2':($objective->unit==='No sign'?'3':'4'));
        $fields['otherunit']=$fields['unit']==='4'?$objective->unit:null;
        return response()->json(['fields'=>$fields]);
    }
}
