<?php
namespace App\Http\Controllers;

use App\Services\ModuleAiProvider;
use App\Services\AuditModuleAccess;
use App\Services\ModuleRecordVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class AuditModuleController extends Controller
{
 public function __construct(){$this->middleware(['auth:web,admin','mfa']);$this->middleware('throttle:12,1')->only('assist');}
 private function access(){ $access=app(AuditModuleAccess::class);$access->enabled();return $access; }
 private function model(){return DB::table('modenadisable')->first();}
 private function base(){return DB::table('audit')->leftJoin('departments','departments.id','=','audit.department')->select('audit.*','departments.departmentname');}
 public function filtered(Request $request):array{
  $filters=$request->validate(['q'=>'nullable|string|max:190','quarter'=>'nullable|integer|between:1,4','completion'=>'nullable|in:completed,pending','year'=>'nullable|integer|between:1900,9998','status'=>'nullable|in:Planned,Accepted,Rejected,Completed,Permanently closed','department'=>'nullable|integer|exists:departments,id','rows'=>'nullable|in:10,25,50,100','sort'=>'nullable|in:newest,oldest,reference,department','period'=>'nullable|in:all','view'=>'nullable|in:history']);$query=$this->base();if(($filters['view']??'')!=='history'&&Schema::hasColumn('audit','archived'))$query->where(function($q){$q->whereNull('audit.archived')->orWhere('audit.archived','!=','YES');});
  if(!empty($filters['year']))$query->where('audit.year',$filters['year']);if(!empty($filters['department']))$query->where('audit.department',$filters['department']);
  if(!empty($filters['quarter'])){$month=((int)$filters['quarter']-1)*3+1;$query->whereMonth('audit.date','>=',$month)->whereMonth('audit.date','<=',$month+2);}
  if(!empty($filters['completion'])){$complete=function($q){$q->whereIn('audit.status',['Completed','Permanently closed']);if(Schema::hasColumn('audit','completed'))$q->orWhereRaw("UPPER(audit.completed) = 'YES'");};if($filters['completion']==='completed')$query->where($complete);else{$query->where(function($q){$q->whereNull('audit.status')->orWhereNotIn('audit.status',['Completed','Permanently closed']);});if(Schema::hasColumn('audit','completed'))$query->where(function($q){$q->whereNull('audit.completed')->orWhereRaw("UPPER(audit.completed) <> 'YES'");});}}
  if(!empty($filters['q'])){$term='%'.str_replace(['!','%','_'],['!!','!%','!_'],$filters['q']).'%';$query->where(function($q)use($term,$filters){if(preg_match('/^AUD-0*([1-9][0-9]*)$/i',trim($filters['q']),$reference))$q->orWhere('audit.id',$reference[1]);$q->orWhereRaw("audit.aud_id LIKE ? ESCAPE '!'",[$term])->orWhereRaw("departments.departmentname LIKE ? ESCAPE '!'",[$term])->orWhereRaw("audit.focus LIKE ? ESCAPE '!'",[$term])->orWhereRaw("audit.auditors LIKE ? ESCAPE '!'",[$term])->orWhereRaw("audit.contact LIKE ? ESCAPE '!'",[$term]);});}
  return [$query,$filters];
 }
 public function filterStage($query,array $filters){
  if(!empty($filters['status']))return $query->where('audit.status',$filters['status']);
  if(($filters['view']??'')==='history')return $query;
  return $query->where(function($q){$q->whereNull('audit.status')->orWhereNotIn('audit.status',['Completed','Permanently closed']);});
 }
 public function ordered($query,array $filters){$sort=$filters['sort']??'newest';if($sort==='oldest')return $query->orderBy('audit.date')->orderBy('audit.id');if($sort==='reference')return $query->orderBy('audit.id');if($sort==='department')return $query->orderBy('departments.departmentname')->orderByDesc('audit.date')->orderByDesc('audit.id');return $query->orderByDesc('audit.date')->orderByDesc('audit.id');}
 public function closed(Request $request){$request->merge(['status'=>'Permanently closed']);return $this->index($request);}
 public function legacySchedule(Request $request,$year=null){
  $this->access();$filters=$request->only(['q','quarter','completion','year','status','department','rows','sort','period','view']);
  if($year!==null){abort_unless(ctype_digit((string)$year)&&(int)$year>=1900&&(int)$year<=9998,404);$filters['year']=(int)$year;}
  return redirect()->route('audit.workspace',$filters,$request->isMethod('get')?302:303)->header('Cache-Control','private, no-store');
 }
 public function index(Request $request){
  $access=$this->access();if(!$access->browse()&&$request->header('X-Audit-Register')!=='cache')return redirect()->route('audit.mine',$request->only(['q','year','quarter','status','rows']));
  if($request->header('X-Audit-Register')==='cache'){
   abort_unless($this->access()->browse(),403);$localRequest=clone $request;foreach(['q','year','department','status','quarter','completion','page'] as $key)$localRequest->query->remove($key);$localRequest->merge(['view'=>'history']);[$localQuery]=$this->filtered($localRequest);$localRows=$this->ordered($localQuery,[])->limit(5001)->get();
   if($localRows->count()>5000)return response()->json(['available'=>false])->header('Cache-Control','private, no-store');
   return response()->json(['available'=>true,'html'=>view('user.audit.schedule-rows',['audits'=>$localRows,'canScheduleRows'=>$this->access()->schedule(),'scheduleWork'=>app(\App\Services\AuditWorkOverview::class)->summaries($localRows),'scheduleProgress'=>app(\App\Services\AuditChecklistProgress::class)->forSchedules($localRows)])->render()])->header('Cache-Control','private, no-store');
  }
  if(!$request->filled('year')&&$request->input('status')!=='Permanently closed'&&$request->input('period')!=='all'&&$request->input('view')!=='history')$request->merge(['year'=>now()->year]);
  abort_unless($this->access()->browse(),403);[$query,$filters]=$this->filtered($request);$counts=(clone $query)->select('audit.status')->selectRaw('COUNT(*) as total')->groupBy('audit.status')->pluck('total','status')->all();
  $query=$this->filterStage($query,$filters);$audits=$this->ordered($query,$filters)->paginate((int)($filters['rows']??25))->appends($request->query());$departments=DB::table('departments')->orderBy('departmentname')->get();$years=DB::table('audit')->whereNotNull('year')->distinct()->orderByDesc('year')->pluck('year')->push(now()->year)->unique()->sortDesc()->values();$model=$this->model();$historyCount=$this->base()->count();
  $canScheduleRows=$this->access()->schedule();$scheduleProgress=app(\App\Services\AuditChecklistProgress::class)->forSchedules($audits);$scheduleWork=app(\App\Services\AuditWorkOverview::class)->summaries($audits);$data=compact('historyCount','scheduleWork','scheduleProgress','canScheduleRows','audits','departments','years','filters','counts','model');
  return response()->view('user.audit.register',$data)->header('Cache-Control','private, no-store');
 }
 public function export(Request $request){
  if(!$request->filled('year')&&$request->input('status')!=='Permanently closed'&&$request->input('period')!=='all'&&$request->input('view')!=='history')$request->merge(['year'=>now()->year]);
  abort_unless($this->access()->browse(),403);[$query,$filters]=$this->filtered($request);$query=$this->filterStage($query,$filters);$query=$this->ordered($query,$filters);
  return response()->streamDownload(function()use($query){$out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");$safe=function($v){$v=(string)$v;return preg_match('/^[=+@\-\t\r]/',$v)?"'".$v:$v;};$brand=app(\App\Services\ExportBranding::class)->resolve();fputcsv($out,['Company',$safe($brand['name'])]);fputcsv($out,['Company logo',$safe($brand['url']??'')]);fputcsv($out,['Audit ID','Legacy reference','Department','Auditors','Auditees','Start date','End date','Start time','Hours','Quarter','Audit completion','Audit progress (%)','Stage']);$query->chunk(250,function($records)use($out,$safe){$progress=app(\App\Services\AuditChecklistProgress::class)->forSchedules($records);foreach($records as $r)fputcsv($out,array_map($safe,[\App\Services\AuditPresentation::auditReference($r),$r->aud_id,$r->departmentname,$r->auditors,$r->contact,$r->date,$r->enddate,$r->time,$r->budgeted,($quarter=\App\Services\AuditPresentation::quarter($r->date))?'Q'.$quarter:'Not set',\App\Services\AuditPresentation::auditCompleted($r)?'Completed':'Not completed',!empty($progress[$r->id]['available'])?$progress[$r->id]['percentage']:'Not recorded',$r->status]));});fclose($out);},'audit-schedules.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
 }
 private function directories($record=null){
  $departments=app(\App\Services\DepartmentDirectory::class)->forAssignment($record->department ?? null)->orderBy('departmentname')->get();$auditors=DB::table('auditors')->orderBy('auditorsname')->get();$users=\App\User::where('approved',true)->where('is_email_verified',true)->orderBy('name')->get();$standards=app(\App\Services\StandardsRegister::class)->choices($record?array_filter(array_map('trim',explode(',',(string)$record->scope))):[]);$divisions=Schema::hasTable('divisions')?\App\Division::orderBy('name')->get():collect();$areas=Schema::hasTable('areas')?\App\Area::orderBy('name')->get():collect();$checklists=Schema::hasTable('audit_checklist')?DB::table('audit_checklist')->where('is_deleted',false)->orderBy('checklist_name')->get():collect();$coverage=[];foreach(['division'=>'audit_schedule_divisions','area'=>'audit_schedule_areas','checklist'=>'audit_schedule_checklists'] as $key=>$table)$coverage[$key]=$record&&Schema::hasTable($table)?DB::table($table)->where('audit_id',$record->id)->pluck($key.'_id')->all():[];if($record){foreach(['division','area'] as $key){$legacy=$record->{$key.'_id'}??null;if(!$coverage[$key]&&$legacy)$coverage[$key]=[(int)$legacy];}}return compact('departments','auditors','users','standards','divisions','areas','checklists','coverage');
 }
 public function create(){abort_unless($this->access()->schedule(),403);return response()->view('user.audit.schedule-form',$this->directories()+['model'=>$this->model(),'record'=>null])->header('Cache-Control','private, no-store');}
 public function edit($id){abort_unless($this->access()->schedule(),403);$record=DB::table('audit')->where('id',$id)->first();abort_unless($record,404);abort_if(($record->archived??'NO')==='YES',409,'Archived schedules cannot be edited.');abort_unless(in_array($record->status,['Planned','Rejected'],true),409,'Only planned or rejected schedules can be edited.');return response()->view('user.audit.schedule-form',$this->directories($record)+['model'=>$this->model(),'record'=>$record])->header('Cache-Control','private, no-store');}
 public function legacyEdit(Request $request){return $this->edit($request->validate(['val'=>'required|integer|min:1'])['val']);}
 public function legacyUpdate(Request $request){return $this->update($request->validate(['id'=>'required|integer|min:1'])['id'],$request);}
 public function storeLegacy(Request $request){
  // Cached legacy forms send names. Resolve only unambiguous current directory entries.
  abort_unless($this->access()->schedule(),403);
  foreach(['auditors'=>['auditor_ids','auditors','auditorsname'],'contact'=>['contact_ids','users','name']] as $source=>$mapping){
   if(!$request->has($mapping[0])){$ids=[];foreach((array)$request->input($source,[]) as $name){$query=DB::table($mapping[1])->where($mapping[2],trim((string)$name));if($mapping[1]==='users')$query->whereNull('deleted_at')->where('approved',true)->where('is_email_verified',true);$matches=$query->pluck('id');if($matches->count()!==1)throw ValidationException::withMessages([$source=>'Choose current people in the updated audit form.']);$ids[]=$matches->first();}$request->merge([$mapping[0]=>$ids]);}
  }
  if(!$request->filled('_submission_token'))$request->merge(['_submission_token'=>(string)\Illuminate\Support\Str::uuid()]);
  return $this->store($request);
 }
 private function validated(Request $request):array{return app(\App\Services\AuditScheduleValidator::class)->validate($request);}
 private function coverage(Request $request,$department):array{
  $links=[];foreach(['division','area','checklist'] as $key){$request->validate([$key=>'nullable|array|max:100',$key.'.*'=>'required|integer|distinct']);$links[$key]=array_map('intval',(array)$request->input($key,[]));}
  if(!array_filter($links))return $links;
  $divisions=Schema::hasTable('divisions')?\App\Division::where('department_id',$department)->pluck('id')->all():[];
  $areas=Schema::hasTable('areas')?\App\Area::whereIn('division_id',$links['division']?:$divisions)->pluck('id')->all():[];
  if(array_diff($links['division'],$divisions))throw ValidationException::withMessages(['division'=>'Choose divisions belonging to the selected department.']);
  if(array_diff($links['area'],$areas))throw ValidationException::withMessages(['area'=>'Choose areas belonging to the selected department and divisions.']);
  if($links['checklist']){
   $valid=Schema::hasTable('audit_checklist')?DB::table('audit_checklist')->where('is_deleted',false)->where(function($q)use($department,$links,$divisions,$areas){$q->where('department_id',$department)->orWhereIn('division_id',$links['division']?:$divisions)->orWhereIn('area_id',$links['area']?:$areas);})->pluck('id')->all():[];
   if(array_diff($links['checklist'],$valid))throw ValidationException::withMessages(['checklist'=>'Choose current checklists within the selected audit coverage.']);
  }
  foreach(['division'=>'audit_schedule_divisions','area'=>'audit_schedule_areas','checklist'=>'audit_schedule_checklists'] as $key=>$table)abort_if($links[$key]&&!Schema::hasTable($table),503,'Audit coverage storage needs setup.');return $links;
 }
 public function store(Request $request){
  abort_unless($this->access()->schedule(),403);[$data,$contacts,$department]=$this->validated($request);$links=$this->coverage($request,$data['department']);
  $record=DB::transaction(function()use($request,$data,$links){DB::table('modenadisable')->lockForUpdate()->first();abort_unless($this->access()->schedule(),403);$key=hash('sha256','audit.schedule:'.(Auth::guard('admin')->check()?'admin:'.Auth::guard('admin')->id():'user:'.Auth::id()).':'.$request->input('_submission_token'));$fingerprint=hash('sha256',json_encode([$data,$links]));
   if(Schema::hasTable('module_write_requests')){$existing=DB::table('module_write_requests')->where('request_key',$key)->first();if($existing){abort_unless(hash_equals($existing->fingerprint,$fingerprint),409,'This submission key was used with different details. Reload the form.');return (object)['redirect_url'=>$existing->redirect_url,'replayed'=>true];}}
   $record=app(\App\Services\AuditScheduleWriter::class)->create($data+['status'=>'Planned','planned'=>'YES','created_at'=>now(),'updated_at'=>now()],$links);
   if(Schema::hasTable('module_write_requests'))DB::table('module_write_requests')->insert(['request_key'=>$key,'fingerprint'=>$fingerprint,'redirect_url'=>route('audit.record',$record->id),'created_at'=>now(),'updated_at'=>now()]);$this->activity('Scheduled audit '.$record->aud_id);return $record;
  });
  if(!empty($record->replayed))return redirect($record->redirect_url)->with('msg','This audit schedule was already saved.');
  $maildata=(array)$record;$maildata['department']=$department;$maildata['app_url']=rtrim(config('app.url'),'/').'/';$maildata['company']=config('app.name');session(['year'=>$record->year]);
  if(filter_var($record->hod,FILTER_VALIDATE_EMAIL))\App\Services\ModuleMailer::send([$record->hod],new \App\Mail\Addinternalaudit($maildata),'auditmanagement');\App\Services\ModuleMailer::send(array_unique(array_merge(explode(',',$record->email),$contacts)),new \App\Mail\Auditschedule($maildata),'auditmanagement');
  return redirect()->route('audit.record',$record->id)->with('msg','Audit schedule created.');
 }
 public function update($id,Request $request){
  abort_unless($this->access()->schedule(),403);$previous=DB::table('audit')->where('id',$id)->first();abort_unless($previous,404);[$data]=app(\App\Services\AuditScheduleValidator::class)->validate($request,array_filter(array_map('trim',explode(',',(string)$previous->scope))),$previous->department);$links=$this->coverage($request,$data['department']);$request->validate(['_record_version'=>'required|string|max:64']);
  DB::transaction(function()use($id,$data,$request,$links){$record=DB::table('audit')->where('id',$id)->lockForUpdate()->first();abort_unless($record,404);abort_if(($record->archived??'NO')==='YES',409,'Archived schedules cannot be edited.');abort_unless(in_array($record->status,['Planned','Rejected'],true),409,'This schedule is no longer editable.');abort_unless(hash_equals(app(ModuleRecordVersion::class)->token($record),$request->input('_record_version')),409,'This audit changed. Reload the record before saving.');DB::table('audit')->where('id',$id)->update($data+['updated_at'=>now(),'status'=>$record->status==='Rejected'?'Planned':$record->status]);foreach(['division'=>'audit_schedule_divisions','area'=>'audit_schedule_areas','checklist'=>'audit_schedule_checklists'] as $key=>$table){if(Schema::hasTable($table)){DB::table($table)->where('audit_id',$id)->delete();foreach($links[$key] as $value)DB::table($table)->insert(['audit_id'=>$id,$key.'_id'=>$value,'created_at'=>now(),'updated_at'=>now()]);}}$this->activity('Updated audit '.$record->aud_id);});
  return redirect()->route('audit.record',$id)->with('msg','Audit schedule updated.');
 }
 private function activity($text){if(Schema::hasTable('viewactivity'))DB::table('viewactivity')->insert(['name'=>Auth::user()->name,'email'=>Auth::user()->email,'date'=>now()->toDateString(),'time'=>now()->format('H:i:s'),'activity'=>$text,'type'=>Auth::guard('admin')->check()?'admin':'user','created_at'=>now(),'updated_at'=>now()]);}
 public function show($id){$this->access();$record=$this->base()->where('audit.id',$id)->first();abort_unless($record,404);abort_unless($this->access()->record($record),403);$model=$this->model();$workflow=app(AuditWorkflowController::class)->availableActions($record);$evidence=app(\App\Services\AuditChecklistProgress::class)->readiness($id);$scheduleFindingService=app(\App\Services\AuditScheduleFindings::class);$scheduleFindings=$scheduleFindingService->forSchedule($id);$canAddScheduleFinding=$scheduleFindingService->canCreate($record);if(request()->boolean('preview'))return response()->json(['title'=>$record->departmentname?:'Audit schedule','eyebrow'=>'AUDIT DETAILS · '.\App\Services\AuditPresentation::auditReference($record),'view'=>view('user.audit.quick-views.schedule',compact('record','scheduleFindings','canAddScheduleFinding','workflow'))->render()])->header('Cache-Control','private, no-store');return response()->view('user.audit.detail',array_merge(compact('record','model','workflow','evidence','scheduleFindings','canAddScheduleFinding'),app(AuditExecutionController::class)->workspaceData($id)))->header('Cache-Control','private, no-store');}
 public function pdf($id){$this->access();$record=$this->base()->where('audit.id',$id)->first();abort_unless($record,404);abort_unless($this->access()->record($record),403);return \PDF::loadView('user.audit.detail-pdf',compact('record'))->setPaper('a4')->download('audit-'.$record->id.'.pdf');}
 private function overviewParameters(Request $request): array
 {
  $parameters = $request->only(['year', 'q', 'schedule_q', 'period', 'opened_year', 'rating_year']);
  if ((string) ($parameters['year'] ?? '') === (string) now()->year) {
   unset($parameters['year']);
  } elseif (array_key_exists('year', $parameters)) {
   $parameters['year'] = $parameters['year'] ?? '';
  }
  return array_filter($parameters, static function ($value, $key) {
   return $key === 'year' || ($value !== null && $value !== '');
  }, ARRAY_FILTER_USE_BOTH);
 }

 public function redirectAnalysis(Request $request){
  return redirect()->route('audit.analysis', $this->overviewParameters($request));
 }
 public function analysis(Request $request){
  // Analysis is organization-wide; department filters do not apply; finding creation year is optional.
  $parameters = $this->overviewParameters($request);
  if ($request->is('user/audit-management/overview') && array_diff_key($request->query(), $parameters)) {
   return redirect()->route('audit.analysis', $parameters);
  }
  $request=Request::create('/', 'GET', $parameters);
  if(!$request->has('year'))$request->merge(['year'=>now()->year]);
  if(!$request->filled('year'))$request->merge(['period'=>'all']);
  $canScheduleAnalysis=$this->access()->browse();
  $request->validate(['schedule_q'=>'nullable|string|max:190']);$scheduleRequest=clone $request;$scheduleRequest->merge(['q'=>$request->input('schedule_q','')]);
  [$query,$filters]=$this->filtered($scheduleRequest);$filters['q']=$request->input('q','');$filters['schedule_q']=$request->input('schedule_q','');
  $model=$this->model();$stages=[];$scheduledDepartmentCount=0;$charts=[];
  // Findings retain their existing access; never calculate restricted schedule figures.
  if($canScheduleAnalysis){
   $stages=(clone $query)->select('audit.status')->selectRaw('COUNT(*) as total')->groupBy('audit.status')->pluck('total','status')->all();
   $scheduledDepartmentCount=(clone $query)->distinct()->pluck('audit.department')->filter()->count();
   $charts=app(\App\Services\AuditAnalysisCharts::class)->schedules($query);
  }
  $findingRequest=Request::create('/', 'GET', $request->only(['q','opened_year']));
  $ratingYear = $this->ratingYear($request);
  if ($ratingYear !== null) $filters['rating_year'] = $ratingYear;
  $findingAnalysis=app(AuditCatalogController::class)->findingAnalysisData($findingRequest, true, $ratingYear);
  $analysisCharts=array_merge($findingAnalysis['overview']['charts'], $charts);
  return response()->view('user.audit.analysis',compact('model','stages','scheduledDepartmentCount','filters','charts','findingAnalysis','canScheduleAnalysis','analysisCharts'))->header('Cache-Control','private, no-store');
 }
 private function ratingYear(Request $request): ?string
 {
  return $request->input('rating_year') === 'all' ? 'all'
   : ($request->validate(['rating_year' => 'nullable|integer|between:1900,9998'])['rating_year'] ?? null);
 }

 public function overviewRating(Request $request)
 {
  $this->access();
  $ratingYear = $this->ratingYear($request);
  $findingRequest = Request::create('/', 'GET', [
   'q' => $request->query('q'),
   'opened_year' => $ratingYear === 'all' ? null : ($ratingYear ?? $request->query('opened_year')),
  ]);
  $catalog = app(AuditCatalogController::class);
  [$query, $findingFilters] = $catalog->findingBase($findingRequest);
  $overview = app(\App\Services\AuditAnalysisCharts::class)->ratingSummary(
   $catalog->findingView($query, 'all'), $findingFilters['opened_year'] ?? null
  );
  return response()->json([
   'html' => view('user.audit.shared.rating-totals', compact('overview', 'findingFilters'))->render(),
   'chart' => $overview['ratingChart'],
   'year' => $overview['ratingOpenedYear'],
  ])->header('Cache-Control', 'private, no-store');
 }

 public function assist(Request $request){$this->access();$data=$request->validate(['question'=>'required|string|max:1500','draft'=>'nullable|string|max:4000']);$checks=['Confirm the department, audit purpose and applicable standards.','Use current eligible auditors and include the people responsible for the audited process.','Check dates, available audit hours, independence and potential scheduling conflicts.','Define the documents, records and samples that will support each conclusion.','Record findings separately from approvals; verify corrective action effectiveness before closure.'];
  if(ModuleAiProvider::available()){$service=app(\App\Services\MishalService::class);$answer=$service->answer(mb_substr('Review this audit draft. '.$data['question'].' '.($data['draft']??''),0,2000),$service->context());return response()->json($answer)->header('Cache-Control','private, no-store');}
  return response()->json(['answer'=>'Audit planning checklist. Review these points against the actual scope and evidence.','checks'=>$checks,'mode'=>'guided'])->header('Cache-Control','private, no-store');
 }
}
