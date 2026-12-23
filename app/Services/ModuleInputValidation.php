<?php
namespace App\Services;

use Illuminate\Support\Facades\Validator;

class ModuleInputValidation
{
 private $tokens;
 public function activeUser($attribute,$value,$fail): void{
  if($this->tokens===null){
   $columns=\Illuminate\Support\Facades\Schema::getColumnListing('users');$query=\Illuminate\Support\Facades\DB::table('users');
   foreach(['approved','is_email_verified'] as $flag)if(in_array($flag,$columns,true))$query->where($flag,true);
   if(in_array('deleted_at',$columns,true))$query->whereNull('deleted_at');
   $this->tokens=[];foreach($query->get(array_intersect(['id','email','name'],$columns)) as $user)foreach(array_unique(array_filter([(string)$user->id,(string)($user->email??''),(!ctype_digit((string)($user->name??''))&&strpos((string)($user->name??''),'@')===false?(string)($user->name??''):'')])) as $token)$this->tokens[$token]=($this->tokens[$token]??0)+1;
  }
  if(!is_scalar($value)||($this->tokens[(string)$value]??0)!==1)$fail('Choose an active, eligible user.');
 }
 public function validateUser($value,$field): void{Validator::make([$field=>$value],[$field=>['required',\Closure::fromCallable([$this,'activeUser'])]])->validate();}
 public function objective(array $data): void
 {
  Validator::make($data,[
   'objectives'=>'required|string|max:190','description'=>'required|string|max:65435',
   'department'=>'required|integer|exists:departments,id',
   'objective_type'=>'required|array|min:1','objective_type.*'=>'required|integer|exists:objective_types,id',
   'fromdate'=>'required|date_format:Y-m-d','todate'=>'required|date_format:Y-m-d|after_or_equal:fromdate',
   'tardate'=>'required|date_format:Y-m-d|after_or_equal:fromdate|before_or_equal:todate',
   'otarget'=>['required','numeric',function($attribute,$value,$fail){if(!is_finite((float)$value))$fail('Enter a finite target value.');}],
   'nature'=>'required|in:increase,decrease,range,milestone,yes_no','unit'=>['required','max:75',function($attribute,$value,$fail){if(!is_string($value)&&!is_int($value))$fail('Choose a measurement unit.');}],
   'otherunit'=>'required_if:unit,4|nullable|string|max:75','span'=>'required|in:Short,Medium,Long',
   'frequency'=>'required|in:Monthly,Quarterly,Half yearly,Yearly',
   'responsibility'=>'required|array|min:1','responsibility.*'=>['required','string','max:190',\Closure::fromCallable([$this,'activeUser'])],
   'reviewers'=>'required|array|min:1','reviewers.*'=>['required','integer','exists:users,id',\Closure::fromCallable([$this,'activeUser'])],
   'approver'=>['required','integer','exists:users,id',\Closure::fromCallable([$this,'activeUser'])],
   'methodology'=>'required|string|max:65435','resources'=>'required|string|max:65435',
   'document'=>'nullable|array|max:10','document.*'=>'nullable|file|max:10240|mimes:jpeg,png,jpg,xlsx,xls,pdf,docx,doc',
  ],[],['otarget'=>'target','nature'=>'success direction','tardate'=>'target date','todate'=>'end date','fromdate'=>'start date'])->validate();
 }
 public function mitigation(array $data,bool $creating, array $retainedLinks = []): void
 {
  $required=$creating?'required':'sometimes|required';
  Validator::make($data,[
   'risk_id'=>$required.'|integer|exists:risks,Rid','owner'=>[$creating?'required':'sometimes','required','integer','exists:users,id',\Closure::fromCallable([$this,'activeUser'])],
   'department_id'=>$required.'|integer|exists:departments,id','action_name'=>$required.'|string|max:190',
   'action_description'=>'nullable|string|max:65435','priority_level'=>$required.'|in:high,medium,low',
   'due_date'=>$required.'|date','process'=>'sometimes|required|in:'.implode(',',array_keys(config('constants.risk_management.mitigation.progresses'))),
   'status'=>'sometimes|required|in:not_started,in_progress,completed','progress'=>'sometimes|integer|between:0,100',
   'cost_estimate'=>['nullable', function ($attribute, $value, $fail) {
       if (!is_scalar($value) || is_bool($value) || mb_strlen((string) $value) > 255) $fail('Enter a cost estimate of up to 255 characters.');
   }],'resource_required'=>'nullable|string|max:255',
   'attachment'=>'nullable|file|max:10240|mimes:jpeg,png,jpg,xlsx,xls,pdf,docx,doc',
   'link_other_risk'=>'nullable|array','link_other_risk.*'=>['integer',function ($attribute, $value, $fail) use ($retainedLinks) {
       if (!in_array((string) $value, $retainedLinks, true) && !\App\Risk::where('Rid', $value)->exists()) {
           $fail('Choose an active risk from the register.');
       }
   }],
  ])->validate();
 }
}
