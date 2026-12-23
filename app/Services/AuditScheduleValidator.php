<?php
namespace App\Services;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
/** One set of schedule rules for individual and whole-program scheduling. */
class AuditScheduleValidator
{
 public function validate(Request $request,array $historical=[], $existingDepartment = null):array{
  $data=$request->validate(['department'=>['required','integer',app(DepartmentDirectory::class)->assignmentRule($existingDepartment)],'scope'=>'required|array|min:1|max:30','scope.*'=>'required|string|distinct|exists:standards,name','auditor_ids'=>'required|array|min:1|max:30','auditor_ids.*'=>'required|integer|distinct|exists:auditors,id','contact_ids'=>'required|array|min:1|max:100','contact_ids.*'=>['required','integer','distinct',Rule::exists('users','id')->where('approved',true)->where('is_email_verified',true)->whereNull('deleted_at')],'date'=>'required|date_format:Y-m-d','enddate'=>'required|date_format:Y-m-d|after_or_equal:date','time'=>'required|date_format:H:i','budgeted'=>'required|numeric|gt:0|max:10000','focus'=>'required|string|max:65435','_submission_token'=>'required|uuid']);
  app(StandardsRegister::class)->validateNames($data['scope'],$historical);
  $department=DB::table('departments')->where('id',$data['department'])->first();$auditors=DB::table('auditors')->whereIn('id',$data['auditor_ids'])->get();$users=\App\User::whereIn('id',$data['contact_ids'])->get();
  $hod=\App\User::where('email',$department->hod)->where('approved',true)->where('is_email_verified',true)->first();
  foreach($auditors as $auditor)if(!filter_var($auditor->email,FILTER_VALIDATE_EMAIL))throw ValidationException::withMessages(['auditor_ids'=>'Choose auditors with valid email addresses.']);
  $row=['department'=>$department->id,'division_id'=>0,'area_id'=>0,'hod'=>$hod&&filter_var($hod->email,FILTER_VALIDATE_EMAIL)?$hod->email:null,'scope'=>implode(',',$data['scope']).',','auditors'=>implode(',',$auditors->pluck('auditorsname')->all()),'email'=>implode(',',$auditors->pluck('email')->all()),'contact'=>implode(',',$users->pluck('name')->all()),'date'=>$data['date'],'enddate'=>$data['enddate'],'time'=>$data['time'],'budgeted'=>$data['budgeted'],'focus'=>$data['focus'],'quarter'=>'Q'.\Carbon\Carbon::parse($data['enddate'])->quarter,'year'=>\Carbon\Carbon::parse($data['date'])->year];
  return [$row,$users->pluck('email')->all(),$department->departmentname];
 }
}
