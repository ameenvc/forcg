<?php
namespace App\Http\Controllers;

use App\AuditChecklist;
use App\Issue;
use App\Services\AuditModuleAccess;
use App\Services\ModuleRecordVersion;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

/** Dedicated, server-paginated Audit findings and checklist workspaces. */
class AuditCatalogController extends Controller
{
    public function __construct(){ $this->middleware(['auth:web,admin','mfa']); }
    private function model(){app(AuditModuleAccess::class)->enabled();return DB::table('modenadisable')->first();}
    private function directory($table){return Schema::hasTable($table)&&DB::table($table)->where('email',Auth::user()->email)->exists();}
    private function auditor(){return Auth::guard('admin')->check()||$this->directory('auditors');}
    private function findingAuthor(){return app(\App\Services\AuditScheduleFindings::class)->canAuthor();}
    private function reviewer(){return app(\App\Services\AuditFindingActions::class)->reviewer();}
    private function page($name,array $data){return response()->view('user.audit.'.$name,$data+['auditCatalogNotice'=>true])->header('Cache-Control','private, no-store');}
    private function search($query,$term,array $columns){
        $auditReference=in_array('audit.aud_id',$columns,true)&&preg_match('/^AUD-0*([1-9][0-9]*)$/i',trim((string)$term),$reference)?$reference[1]:null;
        $term='%'.str_replace(['!','%','_'],['!!','!%','!_'],$term).'%';
        return $query->where(function($q)use($term,$columns,$auditReference){if($auditReference)$q->orWhere('audit.id',$auditReference);foreach($columns as $column)$q->orWhereRaw($column." LIKE ? ESCAPE '!'",[$term]);});
    }
    public function findingBase(Request $request,$legacyType=null){
        $filters=$request->validate(['q'=>'nullable|string|max:190','department'=>'nullable|integer|exists:departments,id','finding_type'=>'nullable|integer|exists:types,order','owner'=>'nullable|string|max:255','stage'=>'nullable|string|max:120','implementation'=>'nullable|in:0,25,50,75,100,unreported','due'=>'nullable|in:overdue,today,upcoming,unset','opened_year'=>'nullable|integer|between:1900,9998','view'=>'nullable|in:open,overdue,awaiting,review,closure,closed,all,archived','rows'=>'nullable|in:10,25,50,100','sort'=>'nullable|in:newest,due,oldest']);
        if(!$request->filled('view'))$filters['view']=['due'=>'overdue','awaiting'=>'awaiting','proposed'=>'review','closure'=>'closure'][$legacyType]??'open';
        if(($filters['view']??null)==='archived')abort_unless(app(\App\Services\AuditFindingActions::class)->mayArchive()&&!$request->attributes->get('audit_personal'),403);
        if($legacyType&&!in_array($legacyType,['due','awaiting','proposed','closure'],true)){
            $order=DB::table('types')->where('name',$legacyType)->value('order');if($order!==null)$filters['finding_type']=$order;else abort(404);
        }
        $query=Issue::query()->where('category','Internal Audit');
        if($request->attributes->get('audit_personal')){
            // Compare complete comma-delimited addresses, never a partial email match.
            $email=str_replace(['!','%','_'],['!!','!%','!_'],Auth::user()->email);
            $expression=DB::connection()->getDriverName()==='sqlite'?"(',' || REPLACE(responsibility, ' ', '') || ',')":"CONCAT(',', REPLACE(responsibility, ' ', ''), ',')";
            $query->whereRaw($expression." LIKE ? ESCAPE '!'",['%,'.$email.',%']);
            $query->where('status','open');
        }
        if($request->filled('closed_year')){$request->validate(['closed_year'=>'integer|between:1900,9998']);$query->whereYear('closed',$request->closed_year);$filters['closed_year']=$request->closed_year;}

        if(!empty($filters['opened_year']))$query->whereYear('created_at',$filters['opened_year']);
        if(!empty($filters['department']))$query->where('department',$filters['department']);
        if(isset($filters['finding_type']))$query->where('type',$filters['finding_type']);
        if(!empty($filters['stage']))$query->where('processstage',$filters['stage']);
        if(isset($filters['implementation'])){ $progressValues=['0'=>'Not Started-0%','25'=>'Progress-25%','50'=>'Partially Completed-50%','75'=>'Mostly Completed-75%','100'=>'Completed-100%'];if($filters['implementation']==='unreported')$query->where(function($q){$q->whereNull('impl_status')->orWhere('impl_status','');});else $query->where('impl_status',$progressValues[$filters['implementation']]); }
        if(!empty($filters['due'])){if($filters['due']==='unset')$query->whereNull('duedate');elseif($filters['due']==='today')$query->whereDate('duedate',now()->toDateString());elseif($filters['due']==='upcoming')$query->where('duedate','>',now()->toDateString());else $query->where('status','open')->where('duedate','<',now()->toDateString());}
        if(!empty($filters['owner'])){if($filters['owner']==='unassigned')$query->where(function($q){$q->whereNull('responsibility')->orWhereRaw("TRIM(responsibility) = ''");});else{$owner=str_replace(['!','%','_'],['!!','!%','!_'],$filters['owner']);$expression=DB::connection()->getDriverName()==='sqlite'?"(',' || REPLACE(responsibility, ' ', '') || ',')":"CONCAT(',', REPLACE(responsibility, ' ', ''), ',')";$query->whereRaw($expression." LIKE ? ESCAPE '!'",['%,'.$owner.',%']);}}
        if(isset($filters['q'])&&$filters['q']!==''){
            $term='%'.str_replace(['!','%','_'],['!!','!%','!_'],$filters['q']).'%';$query->where(function($q)use($term,$filters){if(preg_match('/^NCR-0*([1-9][0-9]*)$/i',trim($filters['q']),$reference))$q->orWhere('id',$reference[1]);foreach(['issueid','title','observation','responsibility'] as $column)$q->orWhereRaw($column." LIKE ? ESCAPE '!'",[$term]);$q->orWhereHas('responsible',function($person)use($term){$person->whereRaw("name LIKE ? ESCAPE '!'",[$term]);});$q->orWhereHas('dept',function($department)use($term){$department->whereRaw("departmentname LIKE ? ESCAPE '!'",[$term]);});});
        }
        return [$query,$filters];
    }
    public function findingView($query,$view){
        if(Schema::hasColumn('issues','audit_archived_at')){
            if($view==='archived')return $query->whereNotNull('audit_archived_at');
            $query->whereNull('audit_archived_at');
        }
        if($view==='closed')return $query->whereIn('status',['closed','closed after due']);
        if($view!=='all')$query->where('status','open');
        if($view==='overdue')$query->whereNotNull('duedate')->where('duedate','<',now()->toDateString());
        if($view==='awaiting')$query->whereIn('processstage',['Approved','Awaiting actions']);
        if($view==='review')$query->where('processstage','Actions Proposed');
        if($view==='closure')$query->where(function($q){$q->where('processstage','Actions Completed')->where('impl_status','Completed-100%');});
        return $query;
    }
    public function findingOrder($query,$filters){
        if(($filters['sort']??'')==='due')return $query->orderByRaw('CASE WHEN duedate IS NULL THEN 1 ELSE 0 END')->orderBy('duedate')->orderByDesc('id');
        return $query->orderBy('id',($filters['sort']??'')==='oldest'?'asc':'desc');
    }
    private function names($records, &$badgeIds = null){
        $emails=[];foreach($records as $r)$emails=array_merge($emails,array_filter(array_map('trim',explode(',',(string)$r->responsibility))));
        $employees = User::whereIn('email', array_unique($emails))->get(['id', 'email', 'name']);
        $badgeIds = $employees->groupBy('email')->filter(fn ($accounts) => $accounts->count() === 1)
            ->map(fn ($accounts) => $accounts->first()->id);
        return $employees->pluck('name', 'email');
    }
    public function auditorShow(Request $request,$id){
        $model=$this->model();$auditor=\App\Auditor::findOrFail($id);$files=DB::table('multiple')->where('id',$id)->get();$auditorStats=app(\App\Services\AuditorActivity::class)->forAuditors(collect([$auditor]))[$id];
        if($request->boolean('preview'))return response()->json(['title'=>$auditor->auditorsname,'eyebrow'=>'AUDITOR DETAILS','view'=>view('user.audit.quick-views.auditor',compact('auditor','files','auditorStats'))->render()])->header('Cache-Control','private, no-store');
        return $this->page('auditor-detail',compact('model','auditor','files','auditorStats'));
    }
    public function checklistRecord(Request $request,$id){
        $model=$this->model();$record=\App\AuditChecklistNewRecord::findOrFail($id);
        $audit=DB::table('audit')->where('id',$record->audit_schedule_id)->first();abort_unless($audit,404);
        abort_unless(app(AuditModuleAccess::class)->record($audit),403);
        $canEdit=(Auth::guard('admin')->check()||Gate::allows('audit-checklist-records-edit'))&&($audit->archived??'NO')!=='YES'&&$audit->status==='Accepted';
        // Old record links and quick views must reach the same answer form as Start/Continue.
        if($canEdit&&!$request->boolean('preview')&&!$request->boolean('read_only'))return app(AuditExecutionController::class)->edit($request,$id);
        $readOnlyReason=($audit->archived??'NO')==='YES'?'This audit is archived. Its answers are read-only.':($audit->status!=='Accepted'?'This audit is '.$audit->status.'. Answer entry is available after the schedule is accepted and before it is completed.':'Your account can view this checklist but does not have checklist-answer editing permission. Ask the audit coordinator to check your access.');
        $checklist=AuditChecklist::findOrFail($record->checklist_id);
        $filters=$request->validate(['q'=>'nullable|string|max:190','answer'=>'nullable|in:all,answered,pending','rows'=>'nullable|in:10,25,50,100']);
        // A checklist template is reused across audits. Always scope answers to this execution.
        $base=DB::table('audit_checklist_new_record_details')->where('audit_checklist_id_year',$record->audit_checklist_id_year)->where('is_deleted',0);
        if(!$record->audit_checklist_id_year)$base->whereRaw('1 = 0');
        $total=(clone $base)->count();$answered=(clone $base)->whereNotNull('conformance_id')->count();
        $query=clone $base;if(($filters['answer']??'')==='pending')$query->whereNull('conformance_id');if(($filters['answer']??'')==='answered')$query->whereNotNull('conformance_id');
        if(!empty($filters['q']))$this->search($query,$filters['q'],['title_name','pointsname','purpose','items_verified','items_verified_records','remarks']);
        $points=$query->orderBy('title_name')->orderBy('id')->paginate((int)($filters['rows']??25))->appends($request->query());
        $files=DB::table('audit_checklist_new_record_file_details')->whereIn('record_details_id',$points->pluck('id'))->get()->groupBy('record_details_id');
        $conformances=DB::table('audit_checklist_conformances')->pluck('stage','id');
        if($request->boolean('preview'))return response()->json(['title'=>$checklist->checklist_name,'eyebrow'=>'CHECKLIST RECORD · '.$record->audit_checklist_id,'view'=>view('user.audit.quick-views.record',compact('record','audit','total','answered'))->render()])->header('Cache-Control','private, no-store');
        return $this->page('checklist-record-detail',compact('model','record','audit','checklist','filters','total','answered','points','files','conformances','canEdit','readOnlyReason'));
    }
    public function findingAnalysis(Request $request){
        $this->model();
        $parameters=$request->only(['q','opened_year']);
        return redirect()->route('audit.analysis',$parameters);
    }
    public function findingAnalysisData(Request $request, bool $withOverview = false, ?string $ratingYear = null):array{
        $this->model();[$base,$filters]=$this->findingBase($request);$counts=[];
        foreach(['open','overdue','review','closure','closed','all'] as $view)$counts[$view]=$view==='archived'&&!Schema::hasColumn('issues','audit_archived_at')?0:$this->findingView(clone $base,$view)->count();
        $summary=(clone $base)->select('department')->selectRaw('COUNT(*) as total')->selectRaw("SUM(CASE WHEN status='open' THEN 1 ELSE 0 END) as open_count")->selectRaw("SUM(CASE WHEN status IN ('closed','closed after due') THEN 1 ELSE 0 END) as closed_count")->groupBy('department')->get();
        $departments=DB::table('departments')->orderBy('departmentname')->get();$departmentNames=$departments->pluck('departmentname','id');
        $overview = $withOverview ? [] : null;
        $chartQuery = $withOverview ? $this->findingView(clone $base, 'all') : $base;
        $ratingOpenedYear = $ratingYear === 'all' ? null : ($ratingYear ?? ($filters['opened_year'] ?? null));
        $ratingQuery = $chartQuery;
        if ($withOverview && $ratingOpenedYear != ($filters['opened_year'] ?? null)) {
            $ratingRequest = Request::create('/', 'GET', array_filter(['q' => $filters['q'] ?? null, 'opened_year' => $ratingOpenedYear], static fn ($value) => $value !== null && $value !== ''));
            [$ratingBase] = $this->findingBase($ratingRequest);
            $ratingQuery = $this->findingView($ratingBase, 'all');
        }
        $charts = app(\App\Services\AuditAnalysisCharts::class)->findings($chartQuery, $overview, $ratingQuery, $ratingOpenedYear);
        if ($overview !== null) {
            $allYearsQuery = $chartQuery;
            if (!empty($filters['opened_year'])) {
                $allYearsRequest = clone $request;
                $allYearsRequest->query->remove('opened_year');
                [$allYearsBase] = $this->findingBase($allYearsRequest);
                $allYearsQuery = $this->findingView($allYearsBase, 'all');
            }
            $overview['backlogYears'] = (clone $allYearsQuery)->whereNotNull('created_at')
                ->selectRaw('SUBSTR(created_at, 1, 4) as creation_year')->distinct()->pluck('creation_year')->all();
            $personalRequest = clone $request;
            $personalRequest->attributes->set('audit_personal', true);
            [$personalBase] = $this->findingBase($personalRequest);
            foreach (['open', 'overdue', 'review', 'closure'] as $view) {
                $overview['myWork'][$view] = $this->findingView(clone $personalBase, $view)->count();
            }
            $overview['repeatFindings'] = app(\App\Services\OverviewExceptions::class)->auditRepeats($chartQuery, $departmentNames);
            $overview['people'] = $this->names(array_column($overview['attention'], 'record'));
            $overview['actions'] = app(\App\Services\AuditFindingActions::class)->forRegister();
        }
        return compact('filters','counts','summary','departments','departmentNames','charts','overview');
    }
    public function myFindings(Request $request){$request->attributes->set('audit_personal',true);return $this->findings($request);}
    public function closedFindings(Request $request,$year=null){$request->merge(['view'=>'closed']);if($year!==null){abort_unless(ctype_digit((string)$year)&&$year>=1900&&$year<=9998,404);$request->merge(['closed_year'=>$year]);}return $this->findings($request);}
    public function findings(Request $request,$type=null){
        $model=$this->model();
        if($request->header('X-Audit-Register')==='cache'){
            $localRequest=clone $request;foreach(['q','department','finding_type','owner','stage','implementation','due','view','page'] as $key)$localRequest->query->remove($key);$localRequest->merge(['view'=>'all']);
            [$localBase]=$this->findingBase($localRequest);$localRows=$this->findingView($localBase,'all')->with(['dept','typ'])->orderByDesc('id')->limit(5001)->get();
            if($localRows->count()>5000)return response()->json(['available'=>false])->header('Cache-Control','private, no-store');
            $findingPolicy=app(\App\Services\AuditFindingActions::class)->forRegister();return response()->json(['available'=>true,'html'=>view('user.audit.finding-rows',['findings'=>$localRows,'people'=>$this->names($localRows, $badgeIds),'badgeIds'=>$badgeIds,'findingPolicy'=>$findingPolicy])->render()])->header('Cache-Control','private, no-store');
        }
        [$base,$filters]=$this->findingBase($request,$type);$counts=[];foreach(['open','overdue','awaiting','review','closure','closed','all','archived'] as $view)$counts[$view]=$view==='archived'&&!Schema::hasColumn('issues','audit_archived_at')?0:$this->findingView(clone $base,$view)->count();
        $findings=$this->findingOrder($this->findingView(clone $base,$filters['view']),$filters)->with(['dept','typ'])->paginate((int)($filters['rows']??25))->appends($request->query());
        $personal=(bool)$request->attributes->get('audit_personal');$listUrl=$personal?url('/user/actionsystem/openissue'):route('action.viewlist');$people=$this->names($findings, $badgeIds);$departments=DB::table('departments')->orderBy('departmentname')->get();$types=DB::table('types')->orderBy('name')->get();$canAdd=$this->findingAuthor();$canReview=$this->reviewer();
        $filterOwners=User::whereIn('email',Issue::where('category','Internal Audit')->pluck('responsibility')->flatMap(function($value){return array_filter(array_map('trim',explode(',',(string)$value)));})->unique())->orderBy('name')->pluck('name','email');$filterStages=Issue::where('category','Internal Audit')->whereNotNull('processstage')->where('processstage','!=','')->distinct()->orderBy('processstage')->pluck('processstage');
        $findingPolicy=app(\App\Services\AuditFindingActions::class)->forRegister();
        $data=compact('findingPolicy','filterOwners','filterStages','personal','listUrl','model','filters','counts','findings','people','badgeIds','departments','types','canAdd','canReview');
        if($request->header('X-Audit-Register')==='findings')return response()->json(['html'=>view('user.audit.findings-panel',$data)->render()])->header('Cache-Control','private, no-store');
        return $this->page('findings',$data);
    }
    public function findingCreate(Request $request){
        $model=$this->model();abort_unless($this->findingAuthor(),403);$filters=$request->validate(['q'=>'nullable|string|max:190']);$query=DB::table('audit')->whereNotIn('audit.status',['Permanently closed','Closed','closed'])->leftJoin('departments','departments.id','=','audit.department')->select('audit.*','departments.departmentname');if(Schema::hasColumn('audit','archived'))$query->where(function($q){$q->whereNull('audit.archived')->orWhere('audit.archived','!=','YES');});if(isset($filters['q'])&&$filters['q']!=='')$this->search($query,$filters['q'],['audit.aud_id','departments.departmentname']);$access=app(\App\Services\AuditScheduleFindings::class);$audits=$query->orderByDesc('audit.date')->limit(200)->get()->filter(function($record)use($access){return $access->canCreate($record);})->values();return $this->page('finding-create',compact('model','filters','audits'));
    }
    public function findingShow(Request $request,$id){
        $model=$this->model();$finding=Issue::with(['dept','typ','issueFiles','actionFiles'])->where('category','Internal Audit')->findOrFail($id);$people=$this->names([$finding], $badgeIds);$canReview=$this->reviewer();
        if($request->boolean('preview'))return response()->json(['title'=>$finding->title?:'Audit finding','eyebrow'=>'FINDING DETAILS · '.($finding->audit_reference?:'#'.$finding->id),'view'=>view('user.audit.quick-views.finding',compact('finding','people','badgeIds'))->render()])->header('Cache-Control','private, no-store');
        return $this->page('finding-detail',compact('model','finding','people','badgeIds','canReview'));
    }
    public function findingsExport(Request $request){
        $this->model();[$query,$filters]=$this->findingBase($request);$query=$this->findingOrder($this->findingView($query,$filters['view']),$filters);$departments=DB::table('departments')->pluck('departmentname','id');$types=DB::table('types')->pluck('name','order');
        return $this->csv('audit-findings.csv',['Reference','Finding','Department','Type','Responsible emails','Due date','Stage','Action status','Record status'],function()use($query,$departments,$types){foreach($query->cursor() as $f)yield [$f->issueid,$f->title,$departments[$f->department]??'',$types[$f->type]??'',$f->responsibility,$f->duedate,$f->processstage,$f->impl_status,$f->status];});
    }
    public function findingFiles(Request $request,$id){$this->model();$finding=Issue::where('category','Internal Audit')->findOrFail($id);$policy=app(\App\Services\AuditFindingActions::class);$policy->authorize($finding,'evidence');$files=app(\App\Services\AuditFindingEvidence::class);$files->validate($request,$policy->reviewer());if(!$request->hasFile('finding_files')&&!$request->hasFile('action_files'))throw ValidationException::withMessages(['action_files'=>'Choose at least one evidence file.']);$stored=[];try{DB::transaction(function()use($request,$id,$files,&$stored){$finding=Issue::where('id',$id)->lockForUpdate()->firstOrFail();app(\App\Services\AuditFindingActions::class)->authorize($finding,'evidence');$files->store($request,$id,$stored);$finding->touch();});}catch(\Throwable $e){$files->cleanup($stored);throw $e;}return redirect()->route('user.actionsystem.detailopen',$id)->with('msg','Evidence attached.');}
    public function libraryBase(Request $request){
        $filters=$request->validate(['q'=>'nullable|string|max:190','department'=>'nullable|integer|exists:departments,id','level'=>'nullable|in:department,division,area','state'=>'nullable|in:approved,review,improve,removal','rows'=>'nullable|in:10,25,50,100']);
        $query=AuditChecklist::query()->where(function($q){$q->where('is_deleted',false)->orWhereNull('is_deleted');});
        if(isset($filters['q'])&&$filters['q']!=='')$this->search($query,$filters['q'],['checklist_name']);
        if(!empty($filters['department'])){$department=$filters['department'];$query->where(function($q)use($department){$q->where('department_id',$department)->orWhereHas('divisiondetails',function($d)use($department){$d->where('department_id',$department);})->orWhereHas('areadetails.division',function($d)use($department){$d->where('department_id',$department);});});}
        if(!empty($filters['level']))$query->whereNotNull($filters['level'].'_id');
        return [$query,$filters];
    }
    public function libraryState($query,$state){
        if($state==='removal')return $query->where('delete_status','yes');
        if($state)$query->where('status',['approved'=>'Approved','review'=>'Awaiting Approval','improve'=>'Need Improvement'][$state]);return $query;
    }
    public function library(Request $request){
        $model=$this->model();[$base,$filters]=$this->libraryBase($request);$counts=['all'=>(clone $base)->count()];foreach(['approved','review','improve','removal'] as $state)$counts[$state]=$this->libraryState(clone $base,$state)->count();
        $query=$this->libraryState(clone $base,$filters['state']??null);$checklists=$query->with(['departmentdetails','divisiondetails.department','areadetails.division.department'])->withCount(['questions','records','records as pending_records_count'=>function($q){$q->where('record_status','Pending');}])->orderByDesc('id')->paginate((int)($filters['rows']??25))->appends($request->query());
        $departments=DB::table('departments')->orderBy('departmentname')->get();$canAdd=$this->auditor();$canApprove=Auth::guard('admin')->check()||($canAdd&&Gate::allows('audit-checklist-records-approve'));$usageCounts=app(\App\Services\AuditWorkOverview::class)->usageCounts($checklists->pluck('id')->all());
        return $this->page('checklist-library',compact('model','filters','counts','checklists','departments','canAdd','canApprove','usageCounts'));
    }
    private function checklist($id){return AuditChecklist::where(function($q){$q->where('is_deleted',false)->orWhereNull('is_deleted');})->with(['departmentdetails','divisiondetails.department','areadetails.division.department'])->findOrFail($id);}
    public function checklistShow(Request $request,$id){
        $model=$this->model();$checklist=$this->checklist($id);$filters=$request->validate(['q'=>'nullable|string|max:190','rows'=>'nullable|in:10,25,50,100']);
        $query=DB::table('audit_checklist_points')->leftJoin('audit_checklist_titles','audit_checklist_titles.id','=','audit_checklist_points.checklist_title_id')->where('audit_checklist_points.checklist_id',$id)->select('audit_checklist_points.*','audit_checklist_titles.title as section_title');
        if(isset($filters['q'])&&$filters['q']!=='')$this->search($query,$filters['q'],['audit_checklist_points.points','audit_checklist_points.purpose','audit_checklist_points.items_verified']);
        $questions=$query->orderBy('audit_checklist_points.checklist_title_id')->orderBy('audit_checklist_points.id')->paginate((int)($filters['rows']??25))->appends($request->query());
        $totals=['sections'=>DB::table('audit_checklist_titles')->where('checklist_id',$id)->count(),'questions'=>$checklist->questions()->count(),'records'=>$checklist->records()->count(),'pending'=>$checklist->records()->where('record_status','Pending')->count()];$canEdit=$this->auditor()&&($checklist->delete_status??'no')!=='yes';$canApprove=Auth::guard('admin')->check()||($this->auditor()&&Gate::allows('audit-checklist-records-approve'));
        if($request->boolean('preview'))return response()->json(['title'=>$checklist->checklist_name,'eyebrow'=>'CHECKLIST DETAILS · #'.$checklist->id,'view'=>view('user.audit.quick-views.checklist',compact('checklist','totals'))->render()])->header('Cache-Control','private, no-store');
        $usedAudits=app(\App\Services\AuditWorkOverview::class)->usedAudits($id);$usedAuditWork=app(\App\Services\AuditWorkOverview::class)->summaries($usedAudits);return $this->page('checklist-detail',compact('model','checklist','questions','filters','totals','canEdit','canApprove','usedAudits','usedAuditWork'));
    }
    public function checklistCreate(){
        $model=$this->model();abort_unless($this->auditor(),403);$departments=DB::table('departments')->where('is_active',true)->orderBy('departmentname')->get();$divisions=\App\Division::orderBy('name')->get();$areas=\App\Area::orderBy('name')->get();return $this->page('checklist-create',compact('model','departments','divisions','areas'));
    }
    public function checklistStore(Request $request){
        $this->model();abort_unless($this->auditor(),403);$data=$request->validate(['checklist_name'=>'required|string|max:255','department'=>['required','integer',Rule::exists('departments','id')->where('is_active',true)],'coverage_division'=>'nullable|integer|exists:divisions,id','coverage_area'=>'nullable|integer|exists:areas,id']);
        if(!empty($data['coverage_division'])&&!\App\Division::where('id',$data['coverage_division'])->where('department_id',$data['department'])->exists())throw ValidationException::withMessages(['coverage_division'=>'Choose a division belonging to this department.']);
        if(!empty($data['coverage_area'])&&(empty($data['coverage_division'])||!\App\Area::where('id',$data['coverage_area'])->where('division_id',$data['coverage_division'])->exists()))throw ValidationException::withMessages(['coverage_area'=>'Choose an area belonging to the selected division.']);
        $scope=['department_id'=>empty($data['coverage_division'])?$data['department']:null,'division_id'=>empty($data['coverage_area'])?($data['coverage_division']??null):null,'area_id'=>$data['coverage_area']??null];$actor=User::where('email',Auth::user()->email)->value('id');abort_unless($actor,422,'Link this administrator to a user account before creating a checklist.');
        $checklist=DB::transaction(function()use($data,$scope,$actor){DB::table('departments')->where('id',$data['department'])->lockForUpdate()->first();$existing=AuditChecklist::where($scope)->where('checklist_name',trim($data['checklist_name']))->where(function($q){$q->where('is_deleted',false)->orWhereNull('is_deleted');})->first();if($existing)throw ValidationException::withMessages(['checklist_name'=>'This checklist name already exists in the selected scope.']);return AuditChecklist::create($scope+['checklist_name'=>trim($data['checklist_name']),'count'=>(int)AuditChecklist::where($scope)->max(DB::raw('CAST(count AS DECIMAL(20,0))'))+1,'added_by_user_id'=>$actor,'status'=>'Awaiting Approval','is_deleted'=>false,'delete_status'=>'no']);});
        return redirect()->route('audit.checklist.detail',$checklist->id)->with('msg','Checklist created and awaiting approval. Add its sections and questions before approval.');
    }
    public function checklistRecords(Request $request,$id){
        $model=$this->model();$checklist=$this->checklist($id);$filters=$request->validate(['state'=>'nullable|in:Pending,Completed','q'=>'nullable|string|max:190','rows'=>'nullable|in:10,25,50,100']);$query=$checklist->records()->getQuery()->leftJoin('audit','audit.id','=','audit_checklist_new_records.audit_schedule_id')->select('audit_checklist_new_records.*','audit.aud_id','audit.auditors','audit.date as audit_date');
        if(!empty($filters['state']))$query->where('record_status',$filters['state']);if(isset($filters['q'])&&$filters['q']!=='')$this->search($query,$filters['q'],['audit.aud_id','audit_checklist_new_records.audit_checklist_id']);
        $records=$query->orderByDesc('audit_checklist_new_records.id')->paginate((int)($filters['rows']??25))->appends($request->query());$progress=app(\App\Services\AuditChecklistProgress::class)->forRecords($records);$records->getCollection()->transform(function($row)use($progress){$row->answer_progress=$progress[$row->id];return $row;});$canCreate=$this->auditor()&&$checklist->status==='Approved'&&$checklist->delete_status!=='yes';$eligibleAudits=$canCreate?$this->eligibleAudits($checklist):collect();return $this->page('checklist-records',compact('model','checklist','records','filters','canCreate','eligibleAudits'));
    }
    public function checkpointImport(Request $request,$id){
        $model=$this->model();$checklist=$this->checklist($id);$this->checklistPermission($checklist,'rename');
        return $this->page('checkpoint-import',compact('model','checklist'));
    }
    public function checkpointPreview(Request $request,$id){
        $model=$this->model();$checklist=$this->checklist($id);$this->checklistPermission($checklist,'rename');
        $data=$request->validate(['document'=>'nullable|required_without:source_text|file|max:10240|mimes:pdf,doc,docx,xls,xlsx','source_text'=>'nullable|required_without:document|string|max:100000','mode'=>'required|in:direct,ai','instructions'=>'nullable|string|max:2000']);
        if($request->hasFile('document')&&!empty($data['source_text']))throw ValidationException::withMessages(['source_text'=>'Choose a document or paste text, rather than both. Use AI focus for additional instructions.']);
        $service=app(\App\Services\AuditCheckpointImport::class);$source=$request->hasFile('document')?$service->extract($request->file('document')):['text'=>$data['source_text'],'rows'=>null];
        $rows=$service->propose($source,$data['mode'],$data['instructions']??'');$token=(string)\Illuminate\Support\Str::uuid();$version=$this->checklistVersion($checklist);
        $pending=array_filter($request->session()->get('audit_checkpoint_import',[]),function($item){return $item['expires']>=time();});while(count($pending)>=5)array_shift($pending);
        $pending[$token]=['checklist_id'=>(int)$id,'actor'=>Auth::user()->email,'version'=>$version,'expires'=>time()+1800,'count'=>count($rows),'rows'=>$rows,'mode'=>$data['mode']];$request->session()->put('audit_checkpoint_import',$pending);
        return redirect()->route('audit.checkpoint.review',[$id,$token]);
    }
    public function checkpointImportReview(Request $request,$id,$token){
        $model=$this->model();$checklist=$this->checklist($id);$this->checklistPermission($checklist,'rename');$draft=$request->session()->get('audit_checkpoint_import.'.$token);abort_unless($draft&&$draft['checklist_id']===(int)$id&&$draft['actor']===Auth::user()->email&&$draft['expires']>=time(),419,'This import preview expired. Upload the document again.');
        $rows=$draft['rows'];$old=$request->session()->getOldInput('rows',[]);foreach($rows as $index=>&$row)foreach($row as $field=>&$value)if(isset($old[$index][$field])&&is_string($old[$index][$field]))$value=mb_substr($old[$index][$field],0,$field==='section'?225:6000);unset($row,$value);$mode=$draft['mode'];
        return $this->page('checkpoint-import-preview',compact('model','checklist','rows','token','mode'));
    }
    public function checkpointImportApply(Request $request,$id){
        $this->model();$data=$request->validate(['token'=>'required|uuid','row_count'=>'required|integer|between:1,100','rows'=>'required|array|min:1|max:100','selected'=>'required|array|min:1|max:100','selected.*'=>'required|integer|min:0|max:99|distinct']);
        $draft=$request->session()->get('audit_checkpoint_import.'.$data['token']);abort_unless($draft&&$draft['checklist_id']===(int)$id&&$draft['actor']===Auth::user()->email&&$draft['expires']>=time(),419,'This import preview expired. Upload the document again.');
        if(count($data['rows'])!==$draft['count']||(int)$data['row_count']!==$draft['count'])throw ValidationException::withMessages(['rows'=>'Not every preview row was submitted. No checkpoints were added.']);
        $selected=[];foreach($data['selected'] as $index){if(!array_key_exists($index,$data['rows']))throw ValidationException::withMessages(['selected'=>'Choose only checkpoints from this preview.']);$selected[$index]=$data['rows'][$index];}$rows=app(\App\Services\AuditCheckpointImport::class)->validateRows($selected);$added=0;$skipped=0;
        DB::transaction(function()use($id,$rows,$draft,&$added,&$skipped){
            $checklist=AuditChecklist::where('id',$id)->where(function($q){$q->where('is_deleted',false)->orWhereNull('is_deleted');})->lockForUpdate()->firstOrFail();$this->checklistPermission($checklist,'rename');abort_unless(hash_equals($this->checklistVersion($checklist),$draft['version']),409,'This checklist changed after preview. Start a new import to review the latest version.');
            $pointScope=[];foreach(['department_id','division_id','area_id'] as $column)if(Schema::hasColumn('audit_checklist_points',$column))$pointScope[$column]=$checklist->$column;
            $existing=$checklist->questions()->pluck('points')->map(function($value){return mb_strtolower(preg_replace('/\s+/u',' ',trim($value)));})->flip()->all();$sections=DB::table('audit_checklist_titles')->where('checklist_id',$id)->pluck('id','title')->all();
            foreach($rows as $row){$key=mb_strtolower(preg_replace('/\s+/u',' ',trim($row['points'])));if(isset($existing[$key])){$skipped++;continue;}$existing[$key]=true;
                if(!isset($sections[$row['section']]))$sections[$row['section']]=DB::table('audit_checklist_titles')->insertGetId(['checklist_id'=>$id,'title'=>$row['section'],'department_id'=>$checklist->department_id,'division_id'=>$checklist->division_id,'area_id'=>$checklist->area_id,'created_at'=>now(),'updated_at'=>now()]);
                DB::table('audit_checklist_points')->insert($pointScope+['checklist_id'=>$id,'checklist_title_id'=>$sections[$row['section']],'points'=>$row['points'],'purpose'=>$row['purpose'],'items_verified'=>$row['items_verified'],'created_at'=>now(),'updated_at'=>now()]);$added++;
            }
            if($added){$checklist->status='Awaiting Approval';$checklist->approved_by_user_id=null;$checklist->approved_date=null;$actor=User::where('email',Auth::user()->email)->value('id');abort_unless($actor,422,'Link this administrator to a user account before importing checkpoints.');$checklist->updated_by_user_id=$actor;$checklist->save();}
        });
        $request->session()->forget('audit_checkpoint_import.'.$data['token']);return redirect()->route('audit.checklist.detail',$id)->with('msg',$added.' checkpoints added; '.$skipped.' duplicates skipped.'.($added?' Checklist is awaiting approval.':''));
    }
    private function checklistVersion($checklist){
        $record=(array)DB::table('audit_checklist')->where('id',$checklist->id)->first();
        $record['_questions']=$checklist->questions()->orderBy('id')->get()->toArray();$record['_sections']=DB::table('audit_checklist_titles')->where('checklist_id',$checklist->id)->orderBy('id')->get()->all();
        return app(ModuleRecordVersion::class)->token($record);
    }
    public function checklistPermission($checklist,$operation){
        abort_unless(in_array($operation,['approve','rename','add_section','remove','cancel_removal'],true),404);
        $admin=Auth::guard('admin')->check();$permission=in_array($operation,['approve','remove','cancel_removal'],true)?'audit-checklist-records-approve':'audit-checklist-edit';
        abort_unless($admin||($this->auditor()&&($operation==='add_section'||Gate::allows($permission))),403);
        if(in_array($operation,['remove','cancel_removal'],true))abort_unless($checklist->delete_status==='yes',409,'There is no pending removal request.');
        else abort_if($checklist->delete_status==='yes',409,'Resolve the removal request before changing this checklist.');
        if($operation==='approve')abort_unless(in_array($checklist->status,['Awaiting Approval','Need Improvement'],true),409,'This checklist is not awaiting approval.');
    }
    public function legacyChecklistAction(Request $request,$id){$this->model();$checklist=$this->checklist($id);$operation=$request->route('checklist_operation');$this->checklistPermission($checklist,$operation);return redirect()->route('audit.checklist.action',[$id,$operation]);}
    public function checkpointRemoval(Request $request,$id){
        $model=$this->model();$kind=$request->route('removal_kind');$table=$kind==='section'?'audit_checklist_titles':'audit_checklist_points';$child=DB::table($table)->where('id',$id)->first();abort_unless($child,404);$checklist=$this->checklist($child->checklist_id);$this->checklistPermission($checklist,'add_section');abort_unless(Auth::guard('admin')->check()||Gate::allows('audit-checklist-delete'),403);$operation=$kind==='section'?'remove_section':'remove_point';$version=$this->checklistVersion($checklist);$questionCount=$checklist->questions()->count();
        if($request->isMethod('get'))return $this->page('checklist-action',compact('model','checklist','operation','version','questionCount','child'));
        $request->validate(['_record_version'=>'required|string|size:64']);DB::transaction(function()use($request,$id,$table,$kind,$checklist){DB::table('audit_checklist')->where('id',$checklist->id)->lockForUpdate()->first();$current=$this->checklist($checklist->id);$this->checklistPermission($current,'add_section');$child=DB::table($table)->where('id',$id)->lockForUpdate()->first();abort_unless($child&&(int)$child->checklist_id===(int)$current->id,409,'This checklist item changed.');abort_unless(hash_equals($this->checklistVersion($current),(string)$request->_record_version),409,'This checklist changed. Review it before removal.');if($kind==='section')DB::table('audit_checklist_points')->where('checklist_title_id',$id)->where('checklist_id',$current->id)->delete();DB::table($table)->where('id',$id)->delete();$current->status='Awaiting Approval';$current->approved_by_user_id=null;$current->approved_date=null;$current->save();});return redirect()->route('audit.checklist.detail',$checklist->id)->with('msg','Template item removed. Existing execution answers are retained; the template needs fresh approval.');
    }
    public function checklistAction(Request $request,$id,$operation){
        $model=$this->model();$checklist=$this->checklist($id);$this->checklistPermission($checklist,$operation);$version=$this->checklistVersion($checklist);$questionCount=$checklist->questions()->count();
        return $this->page('checklist-action',compact('model','checklist','operation','version','questionCount'));
    }
    public function checklistApply(Request $request,$id,$operation){
        $this->model();$data=$request->validate(['_record_version'=>'required|string|size:64','name'=>in_array($operation,['rename','add_section'],true)?'required|string|max:255':'nullable|string|max:255']);
        DB::transaction(function()use($id,$operation,$data){$checklist=AuditChecklist::where('id',$id)->where(function($q){$q->where('is_deleted',false)->orWhereNull('is_deleted');})->lockForUpdate()->firstOrFail();$this->checklistPermission($checklist,$operation);abort_unless(hash_equals($this->checklistVersion($checklist),$data['_record_version']),409,'This checklist changed. Reload and review it again.');
            $actor=User::where('email',Auth::user()->email)->value('id');abort_unless($actor,422,'Link this administrator to a user account before changing checklist approvals.');
            if($operation==='approve'){abort_unless($checklist->questions()->exists(),422,'Add at least one question before approval.');$checklist->fill(['status'=>'Approved','approved_by_user_id'=>$actor,'approved_date'=>now()]);}
            if($operation==='rename'){
                $duplicate=AuditChecklist::where('id','!=',$id)->where(['department_id'=>$checklist->department_id,'division_id'=>$checklist->division_id,'area_id'=>$checklist->area_id])->where('checklist_name',trim($data['name']))->where('is_deleted',false)->exists();if($duplicate)throw ValidationException::withMessages(['name'=>'This checklist name already exists in the selected scope.']);
                $checklist->fill(['checklist_name'=>trim($data['name']),'status'=>'Awaiting Approval']);
            }
            if($operation==='add_section'){
                if(DB::table('audit_checklist_titles')->where('checklist_id',$id)->where('title',trim($data['name']))->exists())throw ValidationException::withMessages(['name'=>'This section already exists.']);
                \App\AuditChecklistTitles::create(['checklist_id'=>$id,'title'=>trim($data['name']),'department_id'=>$checklist->department_id,'division_id'=>$checklist->division_id,'area_id'=>$checklist->area_id]);$checklist->status='Awaiting Approval';
            }
            if($operation==='remove')$checklist->fill(['is_deleted'=>true,'deleted_by_user_id'=>$actor]);if($operation==='cancel_removal')$checklist->delete_status='no';$checklist->save();
        });
        return redirect($operation==='remove'?route('audit.checklists'):route('audit.checklist.detail',$id))->with('msg','Checklist updated successfully.');
    }
    private function eligibleAudits($checklist){
        $department=$checklist->department_id??$checklist->divisiondetails->department_id??$checklist->areadetails->division->department_id??null;if(!$department)return collect();
        $query=app(\App\Services\AuditAssignment::class)->scope(DB::table('audit')->where('status','Accepted')->where('department',$department));
        if(Schema::hasColumn('audit','archived'))$query->where(function($q){$q->whereNull('archived')->orWhere('archived','!=','YES');});
        $audits=$query->orderByDesc('date')->limit(100)->get();$targetArea=(int)$checklist->area_id;$targetDivision=(int)($checklist->division_id??$checklist->areadetails->division_id??0);if(!$targetArea&&!$targetDivision)return $audits;
        $links=['division'=>[],'area'=>[]];foreach(['division'=>'audit_schedule_divisions','area'=>'audit_schedule_areas'] as $kind=>$table){if(Schema::hasTable($table))foreach(DB::table($table)->whereIn('audit_id',$audits->pluck('id'))->get() as $link)$links[$kind][$link->audit_id][]=(int)$link->{$kind.'_id'};}
        $areaIds=[];foreach($audits as $audit)$areaIds=array_merge($areaIds,$links['area'][$audit->id]??[],[(int)($audit->area_id??0)]);$areaDivisions=\App\Area::whereIn('id',array_filter($areaIds))->pluck('division_id','id');
        return $audits->filter(function($audit)use($links,$targetArea,$targetDivision,$areaDivisions){$areas=array_filter(array_merge($links['area'][$audit->id]??[],[(int)($audit->area_id??0)]));$divisions=array_filter(array_merge($links['division'][$audit->id]??[],[(int)($audit->division_id??0)]));if($areas){if($targetArea)return in_array($targetArea,$areas,true);foreach($areas as $id)if((int)($areaDivisions[$id]??0)===$targetDivision)return true;return false;}return !$divisions||in_array($targetDivision,$divisions,true);})->values();
    }
    private function csv($name,array $headings,$rows){return response()->streamDownload(function()use($headings,$rows){$out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");$safe=function($value){$value=(string)$value;return preg_match('/^[=+@\-\t\r]/',$value)?"'".$value:$value;};$brand=app(\App\Services\ExportBranding::class)->resolve();fputcsv($out,['Company',$safe($brand['name'])]);fputcsv($out,['Company logo',$safe($brand['url']??'')]);fputcsv($out,$headings);foreach($rows() as $row)fputcsv($out,array_map($safe,$row));fclose($out);},$name,['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);}
}
