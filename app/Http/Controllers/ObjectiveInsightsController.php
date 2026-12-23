<?php
namespace App\Http\Controllers;

use App\Services\ObjectiveInsightsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ObjectiveInsightsController extends Controller
{
    public function __construct(){ $this->middleware(['auth:web,admin','mfa']); }

    public function departments(Request $request, ObjectiveInsightsService $service)
    {
        $model = DB::table('modenadisable')->first();
        abort_unless($model && (int) ($model->objectives ?? 0) === 1, 403);
        $filters = $request->validate(['period' => 'nullable|in:current,historical,all']);
        $snapshot = $service->snapshot($filters);
        $filters['period'] = $snapshot['period'];

        return response()->view('user.objectives.departments', compact('model', 'snapshot', 'filters'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request,ObjectiveInsightsService $service)
    {
        $model=DB::table('modenadisable')->first();
        abort_unless($model && (int)($model->objectives??0)===1,403);
        $departmentRule = $request->routeIs('objectives.portfolio') && $request->input('department') === 'unrecorded'
            ? 'in:unrecorded' : 'nullable|integer|min:1';
        $filters=$request->validate(['department'=>$departmentRule,'owner'=>'nullable|integer|min:1','division'=>'nullable|integer|min:1','area'=>'nullable|integer|min:1','year'=>'nullable|integer|between:1900,9998','cycle_start_year'=>'nullable|integer|between:1900,9998','period'=>'nullable|in:current,upcoming,historical,unclassified,all','strategy'=>'nullable|integer|min:1','series'=>'nullable|string|max:80','history'=>'nullable|boolean','metric'=>'nullable|in:met,below,unreported,criteria,approved,unapproved,pending,changes,attention,pending-review,pending-approval,needs-changes,resubmitted,closed,strategic-linked,objective-overdue,objective-due-soon,report-overdue,strategic-unlinked,strategic-met,my-overdue,my-review,my-approval,my-open']);
        $analysis=$request->routeIs('objectives.analysis');
        if ($request->header('X-Objective-Register') === 'cache') {
            return response()->json(['available' => false])->header('Cache-Control', 'private, no-store');
        }
        if(!$analysis&&($filters['period']??null)==='unclassified')return redirect()->route($request->route()->getName(),array_merge($filters,['period'=>'all']));
        // Keep the redesigned register at the canonical URL, with or without a built index.
        $snapshotFilters=$filters;
        if ($analysis) {
            $snapshotFilters['include_analysis'] = true;
            $snapshotFilters['period'] = 'current';
        } else {
            unset($snapshotFilters['year']);
            if (!empty($filters['cycle_start_year'])) $snapshotFilters['year'] = $filters['cycle_start_year'];
        }
        $snapshot=$service->snapshot($snapshotFilters);$filters['period']=$snapshot['period'];
        if ($analysis) {
            $historyCycles = null;
            if ($request->boolean('history') || in_array($request->query('period'), ['all', 'historical'], true)) {
                $historyFilters = array_diff_key($snapshotFilters, ['include_analysis' => true, 'metric' => true]);
                $historyFilters['period'] = $request->query('period') === 'historical' ? 'historical' : 'all';
                $historyCycles = $service->snapshot($historyFilters)['cycles'];
            }
            $ownerLookup = [];
            foreach (\App\User::orderBy('name')->get(['id', 'name', 'email']) as $person) {
                foreach ([$person->id, $person->email, $person->name] as $token) $ownerLookup[(string) $token] = $person->name;
            }
            $strategicObjectives = app(\App\Services\StrategicObjectives::class)->choices();

            return response()->view('user.objectives.analysis', compact('model', 'filters', 'snapshot', 'historyCycles', 'ownerLookup', 'strategicObjectives'))
                ->header('Cache-Control', 'private, no-store');
        }
        $departments=DB::table('departments')->orderBy('departmentname')->get(['id','departmentname']);
        $selectedDepartment=$departments->firstWhere('id',(int)($filters['department']??0));
        if($selectedDepartment)session(['objdept'=>$selectedDepartment->departmentname]);else session()->forget('objdept');
        $divisions=collect();$owners=collect();
        if(\Illuminate\Support\Facades\Schema::hasTable('divisions')){
            $divisionQuery=\App\Division::orderBy('name');
            if(!empty($filters['department']) && $filters['department'] !== 'unrecorded')$divisionQuery->where('department_id',$filters['department']);
            $divisions=$divisionQuery->get(['id','name','department_id']);
        }
        if(\Illuminate\Support\Facades\Schema::hasTable('users') && in_array('responsibility',app(\App\Services\ObjectiveCycleService::class)->columns(),true))$owners=\App\User::orderBy('name')->get(['id','name','email']);
        $rows=$service->selectRows($snapshot,$filters['metric']??null);
        $rows = $rows->sortByDesc('id')->values();
        $availableYears=$rows->flatMap(function($row){return app(\App\Services\ObjectiveReportingPeriod::class)->cycleRange($row['cycle'])['years'];})->unique()->sortDesc()->values();
        if(!empty($filters['year']))$rows=$rows->filter(function($row)use($filters){return in_array((int)$filters['year'],app(\App\Services\ObjectiveReportingPeriod::class)->cycleRange($row['cycle'])['years'],true);})->values();
        $actionRecords=collect();
        $reviewerIds=[];$approverIds=[];$assignmentUsers=collect();
        if(\Illuminate\Support\Facades\Schema::hasTable('user_gates')){
            $reviewerIds=\App\UserGate::where('key','objective-reviewer')->pluck('users_id')->map(function($id){return (string)$id;})->all();
            $approverIds=\App\UserGate::where('key','objective-approver')->pluck('users_id')->map(function($id){return (string)$id;})->all();
        }
        if($rows->isNotEmpty()){
            $actionRecords=\App\Objective::whereIntegerInRaw('Oid',$rows->pluck('id')->all())->get()->keyBy('Oid');
        }
        $ownerLookup=[];$ownerIdLookup=[];
        foreach($owners as $person)foreach([(string)$person->id,(string)$person->email,(string)$person->name] as $token){$ownerLookup[$token]=$person->name;$ownerIdLookup[$token]=(string)$person->id;}
        $responsibleIds=$actionRecords->map(function($record)use($ownerIdLookup){return collect(explode(',',(string)$record->responsibility))->map(function($token)use($ownerIdLookup){return $ownerIdLookup[trim($token)]??null;})->filter()->unique()->values()->all();});
        $responsibleNames=$actionRecords->map(function($record)use($ownerLookup){
            return collect(explode(',',(string)$record->responsibility))->map(function($token)use($ownerLookup){$token=trim($token);return $ownerLookup[$token]??$token;})->filter()->unique()->implode(', ') ?: 'Not assigned';
        });
        if(\Illuminate\Support\Facades\Gate::allows('change-objective-reviewer-approver')){
            $assignmentUsers=\App\User::whereIn('id',array_unique(array_merge($reviewerIds,$approverIds)))->get(['id','name']);
        }
        $strategicObjectives=app(\App\Services\StrategicObjectives::class)->choices();
        $data=compact('model','filters','snapshot','departments','rows','actionRecords','reviewerIds','approverIds','assignmentUsers','divisions','owners','responsibleNames','responsibleIds','ownerLookup','availableYears','strategicObjectives');
        return view('user.objectives.portfolio', $data);
    }
}
