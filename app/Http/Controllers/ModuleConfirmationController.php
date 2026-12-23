<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\ModuleWorkflowAccess;
class ModuleConfirmationController extends Controller
{
 public function __construct(){$this->middleware(['auth:web,admin','mfa']);}
 public function risk(Request $request){
  $input=$request->validate(['val'=>'required|integer|min:1']);
  return $this->confirm($request,'risk',(int)$input['val'],'delete');
 }
 public function objective(Request $request){return $this->confirm($request,'objectives',(int)$request->query('val'),'delete');}
 public function periods(Request $request,$id){return $this->confirm($request,'objectives',(int)$id,'periods');}
 private function confirm($request,$module,$id,$operation){
  $record=DB::table($module==='risk'?'risks':'objectives')->where($module==='risk'?'Rid':'Oid',$id)->first();abort_unless($record&&($module!=='risk'||empty($record->deleted_at)),404);
  $access=app(ModuleWorkflowAccess::class);$method=$module==='risk'?'risk':'objective';abort_unless($access->$method($record,$operation==='periods'?'edit':'delete'),403);
  $title=$operation==='periods'?'Delete period results':'Delete '.($module==='risk'?'risk':'objective');
  $name=$module==='risk'?$record->riskname:$record->objectives;
  return view('shared.forms.confirm-removal',compact('module','record','title','name'))->with('action',$request->fullUrl());
 }
}
