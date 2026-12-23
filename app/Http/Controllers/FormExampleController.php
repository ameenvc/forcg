<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FormExampleController extends Controller
{
    public function __construct(){ $this->middleware(['auth:web,admin','mfa']); }
    private function source($module)
    {
        abort_unless(in_array($module,['risk','objectives'],true),404);
        $model=DB::table('modenadisable')->first();$key=$module==='risk'?'riskmanagement':'objectives';
        abort_unless($model && (int)($model->$key??0)===1,403);
        return $module==='risk'?'risk_group_details':'objective_category_details';
    }
    public function index(Request $request,$module)
    {
        $table=$this->source($module);$filters=$request->validate(['q'=>'nullable|string|max:190','group'=>'nullable|string|max:500','category'=>'nullable|string|max:500']);
        if(!Schema::hasTable($table))return response()->json(['groups'=>[],'categories'=>[],'examples'=>[],'more'=>false]);
        $risk=$module==='risk';$name=$risk?'risk_name':'objective_name';$category=$risk?'risk_category':'objective_category';
        $query=DB::table($table);
        $groups=$risk?DB::table($table)->whereNotNull('group_name')->distinct()->orderBy('group_name')->pluck('group_name')->filter()->values():collect();
        if($risk&&!empty($filters['group']))$query->where('group_name',$filters['group']);
        $categories=(clone $query)->whereNotNull($category)->distinct()->orderBy($category)->pluck($category)->filter()->values();
        if(!empty($filters['category']))$query->where($category,$filters['category']);
        if(!empty($filters['q']))$query->where($name,'like','%'.$filters['q'].'%');
        $rows=$query->orderBy($name)->limit(101)->get(['id',$name]);
        return response()->json(['groups'=>$groups,'categories'=>$categories,'examples'=>$rows->take(100)->map(function($row)use($name){return ['id'=>$row->id,'name'=>$row->$name];})->values(),'more'=>$rows->count()>100]);
    }
    public function show($module,$id)
    {
        $table=$this->source($module);abort_unless(Schema::hasTable($table),404);$row=DB::table($table)->where('id',$id)->first();abort_unless($row,404);
        $fields=$module==='risk'?['riskname'=>$row->risk_name,'riskdec'=>$row->risk_desp,'riskdri'=>preg_replace('/ {3,}/',"\n",(string)$row->risk_driver)]:['objectives'=>$row->objective_name,'description'=>$row->objective_description,'otarget'=>$row->objective_unit!==null&&is_numeric($row->objective_target)?$row->objective_target:null,'methodology'=>$row->objective_methodology,'resources'=>$row->objective_resources,'example_unit'=>$row->objective_unit===''?'No sign':$row->objective_unit];
        return response()->json(['name'=>$module==='risk'?$row->risk_name:$row->objective_name,'group'=>$module==='risk'?$row->group_name:null,'fields'=>$fields]);
    }
}
