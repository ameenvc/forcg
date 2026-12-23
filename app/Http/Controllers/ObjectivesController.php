<?php

namespace App\Http\Controllers;

use App\Area;
use App\Departments;
use App\Division;
use App\DivisionArea;
use App\Http\Controllers\Controller;
use App\Helpers\Objective\ObjectiveExportHelper;
// use Validator;
use App\Mail\ObjectiveApprove;
use App\Mail\ObjectiveReviewed;
use App\Mail\ObjectiveReviewRequest;
use App\Mail\ObjectiveAwaitingApproval;
use App\Mail\ObjectiveReviewerChanged;
use App\Mail\ObjectiveApproverChanged;
use App\ClientDetail;
use App\EmailNotification;
use App\EmailNotificationsUserDetails;
use App\Objective;
use App\ObjectiveType;
use App\ObjReport;
use App\ObjectiveCategoryDetails;
// use App\Notifications;
use Illuminate\Http\JsonResponse;
use App\Type;
use App\User;
use App\ViewActivity;
use Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Session;
use DateTime;
use App\UserGate;
use Illuminate\Support\Facades\Log;

class ObjectivesController extends Controller
{
    private function parseDateRange($fromInput, $toInput): array
    {
        $fromDate = strlen((string)$fromInput) === 7
            ? DateTime::createFromFormat('Y-m', (string)$fromInput)->format('Y-m-01')
            : Carbon::parse($fromInput)->format('Y-m-d');

        $toDate = strlen((string)$toInput) === 7
            ? DateTime::createFromFormat('Y-m', (string)$toInput)->format('Y-m-t')
            : Carbon::parse($toInput)->format('Y-m-d');

        return [$fromDate, $toDate];
    }
    /**
     * Create a new controller instance.
     *
     * @return void
     */

    public function __construct()
    {
        $this->middleware(['auth:web,admin', 'mfa']);

    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {

        $ldate = date('Y-m-d');
        $date1 = date('Y-03-01');
        $date2 = date('Y-06-01');
        $date3 = date('Y-09-01');
        $date4 = date('Y-12-01');
        $objectives = DB::table('objectives')->get();

        foreach ($objectives as $objective) {
            $Oid = $objective->Oid;
            $status = $objective->status;
            $frequency = $objective->frequency;
            $frstatus = $objective->frstatus;
            $department = $objective->department;
            $notification = DB::table('departments')->where('departmentname', $department)->pluck('hod');
            $data = array(
                'Oid' => $Oid,
                'status' => $status,
                'frequency' => $frequency,
                'frstatus' => $frstatus,
            );
            foreach ($data as $dat) {
                if ($frstatus == 'NULL' && $frequency == 'Yearly' && $ldate >= $date4) {
                    \App\Services\ModuleMailer::send($notification,new Objectivenotification($data),'objectives');

                    echo "<script>alert('Notification Sent')</script>";
                    $frstatus = 'sent';
                    DB::table('objectives')->where('Oid', $Oid)
                        ->update(array('frstatus' => $frstatus));
                }
                if ($frstatus == 'NULL' && $frequency == 'Half yearly' && $ldate >= $date2 && $ldate <= $date4) {
                    \App\Services\ModuleMailer::send($notification,new Objectivenotification($data),'objectives');

                    echo "<script>alert('Notification Sent')</script>";
                    $frstatus = 'sent';
                    DB::table('objectives')->where('Oid', $Oid)
                        ->update(array('frstatus' => $frstatus));
                }
                if ($frstatus == 'sent' && $frequency == 'Half yearly' && $ldate >= $date4) {
                    \App\Services\ModuleMailer::send($notification,new Objectivenotification($data),'objectives');

                    echo "<script>alert('Notification Sent')</script>";
                    $frstatus = 'sent1';
                    DB::table('objectives')->where('Oid', $Oid)
                        ->update(array('frstatus' => $frstatus));
                }
                if ($frstatus == 'NULL' && $frequency == 'Quarterly' && $ldate >= $date1 && $ldate <= $date2) {
                    \App\Services\ModuleMailer::send($notification,new Objectivenotification($data),'objectives');

                    echo "<script>alert('Notification Sent')</script>";
                    $frstatus = 'sent';
                    DB::table('objectives')->where('Oid', $Oid)
                        ->update(array('frstatus' => $frstatus));
                }
                if ($frstatus == 'sent' && $frequency == 'Quarterly' && $ldate >= $date2 && $ldate <= $date3) {
                    \App\Services\ModuleMailer::send($notification,new Objectivenotification($data),'objectives');

                    echo "<script>alert('Notification Sent')</script>";
                    $frstatus = 'sent1';
                    DB::table('objectives')->where('Oid', $Oid)
                        ->update(array('frstatus' => $frstatus));
                }
                if ($frstatus == 'sent1' && $frequency == 'Quarterly' && $ldate >= $date3 && $ldate <= $date4) {
                    \App\Services\ModuleMailer::send($notification,new Objectivenotification($data),'objectives');

                    echo "<script>alert('Notification Sent')</script>";
                    $frstatus = 'sent2';
                    DB::table('objectives')->where('Oid', $Oid)
                        ->update(array('frstatus' => $frstatus));
                }
                if ($frstatus == 'sent2' && $frequency == 'Quarterly' && $ldate >= $date4) {
                    \App\Services\ModuleMailer::send($notification,new Objectivenotification($data),'objectives');

                    echo "<script>alert('Notification Sent')</script>";
                    $frstatus = 'sent3';
                    DB::table('objectives')->where('Oid', $Oid)
                        ->update(array('frstatus' => $frstatus));
                }
            }
        }

        $models = DB::table('modenadisable')->First();
        return view('user.objectives.home')->with('model', $models);
    }

    public function addobjectives()
    {
        request()->validate(['department'=>'nullable|integer|min:1']);
        $departments = Departments::active()->get();
        $users = User::where('is_email_verified', true)->where('approved',true)->orderBy('name')->get();
        $objective_reviewers = UserGate::where('key', 'objective-reviewer')->pluck('users_id')->unique()->toArray();
        $objective_approvers = UserGate::where('key', 'objective-approver')->pluck('users_id')->unique()->toArray();
        $objective_types = ObjectiveType::where('is_deleted', false)->get();
        $models = DB::table('modenadisable')->First();

        abort_unless($models && (int)($models->objectives??0)===1,403);
        $objectiveTemplates=Objective::orderByDesc('Oid')->limit(200)->get(['Oid','objective_id','objectives']);
        return view('user.objectives.addobjectives')->with([
            'departments' => $departments,
            'objective_types' => $objective_types,
            'users' => $users,
            'model' => $models,
            'objective_reviewers' => $objective_reviewers,
            'objective_approvers' => $objective_approvers,
            'objectiveTemplates' => $objectiveTemplates
        ]);
    }

    // Keep legacy module entry links working through the single objective register.
    public function departmentsfolder(Request $request,?string $type = null)
    {
        $filters=$request->validate([
            'department'=>'nullable|integer|min:1','division'=>'nullable|integer|min:1','area'=>'nullable|integer|min:1',
            'owner'=>'nullable|integer|min:1','year'=>'nullable|integer|between:1900,9998',
            'period'=>'nullable|in:current,upcoming,historical,unclassified,all','series'=>'nullable|string|max:80',
            'metric'=>'nullable|in:met,below,unreported,criteria,approved,pending,changes,attention,pending-review,pending-approval,needs-changes,resubmitted,closed',
        ]);
        return redirect()->route('objectives.portfolio',$filters);
    }

    public function departmentssubfolder($dept, ?string $type = null)
    {
        session(['objdept' => $dept]);
        $dep = Departments::where('departmentname', $dept)->first();
        $targetdate = DB::table('objectives')->where('department', $dep->id)
            ->pluck('tardate');

        $alltargetdates = collect($targetdate);
        $uniquetargetdates = $alltargetdates->unique()->values()->all();
        $years = [];
        for ($i = 0; $i < count($uniquetargetdates); $i++) {
            $years[] = substr($uniquetargetdates[$i], 0, 4);
        }
        $years = array_unique($years);
        //convert string array to integer array
        $integeryears = array_map(
            function ($value) {
                return (int) $value;
            },
            $years
        );

        sort($integeryears, SORT_NUMERIC);

        $models = DB::table('modenadisable')->First();

        return view('user.objectives.subfolder')->with('model', $models)->with('years', $integeryears)->with('type', $type);
    }

    public function departmentsDivsionSubfolder($dept, ?string $type = null)
    {
        session(['objdept' => $dept]);

        $department = Departments::where('departmentname', $dept)->firstOrFail();

        $divisions = Division::where('department_id', $department->id)->get();

        $objectiveCount = Objective::where('department', $department->id)
            ->whereIn('status', ['Review Pending', 'Reviewed', 'Rejected', 'Approved', 'Resubmit'])
            ->count();

        $latestDate = Objective::where('department', $department->id)
            ->max('report_update_date');

        $department->numberOfObjectives = $objectiveCount;
        $department->update_date = $latestDate
            ? date('M d, Y', strtotime($latestDate))
            : 'no report';
        $models = DB::table('modenadisable')->first();
        return view('user.objectives.getDivisionFolder', [
            'model'     => $models,
            'divisions' => $divisions,
            'type'      => $type,
            'dep'       => $department
        ]);
    }

    public function departmentsSubDivisionSubfolder(int $id, $dept, int $division, ?string $type = null)
    {
        session(['objdept' => $dept]);
        //$dep = Departments::where('departmentname', $dept)->first();
        $subdivisions = Area::where('division_id', $id)->get();
        $division_name = Division::where('id', $division)->value('name');
        $models = DB::table('modenadisable')->First();

        return view('user.objectives.getSubDivisionFolder')->with('model', $models)->with('subdivisions', $subdivisions)->with('type', $type)->with('division', $division)->with('division_name', $division_name);
    }

    //edit issues
    public function editobj(?string $type = null)
    {
        $objective_reviewers = UserGate::where('key', 'objective-reviewer')->pluck('user_id')->unique()->toArray();
        $objective_approvers = UserGate::where('key', 'objective-approver')->pluck('user_id')->unique()->toArray();
        $department = DB::table('departments')->get();
        $objective_types = ObjectiveType::where('is_deleted', false)->get();
        if (isset($_GET['val'])) {
            $id = $_GET['val'];
            $id = explode(',', $_GET['val']);
            $m = count($id);
            $n = 0;
            foreach ($id as $d) {
                if ($n < $m) {
                    $data[] = Objective::where('Oid', $d)->first();
                }
                $n = $n + 1;
            }
        }
        $models = DB::table('modenadisable')->first();

        return view('user/objectives/editobj')->withData($data)
            ->with('id', $id)
            ->with('objective_reviewers', $objective_reviewers)
            ->with('objective_approvers', $objective_approvers)
            ->with('department', $department)
            ->with('objective_types', $objective_types)
            ->withType($type)
            ->with('model', $models);
    }
    public function editrequest_obj(Request $req, ?string $type = null)
    {
        $validator = Validator::make($req->all(), [
            'target' => 'required|array',
            'target.*' => 'required|numeric',
        ]);
        if ($validator->fails()) {
            $models = DB::table('modenadisable')->First();

            return back()
                ->withErrors($validator)
                ->withInput()->with('model', $models);
        } else {
            $m = count($req->name);

            $sno = $req->input('sno');
            $m = count($sno);
            $n = 0;
            foreach ($sno as $d) {
                if ($n < $m) {
                    $data2[] = Objective::where('Oid', $d)->first();
                }
            }

            // Validate every selected definition before writing any of the batch.
            foreach ($sno as $position => $recordId) {
                $record = Objective::where('Oid', $recordId)->firstOrFail();
                abort_unless(app(\App\Services\ModuleWorkflowAccess::class)->objective($record, 'edit'), 403);
                $extended = in_array($record->target_nature, ['range', 'milestone', 'yes_no'], true);
                $reported = DB::table('objreport')->where('Oid', $recordId)->whereNotNull('achieved')->whereRaw("TRIM(CAST(achieved AS CHAR)) <> ''")->exists();
                if (($extended && (float)$req->target[$position] !== (float)$record->otarget)
                    || (($extended || $reported) && (string)$req->unit[$position] !== (string)$record->unit)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['target.'.$position => 'Keep the approved measurement definition. Open the full form or use Repeat for a new cycle.']);
                }
            }

            foreach ($data2 as $dat) {
                foreach ($sno as $s) {
                    if ($dat->Oid == $s && $n < $m) {
                        Objective::where('Oid', $s)
                            ->update(array(
                                'objectives' => $req->name[$n],
                                'department' => $req->department[$n],
                                'resources' => $req->resources[$n],
                                'unit' => $req->unit[$n],
                                'span' => $req->span[$n],
                                'methodology' => $req->methodology[$n],
                                'otarget' => $req->target[$n],
                                'frequency' => $req->frequency[$n],
                                'objective_type_id' => $req->type[$n],
                            ));
                    }
                }
                $n = $n + 1;
            }
            $departments = DB::table('departments')->pluck('departmentname');
            $models = DB::table('modenadisable')->first();

            return redirect('/user/objectives/folders/' . $type)->with('model', $models)->with('departments', $departments);
        }
    }

    public function Insertobjectives(Request $req)
    {
        $strategyLink = app(\App\Services\StrategicObjectives::class)->linkData($req);
        app(\App\Services\ObjectiveMeasurement::class)->prepare($req,true);
        app(\App\Services\ModuleInputValidation::class)->objective($req->all());
        $cycleService=app(\App\Services\ObjectiveCycleService::class);
        $cycleService->validateCreation($req,null);

        $validator = Validator::make($req->all(), [
                'fromdate' => 'required|date',
                'todate'   => 'required|date|after_or_equal:fromdate',
                'otarget' => 'required|numeric',
                'nature' => 'nullable|in:0,increase,decrease,maintain,range,milestone,yes_no',
                'otherunit' => 'nullable|string|max:75',
                'baseline' => 'nullable|string|max:150',
                'reviewers' => 'required|array',
                'reviewers.*' => 'required|string',
                'approver' => 'required|string',
                'document' => 'nullable|array',
                'document.*' => 'nullable|file|mimes:jpeg,png,jpg,xlsx,xls,pdf,docx,doc',
            ],
            [
                'fromdate.required' => 'You have not choosen objective period start month',
                'todate.required' => 'You have not choosen objective period end month',
                'todate.after_or_equal' => "Object period end date should be greater than or equal to start month",
                'otherunit.max' => 'The unit may not be greater than 75 characters.',
                'document.*.mimes' => 'Only JPEG, PNG, JPG, XLSX, XLS, PDF, DOC and DOCX files are allowed.',
            ]
        );
        if ($validator->fails()) {

            $models = DB::table('modenadisable')->First();
            return back()
                ->withErrors($validator)
                ->withInput()->with('model', $models);
        } else {

            $department = $req->input('department');
            $division_id = $req->input('division_select') ?? 0;
            $area_id = $req->input('area_select') ?? 0;
            $objectives = $req->input('objectives');
            $objective_type = $req->input('objective_type');
            $description = $req->input('description');
            $baseline = $req->input('baseline');
            $target = $req->input('otarget');
            $nature = $req->input('nature');
            $unit=app(\App\Services\ObjectiveUnit::class)->fromRequest($req);

            $span = $req->input('span');
            $methodology = $req->input('methodology');
            $tardate = $req->input('tardate');
            $resources = $req->input('resources');
            $responsibility = implode(',', $req->input('responsibility'));
            [$fromdate, $todate] = $this->parseDateRange($req->input('fromdate'), $req->input('todate'));
            $frequency = $req->input('frequency');
            $reviewers = implode(',',$req->input('reviewers'));
            $approver = $req->input('approver');
            //$createdat = DB::table('objectives')->get();
            //$created_date = date('d-m-Y h:i:s A', time());
            $created_date = date('Y-m-d H:i:s', time());

            $ldate = date('Y-m-d');
            $date1 = date('Y-03-31');
            $date2 = date('Y-06-30');
            $date3 = date('Y-09-30');

            $reviewed_at = date('d-m-Y h:i:s A', time());
            $ID = User::where('email',Auth::user()->email)->value('id');
            [$count,$objective_id]=app(\App\Services\ModuleReferences::class)->objective($department,$req->input('cycle_tracking')==='annual'?(int)$req->input('objective_cycle_year'):null);
            $files = null;
            if ($req->hasFile('document')) {
                $fileArray = [];
                foreach ($req->file('document') as $file) {
                    // $fileSize = $file->getClientOriginalName();
                    // $newFileName = $fileSize;
                    // $destinationPath = public_path('storage/objectives_files');
                    // $file->move($destinationPath, $newFileName);
                    // $fileArray[] = $newFileName;
                    $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                    $originalName = trim($originalName);
                    $extension = $file->getClientOriginalExtension();

                    $newFileName = $originalName . '_' . time() . '_' . uniqid() . '.' . $extension;

                    $destinationPath = public_path('storage/objectives_files');
                    $file->move($destinationPath, $newFileName);

                    $fileArray[] = $newFileName;
                }
                $files = implode(',',$fileArray);
            }
            $data = [
                'objective_type_id' => json_encode($objective_type ? (array) $objective_type : []),
                'count' => $count, 'department' => $department, 'objectives' => $objectives, 'description' => $description, 'frequency' => $frequency,
                'baseline' => $baseline, 'otarget' => $target, 'span' => $span, 'methodology' => $methodology, 'fromdate' => $fromdate, 'todate' => $todate,
                'unit' => $unit, 'tardate' => $tardate, 'resources' => $resources,
                'responsibility' => $responsibility, 'new_postedby' => $ID, 'created_at' => $created_date,
                'parents_id' => $req->input('id'), 'division_id' => $division_id, 'area_id' => $area_id, 'target_nature' => $nature ? $nature : null,
                'objective_id'=>$objective_id, 'reviewers' => $reviewers, 'approver' => $approver, 'files' => $files,
            ];
            $savedObjectiveId=$cycleService->insertRecord($data + $strategyLink,$req,null);

            //inserting values to activity table superadmin codes
            $activity = "New Objective is inserted with name as" . $objectives . ", description as " . $description . " and with department as " . $department;
            $date = Carbon::now()->toDateTimeString();
            $date = Carbon::parse($date);
            $now = Carbon::now()->format('Y-m-d H:i:s');
            $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user', 'created_at' => $now, 'updated_at' => $now);
            ViewActivity::insert($datas);
            //end of superadmin codes
            $dept = DB::table('departments')->where('id',$department)->first();
            Session::flash('msg', "Objectives added successfully");
            $mails = EmailNotification::where('module','objectives')
                    ->where('item','Objective Review Request')
                    ->where('is_blocked',false)
                    ->first();
            if($mails){
                $emaildata = [
                    'department' => $dept->departmentname,
                    'targetdate' => date('d-m-Y',strtotime($tardate)),
                    'objectives' => $objectives,
                    'objective_id'=>$objective_id,
                    'objective_record_id'=>$savedObjectiveId,
                    'description' => $description,
                    'item' => $mails->item,
                    'email_content' => $mails->email_content,
                ];
                try {
                    //Sending Mail To Responsible Reviewers
                    $reviewers = explode(',',$reviewers);
                    $rev = User::whereIn('id',$reviewers)->pluck('email')->toArray();
                    if(count($rev)>0){
                        \App\Services\ModuleMailer::sendAfterSave($rev, new ObjectiveReviewRequest($emaildata), 'objectives');
                    }
                    $userdatas1 = EmailNotificationsUserDetails::where('notification_id',$mails->id)->get();
                    if(count($userdatas1) > 0)
                    {
                        $adminaddedusers = $userdatas1->pluck('user_id')->toArray();
                        $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                        if(count($userdatas)>0){
                            \App\Services\ModuleMailer::sendAfterSave($userdatas, new ObjectiveReviewRequest($emaildata), 'objectives');
                        }
                    }
                } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $exception) {
                    // The objective is already saved. Do not retry partially delivered mail.
                    Log::warning('Objective creation notification transport failed.', [
                        'objective_id' => $objective_id,
                    'objective_record_id'=>$savedObjectiveId,
                        'transport_code' => $exception->getCode(),
                    ]);
                    Session::flash('objective_mail_warning', 'Your objective was saved, but notification emails could not be delivered. Contact your administrator to check email sending. Do not submit the objective again.');
                }
            }else{
                Session::flash('errmsg', 'Mail Sending Blocked for Objective Review Request');
                return redirect()->route('user.objectives.folders');
            }
            $models = DB::table('modenadisable')->First();
            $departments = DB::table('departments')->pluck('departmentname');
            return redirect()->back()->with('model', $models)->with('departments', $departments);
        }
    }

    //repeat achieved objectives
    public function repeat(?string $type = null)
    {
        if (isset($_GET['val'])) {
            $oid = $_GET['val'];
            $data = Objective::where('Oid', $oid)->get();
            $mn = DB::table('departments')->where('is_active', 1)->get();
            $users = User::where('is_email_verified',true)->where('approved',true)->get();
            $objective_reviewers = UserGate::where('key', 'objective-reviewer')->pluck('users_id')->unique()->toArray();
            $objective_approvers = UserGate::where('key', 'objective-approver')->pluck('users_id')->unique()->toArray();
            $objective_types = ObjectiveType::where('is_deleted', false)->get();
            $divisions = Division::where('department_id', $data[0]->department)->get();
            $areas = Area::where('division_id', $data[0]->division_id)->get();
            $models = DB::table('modenadisable')->First();
            return view('user/objectives/repeatobjective',compact('objective_reviewers','objective_approvers', 'divisions', 'areas'))->withData($data)->with('users', $users)->with('mn', $mn)->with('id', $oid)->with('model', $models)->with('type', $type)->with('objective_types', $objective_types);
        }
    }
    //repeat objective
    public function repeatobjectives(Request $req)
    {
        $strategyLink = app(\App\Services\StrategicObjectives::class)->linkData($req);
        app(\App\Services\ObjectiveMeasurement::class)->prepare($req,true);
        app(\App\Services\ModuleInputValidation::class)->objective($req->all());
        $cycleService=app(\App\Services\ObjectiveCycleService::class);
        $cycleService->validateCreation($req,(int)$req->input('id'));

        $validator = Validator::make($req->all(), [
                'fromdate' => 'required|date',
                'todate'   => 'required|date|after_or_equal:fromdate',
                'otarget' => 'required|numeric',
                'nature' => 'nullable|in:0,increase,decrease,maintain,range,milestone,yes_no',
                'otherunit' => 'nullable|string|max:75',
                'baseline' => 'nullable|string|max:150',
                'reviewers' => 'required|array',
                'reviewers.*' => 'required|string',
                'approver' => 'required|string',
                'document' => 'nullable|array',
                'document.*' => 'nullable|file|mimes:jpeg,png,jpg,xlsx,xls,pdf,docx,doc',
            ],
            [
                'fromdate.required' => 'You have not choosen objective period start month',
                'todate.required' => 'You have not choosen objective period end month',
                'todate.after_or_equal' => "Object period end date should be greater than or equal to start month",
                'otherunit.max' => 'The unit may not be greater than 75 characters.',
                'document.*.mimes' => 'Only JPEG, PNG, JPG, XLSX, XLS, PDF, DOC and DOCX files are allowed.',
            ]
        );

        if ($validator->fails()) {

            $models = DB::table('modenadisable')->First();
            return back()
                ->withErrors($validator)
                ->withInput()->with('model', $models);
        } else {

            $department = $req->input('department');
            $division_id = $req->input('division_select') ?? 0;
            $area_id = $req->input('area_select') ?? 0;
            $objectives = $req->input('objectives');
            $objective_type = $req->input('objective_type');
            $description = $req->input('description');
            $baseline = $req->input('baseline');
            $target = $req->input('otarget');
            $nature = $req->input('nature');
            $objective_type = $req->input('objective_type');
            $unit=app(\App\Services\ObjectiveUnit::class)->fromRequest($req);

            $span = $req->input('span');
            $methodology = $req->input('methodology');
            $tardate = $req->input('tardate');
            $resources = $req->input('resources');
            $responsibility = implode(',', $req->input('responsibility'));
            [$fromdate, $todate] = $this->parseDateRange($req->input('fromdate'), $req->input('todate'));
            // $fromdate = $req->input('fromdate');
            // $todate = $req->input('todate');
            $frequency = $req->input('frequency');
            $reviewers = implode(',',$req->input('reviewers'));
            $approver = $req->input('approver');
            //$createdat = DB::table('objectives')->get();
            //$created_date = date('d-m-Y h:i:s A', time());
            $created_date = date('Y-m-d H:i:s', time());

            $ldate = date('Y-m-d');
            $date1 = date('Y-03-31');
            $date2 = date('Y-06-30');
            $date3 = date('Y-09-30');

            $reviewed_at = date('d-m-Y h:i:s A', time());
            $ID = User::where('email',Auth::user()->email)->value('id');
            [$count,$objective_id]=app(\App\Services\ModuleReferences::class)->objective($department,$req->input('cycle_tracking')==='annual'?(int)$req->input('objective_cycle_year'):null,(int)$req->input('id'));
            $existingObjective = DB::table('objectives')->where('Oid',$req->input('id'))->first();
            $removedFilenames = json_decode($req['removedFilenames']);
            $removedFilenames = is_array($removedFilenames) ? $removedFilenames : [];
            if ($req->hasFile('document')) {
                $fileArray = [];
                foreach ($req->file('document') as $file) {
                    // $newFileName = $file->getClientOriginalName();
                    // $file->move(public_path('storage/objectives_files'), $newFileName);
                    // $fileArray[] = $newFileName;

                    $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                    $originalName = trim($originalName);
                    $extension = $file->getClientOriginalExtension();

                    $newFileName = $originalName . '_' . time() . '_' . uniqid() . '.' . $extension;

                    $destinationPath = public_path('storage/objectives_files');
                    $file->move($destinationPath, $newFileName);

                    $fileArray[] = $newFileName;
                }
                if($existingObjective->files!=''){
                    $existingFiles = explode(',', $existingObjective->files);
                    $existingFiles = array_diff($existingFiles, $removedFilenames);
                    $filesUpload = implode(',', array_merge($existingFiles, $fileArray));
                }else{
                    $filesUpload = implode(',',$fileArray);
                }
            } else {
                $filesUpload = implode(',', array_diff(explode(',', $existingObjective->files), $removedFilenames));
            }

            $data = [
                'objective_type_id' => json_encode($objective_type ? (array) $objective_type : []),
                'count' => $count, 'department' => $department, 'objectives' => $objectives, 'description' => $description, 'frequency' => $frequency,
                'baseline' => $baseline, 'otarget' => $target, 'span' => $span, 'methodology' => $methodology, 'fromdate' => $fromdate, 'todate' => $todate,
                'unit' => $unit, 'tardate' => $tardate, 'resources' => $resources,
                'responsibility' => $responsibility, 'new_postedby' => $ID, 'created_at' => $created_date,
                'parents_id' => $req->input('id'), 'division_id' => $division_id, 'area_id' => $area_id, 'target_nature' => $nature ? $nature : null,
                'objective_id'=>$objective_id, 'reviewers' => $reviewers, 'approver' => $approver, 'files' => $filesUpload,
            ];
            $savedObjectiveId=$cycleService->insertRecord($data + $strategyLink,$req,(int)$req->input('id'));

            //inserting values to activity table superadmin codes
            $activity = "New Objective is inserted with name as" . $objectives . ", description as " . $description . " and with department as " . $department;
            $date = Carbon::now()->toDateTimeString();
            $date = Carbon::parse($date);
            $now = Carbon::now()->format('Y-m-d H:i:s');
            $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user', 'created_at' => $now, 'updated_at' => $now);
            ViewActivity::insert($datas);
            //end of superadmin codes
            $dept = DB::table('departments')->where('id',$department)->first();
            Session::flash('msg', "Objectives added successfully");
            $mails = EmailNotification::where('module','objectives')
                    ->where('item','Objective Review Request')
                    ->where('is_blocked',false)
                    ->first();
            if($mails){
                $emaildata = [
                    'department' => $dept->departmentname,
                    'targetdate' => date('d-m-Y',strtotime($tardate)),
                    'objectives' => $objectives,
                    'objective_id'=>$objective_id,
                    'objective_record_id'=>$savedObjectiveId,
                    'description' => $description,
                    'item' => $mails->item,
                    'email_content' => $mails->email_content,
                ];
                try {
                    //Sending Mail To Responsible Reviewers
                    $reviewers = explode(',',$reviewers);
                    $rev = User::whereIn('id',$reviewers)->pluck('email')->toArray();
                    if(count($rev)>0){
                        \App\Services\ModuleMailer::sendAfterSave($rev, new ObjectiveReviewRequest($emaildata), 'objectives');
                    }
                    $userdatas1 = EmailNotificationsUserDetails::where('notification_id',$mails->id)->get();
                    if(count($userdatas1) > 0)
                    {
                        $adminaddedusers = $userdatas1->pluck('user_id')->toArray();
                        $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                        if(count($userdatas)>0){
                            \App\Services\ModuleMailer::sendAfterSave($userdatas, new ObjectiveReviewRequest($emaildata), 'objectives');
                        }
                    }
                } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $exception) {
                    // The objective is already saved. Do not retry partially delivered mail.
                    Log::warning('Objective creation notification transport failed.', [
                        'objective_id' => $objective_id,
                    'objective_record_id'=>$savedObjectiveId,
                        'transport_code' => $exception->getCode(),
                    ]);
                    Session::flash('objective_mail_warning', 'Your objective was saved, but notification emails could not be delivered. Contact your administrator to check email sending. Do not submit the objective again.');
                }
            }else{
                Session::flash('errmsg', 'Mail Sending Blocked for Objective Review Request');
                return redirect()->route('user.objectives.folders');
            }
            $models = DB::table('modenadisable')->First();
            $departments = DB::table('departments')->pluck('departmentname');
            return redirect()->back()->with('model', $models)->with('departments', $departments);
        }
    }
    //edit objectives by added user
    public function editobjective(?string $type = null)
    {
        if (isset($_GET['val'])) {
            $oid = $_GET['val'];
            $data = Objective::where('Oid', $oid)->get();
            $mn = DB::table('departments')->get();
            $users = User::where('is_email_verified',true)->where('approved',true)->get();
            $objective_types = ObjectiveType::where('is_deleted', false)->get();
            $objective_reviewers = UserGate::where('key', 'objective-reviewer')->pluck('users_id')->unique()->toArray();
            $objective_approvers = UserGate::where('key', 'objective-approver')->pluck('users_id')->unique()->toArray();
            $models = DB::table('modenadisable')->first();
            return view('user/objectives/editobjective',compact('objective_reviewers','objective_approvers'))->withData($data)->with('users', $users)->with('mn', $mn)->with('id', $oid)->with('model', $models)->with('type', $type)->with('objective_types', $objective_types);
        }
    }
    //update objectives
    public function updateobjective(Request $req, ?string $type = null)
    {
        app(\App\Services\ObjectiveMeasurement::class)->prepare($req);
        app(\App\Services\ModuleInputValidation::class)->objective($req->all());
        $validator = Validator::make($req->all(), [
            'fromdate' => 'required|date',
            'todate'   => 'required|date|after_or_equal:fromdate',
            'otarget' => 'required|numeric',
            'nature' => 'nullable|in:0,increase,decrease,maintain,range,milestone,yes_no',
            'baseline' => 'nullable|string|max:150',
            'reviewers' => 'required|array',
            'reviewers.*' => 'required|string',
            'approver' => 'required|string',
            'document' => 'nullable|array',
            'document.*' => 'nullable|file|mimes:jpeg,png,jpg,xlsx,xls,pdf,docx,doc',
        ],[
            'fromdate.required' => 'You have not choosen objective period start month',
            'todate.required' => 'You have not choosen objective period end month',
            'todate.after_or_equal' => "Object period end date should be greater than or equal to start month",
            'reviewers.required' => 'The reviewer filed is required',
            'reviewers.*.required' => 'The reviewer filed is required',
            'document.*.mimes' => 'Only JPEG, PNG, JPG, XLSX, XLS, PDF, DOC and DOCX files are allowed.',
        ]);
        if ($validator->fails()) {

            $models = DB::table('modenadisable')->First();
            return back()
                ->withErrors($validator)
                ->withInput()->with('model', $models);
        } else {
            $id = $req->input('id');
            $objective_type = $req->input('objective_type');
            $oid = DB::select('select * from objectives where Oid = :id', ['id' => $id]);
            $existingObjective = DB::table('objectives')->where('Oid',$id)->first();
            $strategyLink = app(\App\Services\StrategicObjectives::class)->linkData($req);
            abort_unless($existingObjective, 404);
            abort_unless(app(\App\Services\ModuleWorkflowAccess::class)->objective($existingObjective, 'edit'), 403);
            $objname = $req->input('objectives');
            $desc = $req->input('description');
            [$fromdate, $todate] = $this->parseDateRange($req->input('fromdate'), $req->input('todate'));
            // $fromdate = $req->input('fromdate');
            // $todate = $req->input('todate');
            $baseline = $req->input('baseline');
            $target = $req->input('otarget');
            $unit=app(\App\Services\ObjectiveUnit::class)->fromRequest($req);

            $span = $req->input('span');
            $tardate = $req->input('tardate');
            $methodology = $req->input('methodology');
            $resources = $req->input('resources');
            $responsibility = implode(',', $req->input('responsibility'));
            $frequency = $req->input('frequency');
            $approver = $req->input('approver');
            $reviewers = implode(',',$req->input('reviewers'));
            $removedFilenames = json_decode($req['removedFilenames']);
            $removedFilenames = is_array($removedFilenames) ? $removedFilenames : [];
            if ($req->hasFile('document')) {
                $fileArray = [];
                foreach ($req->file('document') as $file) {
                    // $newFileName = $file->getClientOriginalName();
                    // $file->move(public_path('storage/objectives_files'), $newFileName);
                    // $fileArray[] = $newFileName;
                    $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                    $originalName = trim($originalName);
                    $extension = $file->getClientOriginalExtension();

                    $newFileName = $originalName . '_' . time() . '_' . uniqid() . '.' . $extension;

                    $destinationPath = public_path('storage/objectives_files');
                    $file->move($destinationPath, $newFileName);

                    $fileArray[] = $newFileName;
                }
                if($existingObjective->files!=''){
                    $existingFiles = explode(',', $existingObjective->files);
                    $existingFiles = array_diff($existingFiles, $removedFilenames);
                    $filesUpload = implode(',', array_merge($existingFiles, $fileArray));
                }else{
                    $filesUpload = implode(',',$fileArray);
                }
            } else {
                $filesUpload = implode(',', array_diff(explode(',', $existingObjective->files), $removedFilenames));
            }
            foreach ($oid as $row) {
                $o1id = (string) $row->Oid;
                if ($o1id == $id or $oid == null) {
                    DB::table('objectives')->where('Oid',$id)->update([
                        'objectives' => $objname, 'span' => $span, 'tardate' => $tardate, 'methodology' => $methodology,
                        'resources' => $resources, 'target_nature' => $req->nature, 'responsibility' => $responsibility, 'fromdate' => $fromdate,
                        'todate' => $todate, 'frequency' => $frequency, 'otarget' => $target, 'unit' => $unit,
                        'objective_type_id' => json_encode($objective_type ? (array) $objective_type : []),
                        'description' => $desc, 'oid' => $id,
                        'baseline' => $baseline,
                        'approver' => $approver,
                        'reviewers' => $reviewers,
                        'files' => $filesUpload,
                    ] + $strategyLink);
                    //inserting values to activity table superadmin codes
                    $activity = " Objective is edited with name as" . $objname . ", description as " . $desc;
                    $date = Carbon::now()->toDateTimeString();
                    $date = Carbon::parse($date);
                    $now = Carbon::now()->format('Y-m-d H:i:s');
                    $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user', 'created_at' => $now, 'updated_at' => $now);
                    Viewactivity::insert($datas);
                    //end of superadmin codes
                    Session::flash('msg','The objective edited Successfully');
                    return redirect('/user/objectives/folders/' . $type);
                } else {
                    Session::flash('errmsg','The objective has not been updated Successfully');
                    return redirect('/user/objectives/folders/' . $type);
                }
            }
        }
    }

    public function regobjectives($dept, ?string $type = null, int $division = 0, int $subdivision = 0)
    {
        $department = Departments::where('departmentname', $dept)->firstOrFail();
        $filters = request()->validate([
            'period'=>'nullable|in:current,upcoming,historical,unclassified,all',
            'owner'=>'nullable|integer|min:1','year'=>'nullable|integer|between:1900,9998','series'=>'nullable|string|max:80',
            'metric'=>'nullable|in:met,below,unreported,criteria,approved,pending,changes,attention,pending-review,pending-approval,needs-changes,resubmitted,closed',
        ]);
        $filters['department'] = $department->id;
        if ($division) $filters['division'] = $division;
        if ($subdivision) $filters['area'] = $subdivision;
        return redirect()->route('objectives.portfolio', $filters);
    }

    public function objectivesreport()
    {
        $ldate = date('Y-m-d');
        $date1 = date('Y-03-01');
        $date2 = date('Y-06-01');

        $date4 = date('Y-12-01');

        $data4 = array();

        $department_id = Departments::where('departmentname', Session::get('objdept'))->value('id');

        $data = DB::table('objectives')->where('department', $department_id)
            ->whereIn('status', ['Approved'])
            ->get();

        //get the data yearwise
        if (count($data) > 0) {
            foreach ($data as $d1) {
                if (!Session::get('year') || substr($d1->tardate, 0, 4) === (string)Session::get('year')) {
                    $data4[] = $d1;
                }
            }
        }
        $departments = DB::table('departments')->get();

        $models = DB::table('modenadisable')->First();

        return view('user/objectives/objreport')->with('data4', $data4)->withDepartments($departments)->with('model', $models);
    }

    public function add(?string $type = null)
    {
        if (isset($_GET['val'])) {
            $Oid = $_GET['val'];

            $record = Objective::where('Oid', $Oid)->firstOrFail();
            abort_unless(app(\App\Services\ModuleWorkflowAccess::class)->objective($record, 'report'), 403);
            $data1 = collect([$record]);
            $data = Objective::join('objreport', 'objreport.Oid', '=', 'objectives.Oid')
                ->select(
                    'objectives.Oid',
                    'objectives.created_at',
                    'objectives.otarget',
                    'objectives.oachieved',
                    'objectives.objectives',
                    'objectives.responsibility',
                    'objectives.fromdate',
                    'objectives.todate',
                    'objectives.frequency',
                    'objectives.baseline',
                    'objreport.target',
                    'objreport.slno',
                    'objreport.achieved',
                    'objectives.CAR',
                    'objectives.trend_val1',
                    'objectives.trend_val2',
                    'objectives.trend_val3',
                    'objectives.trend_val4',
                    'objectives.trend_val5',
                    'objreport.state'
                )
                ->where('objectives.Oid', $Oid)
                ->get();

            $departments = Departments::all();
            $mn = DB::table('departments')->get();
            $models = DB::table('modenadisable')->First();
            return view('user/objectives/add')
                 ->with('model', $models)->withData($data)->withDepartments($departments)->withMn($mn)->with('Oid', $Oid)->withData1($data1)->withType($type);
        }
    }

    public function updatereport(Request $req, ?string $type = null)
    {
        return DB::transaction(fn () => $this->saveReport($req));
    }

    private function saveReport(Request $req)
    {
        $id = $req->validate(['posted' => 'required|integer|min:1'])['posted'];
        $record = Objective::where('Oid', $id)->lockForUpdate()->firstOrFail();
        abort_unless(app(\App\Services\ModuleWorkflowAccess::class)->objective($record, 'report'), 403);
        // Reporting cannot silently change the approved definition.
        $req->merge(['frequency'=>$record->frequency,'otarget'=>$record->otarget,'baseline'=>$record->baseline]);
        $periodFields=['Yearly'=>['db_year',null],'Quarterly'=>['db_quarter','quarter_year_db'],'Half yearly'=>['db_half_year','half_year_db'],'Monthly'=>['db_month','month_year_db']];
        abort_unless(isset($periodFields[$record->frequency]),422,'The objective needs a reporting frequency.');
        $fields=$periodFields[$record->frequency];$req->validate([$fields[0]=>'required|array|min:1|max:240','state'=>'required|array|min:1|max:240','state.*'=>'required|string|max:75']);
        $periods = $req->input($fields[0]);
        $count = count($periods);
        if($fields[1])$req->validate([$fields[1]=>'required|array|min:1|max:240',$fields[1].'.*'=>'required|integer|between:1900,9998']);
        foreach(['target','achieved','state',$fields[1]] as $field)if($field&&( !is_array($req->input($field))||array_keys($req->input($field))!==array_keys($periods)))throw \Illuminate\Validation\ValidationException::withMessages([$field=>'Each reporting period needs a matching target and actual field.']);
        $allowedMonths = ['Monthly' => range(1, 12), 'Quarterly' => [1, 4, 7, 10], 'Half yearly' => [1, 7], 'Yearly' => [12]];
        $seen=[];$scheduled=app(\App\Services\ObjectiveSchedule::class)->present($record,collect());
        foreach($periods as $index=>$period){
            if(!is_scalar($period)||strlen((string)$period)>100)throw \Illuminate\Validation\ValidationException::withMessages([$fields[0]=>'Choose a valid reporting period.']);
            $year=$fields[1]?$req->input($fields[1])[$index]:$period;
            if(!ctype_digit((string)$year)||strlen((string)$year)!==4||(int)$year<1900||(int)$year>9998)throw \Illuminate\Validation\ValidationException::withMessages([$fields[0]=>'Choose a valid reporting year.']);
            $key=substr(app(\App\Services\ObjectiveReportingPeriod::class)->key((object)['year'=>$year,'quarter'=>$period,'frequency'=>$record->frequency]),0,7);
            if (!in_array((int) substr($key, -2), $allowedMonths[$record->frequency], true)) throw \Illuminate\Validation\ValidationException::withMessages([$fields[0] => 'Choose a valid reporting period.']);
            if(isset($seen[$key]))throw \Illuminate\Validation\ValidationException::withMessages([$fields[0]=>'Each reporting period may appear only once.']);$seen[$key]=true;
            $expected=$record->frequency==='Yearly'?$year.'-annual':$key;
            if($scheduled['available']&&!$scheduled['periods']->contains('key',$expected))throw \Illuminate\Validation\ValidationException::withMessages([$fields[0]=>'Choose a reporting period inside the objective work dates.']);
        }
        $finite=function($attribute,$value,$fail){if($value!==null&&$value!==''&&(!is_numeric($value)||!is_finite((float)$value)))$fail('Enter a finite numeric value.');};
        $req->validate(['target.*'=>['nullable',$finite],'achieved.*'=>['nullable',$finite],'oachieved'=>['nullable',$finite]]);
        $measurement=app(\App\Services\ObjectiveMeasurement::class);$measurement->validateResults($record,$req->input('achieved',[]));if($req->has('oachieved'))$measurement->validateResults($record,[$req->input('oachieved')]);
        if(in_array($record->target_nature,['range','milestone','yes_no']))$req->merge(['target'=>array_fill(0,$count,$record->otarget)]);

        $validator = Validator::make($req->all(), [
            'target' => 'required|array|min:1',
            'target.*' => 'nullable|numeric',
            'achieved' => 'required|array',
            'achieved.*' => 'nullable|numeric',
            'otarget' => 'nullable|numeric',
            'oachieved' => 'nullable|numeric',
        ]);

        if ($validator->fails()) {

            $models = DB::table('modenadisable')->First();
            return back()
                ->withErrors($validator)
                ->withInput()->with('model', $models);
        } else {

            $Oid = $req->input('posted');
            $now = $req->input('tardate');
            $state = array_values($req->input('state'));
            $target = array_values($req->input('target'));
            $achieved = array_values($req->input('achieved'));
            $frequency = $req->input('frequency');
            $otarget = $req->input('otarget');
            $oachieved = $req->input('oachieved');
            $baseline =  $req->input('baseline');

            $quarter = array_values($req->input($fields[0]));
            $db_main_year = $fields[1] ? array_values($req->input($fields[1])) : $quarter;

            $val1 = DB::table('objectives')->where('Oid', $Oid)->value('trend_val1');
            $val2 = DB::table('objectives')->where('Oid', $Oid)->value('trend_val2');
            $val3 = DB::table('objectives')->where('Oid', $Oid)->value('trend_val3');
            $val4 = DB::table('objectives')->where('Oid', $Oid)->value('trend_val4');
            $val5 = DB::table('objectives')->where('Oid', $Oid)->value('trend_val5');
            $tb = DB::table('objectives')->where('Oid', $Oid)->value('trend_break');
            $year = DB::table('objectives')->where('Oid', $Oid)->value('todate');
            $year = substr($year, 0, 4);
            if ($val1 == null) {
                $val1 = $oachieved;
                $tb = 1;
                $tyear = $year;
                DB::table('objectives')->where('Oid', $Oid)
                    ->update([
                        'trend_year' => $tyear,
                        'report_update_date' => now(),
                    ]);
            } elseif ($val1 != null) {
                if ($tb == 1) {
                    $val2 = $oachieved;
                    $tb = 2;
                }
            } elseif ($val2 != null) {
                if ($tb == 2) {
                    $val3 = $oachieved;
                    $tb = 3;
                } else {
                    $val1 = null;
                    $val2 = null;
                    $val3 = null;
                    $val4 = null;
                    $val5 = null;
                    $tb = 0;
                }
            } elseif ($val3 != null) {
                if ($tb == 3) {
                    $val4 = $oachieved;
                    $tb = 4;
                } else {
                    $val1 = null;
                    $val2 = null;
                    $val3 = null;
                    $val4 = null;
                    $val5 = null;
                    $tb = 0;
                }
            } elseif ($val4 != null) {
                if ($tb == 4) {
                    $val5 = $oachieved;
                    $tb = 5;
                } else {
                    $val1 = null;
                    $val2 = null;
                    $val3 = null;
                    $val4 = null;
                    $val5 = null;
                    $tb = 0;
                }
            }

            $CAR = $req->input('CAR');

            if ($req->has('oachieved')) {
                DB::table('objectives')->where('Oid', $Oid)
                    ->update([
                        'oachieved' => $oachieved===''?null:$oachieved,
                        'report_update_date' => now(),
                    ]);
            }

            if ($CAR != null) {
                DB::table('objectives')->where('Oid', $Oid)
                    ->update([
                        'CAR' => $CAR,
                        'report_update_date' => now(),
                    ]);
            }

            DB::table('objectives')->where('Oid', $Oid)->update(array('trend_break' => $tb, 'trend_val1' => $val1, 'trend_val2' => $val2, 'trend_val3' => $val3, 'trend_val4' => $val4, 'trend_val5' => $val5, 'report_update_date' => now(),'baseline'=>$baseline));

            //inserting values to activity table superadmin code
            $activity = "Objective Report is updated where Objective Id is " . $Oid;
            $date = Carbon::now()->toDateTimeString();
            $date = Carbon::parse($date);
            $now1 = Carbon::now()->format('Y-m-d H:i:s');
            $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user', 'created_at' => $now1, 'updated_at' => $now1);
            Viewactivity::insert($datas);
            //end of superadmin code
            $data1 = DB::table('objreport')->where('Oid', $Oid)->get();

            $submittedPeriods=[];
            for($i = 0; $i < count($target); $i++) {

                $total_quarter = isset($quarter[$i]) ? $quarter[$i] : $quarter;
                $total_db_main_year = isset($db_main_year[$i]) ? $db_main_year[$i] : $db_main_year;

                $periodKey=substr(app(\App\Services\ObjectiveReportingPeriod::class)->key((object)['year'=>$total_db_main_year,'quarter'=>$total_quarter,'frequency'=>$frequency]),0,7);
                if(isset($submittedPeriods[$periodKey]))throw \Illuminate\Validation\ValidationException::withMessages(['target'=>'Each reporting period may appear only once.']);
                $submittedPeriods[$periodKey]=true;
                $exist_data=$data1->filter(function($row)use($periodKey,$frequency){return $row->frequency===$frequency&&substr(app(\App\Services\ObjectiveReportingPeriod::class)->key($row),0,7)===$periodKey;})->sortByDesc('slno');
                    $insert_datas = array(
                                        'Oid' => $Oid,
                                        'target' => $target[$i],
                                        'achieved' => $achieved[$i],
                                        'state' => $state[$i],
                                        'frequency' => $frequency,
                                        'quarter' =>  $total_quarter,
                                        'year'=> $total_db_main_year,
                                        'created_at'=>Carbon::now()->format('Y-m-d H:i:s'),
                                        'updated_at'=>Carbon::now()->format('Y-m-d H:i:s'),
                                    );

                    $update_datas = array(
                                      'target' => $target[$i],
                                      'achieved' => $achieved[$i],
                                      'updated_at'=>Carbon::now()->format('Y-m-d H:i:s'),
                                     );

                if($measurement->ready()){ $snapshot=json_encode($measurement->snapshot($record));$insert_datas['measurement_snapshot']=$snapshot;$update_datas['measurement_snapshot']=$snapshot;}
                if(count($exist_data) > 0){
                    DB::table('objreport')
                                        ->where('Oid', $Oid)
                                        ->where('slno',$exist_data->first()->slno)
                                        ->update($update_datas);
                }
                else{
                    DB::table('objreport')->insert($insert_datas);
                }
            }

            return redirect('/user/objectives/viewreport/'.$Oid)->with('msg', 'Objective results saved.');
        }
    }
    public function deletequarters($id)
    {
        $removed = DB::transaction(function () use ($id) {
            $record = Objective::where('Oid', $id)->lockForUpdate()->firstOrFail();
            abort_unless(app(\App\Services\ModuleWorkflowAccess::class)->objective($record, 'edit'), 403);
            return Objreport::where('Oid', $id)->delete();
        });
        return back()->with($removed ? 'msg' : 'errmsg', $removed ? 'Period results deleted.' : 'There are no period results to delete.');
    }

    public function changeresponsibleperson($id,?string $type = null)
    {
        $datas = Objective::where('Oid', $id)->firstOrFail();
        abort_unless(app(\App\Services\ModuleWorkflowAccess::class)->objective($datas, 'responsibility'), 403);
        $models = DB::table('modenadisable')->First();
        $users = User::where('is_email_verified', true)
                       ->where('approved',true)->get();
        return view('user.objectives.change_responsible_person')
                                         ->with('model',$models)
                                         ->with('type',$type)
                                         ->with('users',$users)
                                         ->with('datas',$datas);

    }
    public function updateresponsibleperson(Request $request,?string $type = null)
    {
        $data = $request->validate([
            'objective_id' => 'required|integer|min:1', 'responsibility' => 'required|array|min:1|max:100',
            'responsibility.*' => 'required|email|distinct|max:190',
        ]);
        DB::transaction(function () use ($data) {
            $record = Objective::where('Oid', $data['objective_id'])->lockForUpdate()->firstOrFail();
            abort_unless(app(\App\Services\ModuleWorkflowAccess::class)->objective($record, 'responsibility'), 403);
            $emails = $data['responsibility'];
            if (User::whereIn('email', $emails)->where('is_email_verified', true)->where('approved', true)->count() !== count($emails)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['responsibility' => 'Choose active, verified users.']);
            }
            DB::table('objectives')->where('Oid', $record->Oid)->update(['responsibility' => implode(',', $emails)]);
        });
        return redirect()->route('objectives.portfolio', ['period' => 'all'])->with('msg', 'Responsible persons updated.');
    }

    public function reject(?string $type = null)
    {
        if (isset($_GET['val'])) {
            $id = $_GET['val'];
            $record = Objective::where('Oid', $id)->firstOrFail();
            abort_unless(app(\App\Services\ModuleWorkflowAccess::class)->objective($record, 'reject'), 403);
            $decisionField = $record->status === 'Reviewed' ? 'higherproposal' : 'proposal';
            $models = DB::table('modenadisable')->first();
            return view('user.objectives.reject', ['id' => $id, 'decisionField' => $decisionField, 'model' => $models, 'type' => $type]);
        }
    }
    public function rejecting(Request $req, ?string $type = null)
    {
        $input = $req->validate(['id' => 'required|integer|min:1',
            'proposal' => 'nullable|string|max:4000', 'higherproposal' => 'nullable|string|max:4000']);
        $record = Objective::where('Oid', $input['id'])->firstOrFail();
        abort_unless(app(\App\Services\ModuleWorkflowAccess::class)->objective($record, 'reject'), 403);
        $action = $record->status === 'Reviewed' ? 'approve' : 'review';
        $field = $action === 'approve' ? 'higherproposal' : 'proposal';
        $feedback = $req->validate([$field => 'required|string|max:4000']);
        app(\App\Services\ObjectiveDecision::class)->save((int) $record->Oid, $action, false, $feedback);
        return redirect()->route('objectives.portfolio')->with('msg', 'Changes requested. The objective can now be resubmitted.');
    }

    public function resubmit(?string $type = null)
    {
        if (isset($_GET['val'])) {
            $Oid = $_GET['val'];
            $departments = Departments::all();
            $data = Objective::where('Oid', $Oid)->firstOrFail();
            abort_unless(app(\App\Services\ModuleWorkflowAccess::class)->objective($data, 'resubmit'), 403);
            $resname = DB::table('users')->where('email', $data->responsibility)->value('name');
            $users = User::where('is_email_verified',true)->where('approved',true)->get();
            $objective_reviewers = UserGate::where('key', 'objective-reviewer')->pluck('users_id')->unique()->toArray();
            $objective_approvers = UserGate::where('key', 'objective-approver')->pluck('users_id')->unique()->toArray();
            $objective_types = ObjectiveType::where('is_deleted', false)->get();
            $models = DB::table('modenadisable')->first();

            return view('user.objectives.resubmit')
                ->withUsers($users)
                ->withDepartments($departments)
                ->withResname($resname)
                ->withData($data)
                ->with('model', $models)
                ->with('objective_types', $objective_types)
                ->with('type', $type)
                ->with('Oid', $Oid)
                ->with([
                    'objective_reviewers' => $objective_reviewers,
                    'objective_approvers' => $objective_approvers
                ]);
        }
    }

    public function resubmitobjectives(Request $req, ?string $type = null)
    {
        $id = $req->validate(['Oid' => 'required|integer|min:1'])['Oid'];
        $existingObjective = Objective::where('Oid', $id)->firstOrFail();
        abort_unless(app(\App\Services\ModuleWorkflowAccess::class)->objective($existingObjective, 'resubmit'), 403);
        $measurement = app(\App\Services\ObjectiveMeasurement::class);
        $measurement->prepare($req);
        $req->validate(['nature'=>'required|in:increase,decrease,maintain,range,milestone,yes_no']);
        $validator = Validator::make($req->all(), [
            'fromdate' => 'required|date',
            'todate'   => 'required|date|after_or_equal:fromdate',
            'target' => 'required|numeric',
            'frequency' => 'sometimes|required|in:Monthly,Quarterly,Half yearly,Yearly',
            'reviewers' => 'required|array',
            'reviewers.*' => 'required|string',
            'approver' => 'required|string',
            'document' => 'nullable|array',
            'document.*' => 'nullable|file|mimes:jpeg,png,jpg,xlsx,xls,pdf,docx,doc',
        ],[
            'fromdate.required' => 'You have not choosen objective period start month',
            'todate.required' => 'You have not choosen objective period end month',
            'todate.after_or_equal' => "Object period end date should be greater than or equal to start month",
            'reviewers.required' => 'The reviewers field is required',
            'reviewers.*.required' => 'The reviewers filed is required',
            'document.*.mimes' => 'Only JPEG, PNG, JPG, XLSX, XLS, PDF, DOC and DOCX files are allowed.',
        ]);
        if ($validator->fails()) {
            $models = DB::table('modenadisable')->First();

            return back()
                ->withErrors($validator)
                ->withInput()->with('model', $models);
        } else {
            $strategyLink = app(\App\Services\StrategicObjectives::class)->linkData($req);
            $assigned = $this->objectiveAssignees($req->input('reviewers'), 'reviewer');
            $approvers = $this->objectiveAssignees([$req->input('approver')], 'approver');
            $objectives = $req->input('objname');
            $objective_type = $req->input('objective_type');
            $target = $req->input('target');
            $unit=app(\App\Services\ObjectiveUnit::class)->fromRequest($req);

            $span = $req->input('span');
            $methodology = $req->input('methodology');
            $tardate = $req->input('tardate');
            $resources = $req->input('resources');
            $responsibility = implode(',', $req->input('responsibility'));
            // $fromdate = $req->input('fromdate');
            // $todate = $req->input('todate');
            [$fromdate, $todate] = $this->parseDateRange($req->input('fromdate'), $req->input('todate'));
            $desc = $req->input('description');
            $reviewers = implode(',', $assigned);
            $approver = $approvers[0];
            $removedFilenames = json_decode($req['removedFilenames']);
            $removedFilenames = is_array($removedFilenames) ? $removedFilenames : [];
            if ($req->hasFile('document')) {
                $fileArray = [];
                foreach ($req->file('document') as $file) {
                    // $newFileName = $file->getClientOriginalName();
                    // $file->move(public_path('storage/objectives_files'), $newFileName);
                    // $fileArray[] = $newFileName;

                    $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                    $originalName = trim($originalName);
                    $extension = $file->getClientOriginalExtension();

                    $newFileName = $originalName . '_' . time() . '_' . uniqid() . '.' . $extension;

                    $destinationPath = public_path('storage/objectives_files');
                    $file->move($destinationPath, $newFileName);

                    $fileArray[] = $newFileName;
                }

                if($existingObjective->files!=''){
                    $existingFiles = explode(',', $existingObjective->files);
                    $existingFiles = array_diff($existingFiles, $removedFilenames);
                    $filesUpload = implode(',', array_merge($existingFiles, $fileArray));
                }else{
                    $filesUpload = implode(',',$fileArray);
                }
            } else {
                $filesUpload = implode(',', array_diff(explode(',', $existingObjective->files), $removedFilenames));
            }
            $data = [
                'objective_type_id' => json_encode($objective_type ? (array) $objective_type : []),
                'objectives' => $objectives, 'description' => $desc,
                'otarget' => $target, 'unit' => $unit, 'span' => $span, 'target_nature' => $req->nature, 'methodology' => $methodology, 'fromdate' => $fromdate, 'todate' => $todate,
                'tardate' => $tardate, 'frequency' => $req->input('frequency', $existingObjective->frequency), 'resources' => $resources, 'responsibility' => $responsibility, 'status' => 'Review Pending',
                'reviewers' => $reviewers, 'approver' => $approver, 'reviewed_by' => null, 'new_reviewedby' => null,'reviewed_at' => null, 'approved_by' => null, 'new_approvedby' => null, 'approved_at' => null,
                'baseline' => $req->input('baseline'), 'files' => $filesUpload,
            ];
            if ($measurement->ready()) $data['measurement_config'] = json_encode($measurement->requestConfig($req));
            DB::transaction(function () use ($id, $data, $strategyLink) {
                $record = Objective::where('Oid', $id)->lockForUpdate()->firstOrFail();
                abort_unless(app(\App\Services\ModuleWorkflowAccess::class)->objective($record, 'resubmit'), 409,
                    'The objective has already moved to another stage.');
                DB::table('objectives')->where('Oid', $id)->update($data + $strategyLink);
            });

            //inserting values to activity table superadmin code
            $activity = "Objective is Resubmitted where Objectives id is " . $id;
            $date = Carbon::now()->toDateTimeString();
            $date = Carbon::parse($date);
            $now = Carbon::now()->format('Y-m-d H:i:s');
            $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user', 'created_at' => $now, 'updated_at' => $now);
            ViewActivity::insert($datas);
            //end of superadmin code
            return redirect()->route('objectives.portfolio')->with('msg', 'Objective resubmitted for review.');
        }
    }

    public function adds(Request $request, ?string $type = null)
    {
        $id = filter_var($request->query('val'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $objective = $id ? Objective::with(['dep', 'division', 'area'])->where('Oid', $id)->first() : null;
        if (!$objective) {
            return redirect()->route('objectives.portfolio')->with('msg', 'The objective is no longer available for review.');
        }

        $access = app(\App\Services\ModuleWorkflowAccess::class);
        abort_unless($access->objective($objective, 'review'), 403);
        $delegatableReviewers = $access->objectiveReviewOnBehalf()
            ? app(\App\Services\ObjectiveDecision::class)->delegatableReviewers($objective) : collect();
        return view('user.objectives.review', [
            'data' => collect([$objective]),
            'requireDelegation' => !$access->objectiveDirectReview($objective),
            'solePendingReviewer' => !$access->objectiveDirectReview($objective) && $delegatableReviewers->count() === 1
                ? app(\App\Services\ObjectiveDecision::class)->solePendingReviewer($objective) : null,
            'delegatableReviewers' => $delegatableReviewers,
            'model' => DB::table('modenadisable')->first(),
            'user' => User::where('is_email_verified', true)->get(),
            'objective_types' => ObjectiveType::where('is_deleted', false)->get(),
            'type' => $type,
        ]);
    }

    public function updateobjectives(Request $req, ?string $type = null)
    {
        $validator = Validator::make($req->all(), [
            'posted' => 'required|integer|min:1',
            'question' => 'required|in:1,2',
            'proposal' => 'required_if:question,1|nullable|string',
            'review_on_behalf_of' => 'nullable|integer|min:1',
            'target' => 'required|numeric',
            'tardate' => 'nullable|date',
            'responsibility' => 'required|array|min:1',
            'responsibility.*' => 'required|string',
            'baseline' => 'nullable|string|max:150',
            'document' => 'nullable|array|max:5',
            'document.*' => 'nullable|file|mimes:jpeg,png,jpg,xlsx,xls,pdf,docx,doc|max:5120',
        ], [
            'proposal.required_if' => 'Describe the suggested changes before returning the objective.',
        ]);
        if ($validator->fails()) {
            $models = DB::table('modenadisable')->First();

            return back()
                ->withErrors($validator)
                ->withInput()->with('model', $models);
        } else {
            $Oid = $req->input('posted');
            $objective = Objective::where('Oid', $Oid)->first();
            if (!$objective) {
                return redirect()->route('objectives.portfolio')->with('msg', 'The objective is no longer available for review.');
            }
            abort_unless(app(\App\Services\ModuleWorkflowAccess::class)->objective($objective, 'review'), 403);
            $delegate = $req->filled('review_on_behalf_of') ? (int) $req->input('review_on_behalf_of') : null;
            $access = app(\App\Services\ModuleWorkflowAccess::class);
            if ($delegate !== null) {
                abort_unless($access->objectiveReviewOnBehalf(), 403, 'You cannot review on behalf of another reviewer.');
            } elseif (!$access->objectiveDirectReview($objective)) {
                $reviewer = app(\App\Services\ObjectiveDecision::class)->solePendingReviewer($objective);
                if (!$reviewer) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'review_on_behalf_of' => 'Choose which pending review this decision completes.',
                    ]);
                }
                $delegate = (int) $reviewer->id;
            }
            $objective_type = $req->input('objective_type');
            $nature = $objective->target_nature;
            $now = $req->filled('tardate') ? Carbon::parse($req->input('tardate'))->toDateString() : null;
            $now1 = Carbon::now()->format('Y-m-d H:i:s');
            $d = $objective->department;
            $name = $req->input('objectives');
            $des = $req->input('description');
            $baseline = $req->input('baseline');
            $tar = in_array($nature, ['range', 'milestone', 'yes_no'], true) ? $objective->otarget : $req->input('target');

            $files = '';
            if ($req->hasFile('document')) {
                $fileArray = [];
                foreach ($req->file('document') as $file) {
                    // $fileSize = $file->getClientOriginalName();
                    // $newFileName = $fileSize;
                    // $destinationPath = public_path('storage/objectives_files');
                    // $file->move($destinationPath, $newFileName);
                    // $fileArray[] = $newFileName;
                    $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                    $originalName = trim($originalName);
                    $extension = $file->getClientOriginalExtension();

                    $newFileName = $originalName . '_' . time() . '_' . uniqid() . '.' . $extension;

                    $destinationPath = public_path('storage/objectives_files');
                    $file->move($destinationPath, $newFileName);

                    $fileArray[] = $newFileName;
                }
                $files = implode(',',$fileArray);
            }

            $hodmail = DB::table('departments')->where('id', '=', $d)->value('hod');
            $unit = in_array($nature, ['range', 'milestone', 'yes_no'], true) ? $objective->unit : app(\App\Services\ObjectiveUnit::class)->fromRequest($req);

            $span = $req->input('span');
            $meth = $req->input('methodology');
            $r = $req->input('resources');
            $res = implode(',', $req->input('responsibility'));
            $remarks = $req->input('remarks');
            $p = $req->input('proposal');
            $reviewed = $req->input('question');
            $frequency = $req->input('frequency');

            //fetching prevoiusly attached files as string
            $previousAttachedDocuments = $objective->files;
            //concatenating previously attached file and new file
            $files = implode(', ', array_filter([$previousAttachedDocuments, $files]));

            if ($reviewed == 2) {
                $data = [
                    'objective_type_id' => json_encode($objective_type ? (array) $objective_type : []),
                    'tardate' => $now,'department' => $d, 'objectives' => $name,
                    'description' => $des, 'otarget' => $tar, 'unit' => $unit, 'frequency' => $frequency,
                    'baseline' => $baseline,'span' => $span, 'methodology' => $meth,
                    'remarks' => $remarks, 'resources' => $r, 'responsibility' => $res,
                    'proposal'=>$p, 'files' => $files,
                ];
                $status = app(\App\Services\ObjectiveDecision::class)->save((int) $Oid, 'review', true, $data, $delegate);
                //inserting values to activity table superadmin
                $activity = "Objective review recorded for $Oid. Status: $status.";
                $date = Carbon::now()->toDateTimeString();
                $date = Carbon::parse($date);
                $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user', 'created_at' => $now1, 'updated_at' => $now1);
                ViewActivity::insert($datas);
                if($status=="Reviewed"){
                    $mails = EmailNotification::where('module','objectives')->where('item','Objective Awaiting Approval')
                                ->where('is_blocked',false)->first();
                    if($mails){
                        $emaildata = array(
                            'department' => $req->input('department'),
                            'objectives' => $name,
                            'description' => $des,
                            'targetdate' => date('d-m-Y',strtotime($now)),
                            'objective_id' => $req->input('objid'),
                            'objective_record_id'=>$Oid,
                            'item' => $mails->item,
                            'email_content' => $mails->email_content,
                            'status' => $status,
                        );

                        //sending mail when Objective reviewed successfully

                        $approver = User::where('id', $objective->approver)->orWhere('email', $objective->approver)->value('email');
                        if($approver!=''){
                            \App\Services\ModuleMailer::send($approver,new ObjectiveAwaitingApproval($emaildata),'objectives');
                        }
                        $userdatas1 = EmailNotificationsUserDetails::where('notification_id',$mails->id)->get();
                        if(count($userdatas1) > 0)
                        {
                            $adminaddedusers = $userdatas1->pluck('user_id')->toArray();
                            $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                            if(count($userdatas)>0){
                                \App\Services\ModuleMailer::send($userdatas,new ObjectiveAwaitingApproval($emaildata),'objectives');
                            }
                        }
                    }
                }
                // //end of superadmin
                $mails = EmailNotification::where('module','objectives')
                    ->where('item','Objective Reviewed')
                    ->where('is_blocked',false)
                    ->first();
                if($mails){
                    $emaildata = array(
                        'department' => $d,
                        'objectives' => $name,
                        'description' => $des,
                        'targetdate' => date('d-m-Y',strtotime($now)),
                        'objective_id' => $req->input('objid'),
                            'objective_record_id'=>$Oid,
                        'item' => $mails->item,
                        'email_content' => $mails->email_content,
                        'status' => $status,
                    );
                    //sending mail when Objective reviewed
                    if($hodmail!=''){
                        \App\Services\ModuleMailer::send($hodmail,new ObjectiveReviewed($emaildata),'objectives');
                    }
                    $userdatas1 = EmailNotificationsUserDetails::where('notification_id',$mails->id)->get();
                    if(count($userdatas1) > 0)
                    {
                        $adminaddedusers = $userdatas1->pluck('user_id')->toArray();
                        $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                        if(count($userdatas)>0){
                            \App\Services\ModuleMailer::send($userdatas,new ObjectiveReviewed($emaildata),'objectives');
                        }
                    }
                }
                return redirect()->route('objectives.portfolio')->with('msg', $status === 'Review Pending'
                    ? 'Review recorded. Waiting for the remaining assigned reviewers.'
                    : 'Review complete. The objective is awaiting approval.');
            } else {
                $status = 'Rejected';
            }

            $data = [
                'objective_type_id' => json_encode($objective_type ? (array) $objective_type : []),
                'tardate' => $now,'department' => $d, 'objectives' => $name, 'description' => $des, 'otarget' => $tar, 'unit' => $unit, 'frequency' => $frequency,
                'span' => $span, 'methodology' => $meth, 'proposal' => $p, 'status' => $status, 'resources' => $r, 'responsibility' => $res,
                'files' => $files,
                'baseline' => $baseline, 'remarks' => $remarks,
            ];
            $status = app(\App\Services\ObjectiveDecision::class)->save((int) $Oid, 'review', false, $data, $delegate);
            //inserting values to activity table superadmin
            $activity = "Objective is Rejected and Updated status as Rejected where Objectives Id is " . $Oid;
            $date = Carbon::now()->toDateTimeString();
            $date = Carbon::parse($date);
            $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user', 'created_at' => $now1, 'updated_at' => $now1);
            Viewactivity::insert($datas);
            //end of superadmin
            $mails = EmailNotification::where('module','objectives')
                    ->where('item','Objective Reviewed')
                    ->where('is_blocked',false)
                    ->first();
            if($mails){
                $emaildata = array(
                    'department' => $d,
                    'objectives' => $name,
                    'description' => $des,
                    'targetdate' => date('d-m-Y',strtotime($now)),
                    'objective_id' => $req->input('objid'),
                            'objective_record_id'=>$Oid,
                    'item' => $mails->item,
                    'email_content' => $mails->email_content,
                    'status' => $status,
                );
                //sending mail when Objective reviewed
                if($hodmail!=''){
                    \App\Services\ModuleMailer::send($hodmail,new ObjectiveReviewed($emaildata),'objectives');
                }
                $userdatas1 = EmailNotificationsUserDetails::where('notification_id',$mails->id)->get();
                if(count($userdatas1) > 0)
                {
                    $adminaddedusers = $userdatas1->pluck('user_id')->toArray();
                    $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                    if(count($userdatas)>0){
                        \App\Services\ModuleMailer::send($userdatas,new ObjectiveReviewed($emaildata),'objectives');
                    }
                }
            }

            return redirect()->route('objectives.portfolio')->with('msg', 'Changes requested. The objective can now be revised and resubmitted.');
        }
    }

    public function addsapprove(?string $type = null)
    {
        if (isset($_GET['val'])) {
            $Oid = $_GET['val'];
            $objective = Objective::where('Oid', $Oid)->firstOrFail();
            abort_unless(app(\App\Services\ModuleWorkflowAccess::class)->objective($objective, 'approve'), 403);
            $departments = Departments::all();
            $data = collect([$objective]);
            $res = $objective->responsibility;
            $resname = DB::table('users')->where('email', $res)->value('name');
            $user = User::all();
            $objective_types = ObjectiveType::where('is_deleted', false)->get();
            $models = DB::table('modenadisable')->First();
            return view('user/objectives/approve')
                ->with('model', $models)
                ->withUser($user)
                ->withDepartments($departments)
                ->withResname($resname)
                ->withData($data)
                ->withType($type)
                ->with('objective_types', $objective_types)
                ->with('Oid', $Oid);
        }
    }

    public function updateapprove(Request $req, ?string $type = null)
    {
        $validator = Validator::make($req->all(), [
            'target' => 'required|numeric',
            'tardate' => 'nullable|date',
            'posted' => 'required|integer|min:1',
            'question' => 'required|in:1,2',
            'higherproposal' => 'required_if:question,1|nullable|string',
            'responsibility' => 'required|array|min:1',
            'responsibility.*' => 'required|string',
            'baseline' => 'nullable|string|max:150',
            'document' => 'nullable|array',
            'document.*' => 'nullable|file|mimes:jpeg,png,jpg,xlsx,xls,pdf,docx,doc',
        ], [
            'higherproposal.required_if' => 'Describe the suggested changes before returning the objective.',
        ]);
        if ($validator->fails()) {
            $models = DB::table('modenadisable')->First();

            return back()
                ->withErrors($validator)
                ->withInput()->with('model', $models);
        } else {
            $Oid = $req->input('posted');
            $objective_type = $req->input('objective_type');
            $now = $req->filled('tardate') ? Carbon::parse($req->input('tardate'))->toDateString() : null;
            $objective = Objective::where('Oid', $Oid)->first();
            if (!$objective) {
                return redirect()->route('objectives.portfolio')->with('msg', 'The objective is no longer available for approval.');
            }
            abort_unless(app(\App\Services\ModuleWorkflowAccess::class)->objective($objective, 'approve'), 403);
            $nature = $objective->target_nature;
            $d = $objective->department;
            $name = $req->input('objectives');
            $des = $req->input('description');
            $baseline = $req->input('baseline');
            $tar = in_array($nature, ['range', 'milestone', 'yes_no'], true) ? $objective->otarget : $req->input('target');
            $responsibility = implode(',', $req->input('responsibility'));

            $files = '';
            if ($req->hasFile('document')) {
                $fileArray = [];
                foreach ($req->file('document') as $file) {
                    // $fileSize = $file->getClientOriginalName();
                    // $newFileName = $fileSize;
                    // $destinationPath = public_path('storage/objectives_files');
                    // $file->move($destinationPath, $newFileName);
                    // $fileArray[] = $newFileName;
                    $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                    $originalName = trim($originalName);
                    $extension = $file->getClientOriginalExtension();

                    $newFileName = $originalName . '_' . time() . '_' . uniqid() . '.' . $extension;

                    $destinationPath = public_path('storage/objectives_files');
                    $file->move($destinationPath, $newFileName);

                    $fileArray[] = $newFileName;
                }
                $files = implode(',',$fileArray);
            }

            //fetching prevoiusly attached files as string
            $previousAttachedDocuments = $objective->files;

            //concatenating previously attached file and new file
            $files = implode(', ', array_filter([$previousAttachedDocuments, $files]));

            // $todate = DB::table('objectives')->where('Oid', '=', $Oid)->value('todate');
            // $fromdate = DB::table('objectives')->where('Oid', '=', $Oid)->value('fromdate');
            // $hod = DB::table('departments')->pluck('hod');
            $hodmail = DB::table('departments')->where('id', '=', $d)->value('hod');
            $mr = DB::table('representatives')->pluck('email')->toArray();

            $unit = in_array($nature, ['range', 'milestone', 'yes_no'], true) ? $objective->unit : app(\App\Services\ObjectiveUnit::class)->fromRequest($req);

            $span = $req->input('span');
            $meth = $req->input('methodology');
            $r = $req->input('resources');
            $res = implode(',', $req->input('responsibility'));

            $remarks = $req->input('higherremarks');
            $p = $req->input('higherproposal');
            $reviewed = $req->input('question');

            $frequency = $req->input('frequency');

            // $ldate = date('Y-m-d');
            // $date1 = date('Y-03-31');
            // $date2 = date('Y-06-30');
            // $date3 = date('Y-09-30');
            // $date4 = date('Y-12-01');

            if ($reviewed == 2) {
                $status = 'Approved';
                $data = [
                    'objective_type_id' => json_encode($objective_type ? (array) $objective_type : []),
                    'tardate' => $now, 'responsibility' => $responsibility, 'department' => $d, 'objectives' => $name, 'description' => $des, 'otarget' => $tar, 'unit' => $unit, 'frequency' => $frequency,
                    'baseline' => $baseline,'span' => $span, 'methodology' => $meth, 'status' => $status, 'higherremarks' => $remarks, 'resources' => $r, 'responsibility' => $res,
                    'higherproposal'=>$p, 'files' => $files,
                ];

                $status = app(\App\Services\ObjectiveDecision::class)->save((int) $Oid, 'approve', true, $data);
                //inserting values to activity table superadmin code
                $activity = "Objective is Reviewed and Updated status as Approved where Objective Id" . $Oid;
                $date = Carbon::now()->toDateTimeString();
                $date = Carbon::parse($date);
                $now1 = Carbon::now()->format('Y-m-d H:i:s');
                $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user', 'created_at' => $now1, 'updated_at' => $now1);
                ViewActivity::insert($datas);
                //end of superadmin code
                $mails = EmailNotification::where('module','objectives')
                    ->where('item','Objective Approved')
                    ->where('is_blocked',false)
                    ->first();
                if($mails){
                    $emaildata = array(
                        'department' => $req->input('department'),
                        'objectives' => $name,
                        'description' => $des,
                        'targetdate' => date('d-m-Y',strtotime($now)),
                        'objective_id' => $req->input('objid'),
                            'objective_record_id'=>$Oid,
                        'item' => $mails->item,
                        'email_content' => $mails->email_content,
                        'status' => $status,
                    );
                    //sending mail when Objective approve successfully
                    if($hodmail!=''){
                        \App\Services\ModuleMailer::send($hodmail,new ObjectiveApprove($emaildata),'objectives');
                    }
                    if(count($mr)>0){
                        \App\Services\ModuleMailer::send($mr,new ObjectiveApprove($emaildata),'objectives');
                    }
                    $userdatas1 = EmailNotificationsUserDetails::where('notification_id',$mails->id)->get();
                    if(count($userdatas1) > 0)
                    {
                        $adminaddedusers = $userdatas1->pluck('user_id')->toArray();
                        $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                        if(count($userdatas)>0){
                            \App\Services\ModuleMailer::send($userdatas,new ObjectiveApprove($emaildata),'objectives');
                        }
                    }
                }
                return redirect()->route('objectives.portfolio')->with('msg', 'Objective approved. Results can now be recorded.');
            } else {
                $status = 'Rejected';
            }
            $data = [
                'objective_type_id' => json_encode($objective_type ? (array) $objective_type : []),
                'tardate' => $now, 'responsibility' => $responsibility, 'department' => $d, 'objectives' => $name, 'description' => $des, 'otarget' => $tar, 'unit' => $unit, 'frequency' => $frequency,
                'baseline' => $baseline,'span' => $span, 'methodology' => $meth, 'higherproposal' => $p, 'status' => $status, 'resources' => $r, 'responsibility' => $res,
                'higherremarks' => $remarks, 'files' => $files
            ];

            $status = app(\App\Services\ObjectiveDecision::class)->save((int) $Oid, 'approve', false, $data);
            $mails = EmailNotification::where('module','objectives')
                    ->where('item','Objective Approved')
                    ->where('is_blocked',false)
                    ->first();
            if($mails){
                $emaildata = array(
                    'department' => $req->input('department'),
                    'objectives' => $name,
                    'description' => $des,
                    'targetdate' => date('d-m-Y',strtotime($now)),
                    'objective_id' => $req->input('objid'),
                            'objective_record_id'=>$Oid,
                    'item' => $mails->item,
                    'email_content' => $mails->email_content,
                    'status' => $status,
                );
                //sending mail when Objective approve successfully
                if($hodmail!=''){
                    \App\Services\ModuleMailer::send($hodmail,new ObjectiveApprove($emaildata),'objectives');
                }
                if(count($mr)>0){
                    \App\Services\ModuleMailer::send($mr,new ObjectiveApprove($emaildata),'objectives');
                }
                $userdatas1 = EmailNotificationsUserDetails::where('notification_id',$mails->id)->get();
                if(count($userdatas1) > 0)
                {
                    $adminaddedusers = $userdatas1->pluck('user_id')->toArray();
                    $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                    if(count($userdatas)>0){
                        \App\Services\ModuleMailer::send($userdatas,new ObjectiveApprove($emaildata),'objectives');
                    }
                }
            }
            //inserting values to activity table superadmin
            $activity = "Objective is Rejected and Updated status as Rejected where Objective Id" . $Oid;
            $date = Carbon::now()->toDateTimeString();
            $date = Carbon::parse($date);
            $now1 = Carbon::now()->format('Y-m-d H:i:s');
            $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user', 'created_at' => $now1, 'updated_at' => $now1);
            ViewActivity::insert($datas);
            //end of superadmin code
            return redirect()->route('objectives.portfolio')->with('msg', 'Changes requested. The objective can now be revised and resubmitted.');
        }
    }

    public function viewreport(Request $request,$id)
    {
        $model=DB::table('modenadisable')->first();
        abort_unless($model && (int)($model->objectives??0)===1,403);
        $filters=$request->validate(['year'=>'nullable|integer|between:1900,9998','preview'=>'nullable|in:1']);
        $objective=Objective::where('Oid',$id)->firstOrFail();
        $performance=app(\App\Services\ObjectivePerformanceService::class)->forRecord($objective,isset($filters['year'])?(int)$filters['year']:null);
        if($request->input('preview')==='1'){
            return response()->json(['success'=>true,'id'=>$objective->Oid,'view'=>view('user.objectives.shared.performance-modal',compact('objective','performance'))->render()]);
        }
        return view('user.objectives.viewreport',compact('model','objective','performance'));
    }

    public function selectmonthfreqgraph(Request $request)
    {
        if ($request->ajax()) {
            if (empty($request->month_to_select)) {
                $objective_id = $request->objective_id;
                $current_year = Date('Y');
                $reports = DB::table('objreport')
                                    ->select('quarter','target','achieved')
                                    ->where('Oid', $objective_id)
                                    ->whereNotNull('year')
                                    ->where('frequency','Monthly')
                                    ->get();

                $month_list = [
                                'Jan','Feb','Mar','Apr','May','Jun',
                                'Jul','Aug','Sep','Oct','Nov','Dec'
                              ];

                $count = 1;
                $graph_collection = collect();
                $total_listed_months = array();
                for ($index = 0; $index < count($month_list); $index++) {
                    $listed_months = $current_year.'/'.$month_list[$index];
                    array_push($total_listed_months,$listed_months);
                    if ($count == 13) {
                        break;
                    }
                    $count++;
                }

                foreach($total_listed_months as $total_listed_month){
                    $target_entry = "";
                    $achieved_entry = "";
                    $entry_list = collect([]);
                    foreach($reports as $report){
                    $report_quarter = preg_replace('/\s+/', '', $report->quarter);
                    if($report_quarter==$total_listed_month){
                            $target_entry = $report->target;
                            $achieved_entry = $report->achieved;
                            $entry_list->push($target_entry);
                            $entry_list->push($achieved_entry);

                    }
                    }
                    $graph_collection->put($total_listed_month, $entry_list);
                }

                $graph_display_months = array();
                foreach($graph_collection->keys()->all() as $graphmonths){
                    array_push($graph_display_months,$graphmonths);
                }

                return response()->json([
                                        'status' => 200,
                                        'graph_display_months'=> $graph_display_months,
                                        'graph_collection'=>$graph_collection,
                                        'total_listed_months'=>$total_listed_months,
                                    ]);


            }
            else{
                $objective_id = $request->objective_id;
                $frm_month = preg_replace('/\s+/', '', $request->month_frm_select);
                $frm_month_array = explode('/',$frm_month);
                $frm_year = $frm_month_array[0];
                $frm_month = $frm_month_array[1];

                $to_month = preg_replace('/\s+/', '', $request->month_to_select);
                $to_month_array = explode('/',$to_month);
                $to_year = $to_month_array[0];
                $to_month = $to_month_array[1];


                $month_list = [
                                'Jan','Feb','Mar','Apr','May','Jun',
                                'Jul','Aug','Sep','Oct','Nov','Dec'
                            ];

                $month_index = array_search($frm_month,$month_list);
                $next_month_index = $month_index + 1;

                $to_month_index = array_search($to_month,$month_list);

                $next_to_month_index = $to_month_index + 1;

                $count = 1;
                $graph_collection = collect();

                $reports = DB::table('objreport')
                                    ->select('quarter','target','achieved')
                                    ->where('Oid', $objective_id)
                                    ->whereNotNull('year')
                                    ->where('frequency','Monthly')
                                    ->get();

                $total_listed_months = array();
                for ($index = $month_index; $index < count($month_list); $index++) {
                    $listed_months = $frm_year.'/'.$month_list[$index];
                    array_push($total_listed_months,$listed_months);

                    if($index==$to_month_index && $frm_year==$to_year){
                        break;
                    }

                    if ($index == count($month_list)-1) {
                        $index = -1;
                        $frm_year++;
                    }

                    if ($count == 13) {
                        break;
                    }
                    $count++;
                }


                foreach($total_listed_months as $total_listed_month){
                    $target_entry = "";
                    $achieved_entry = "";
                    $entry_list = collect([]);
                    foreach($reports as $report){
                    $report_quarter = preg_replace('/\s+/', '', $report->quarter);
                    if($report_quarter==$total_listed_month){
                            $target_entry = $report->target;
                            $achieved_entry = $report->achieved;
                            $entry_list->push($target_entry);
                            $entry_list->push($achieved_entry);

                    }
                    }
                    $graph_collection->put($total_listed_month, $entry_list);
                }

                $graph_display_months = array();
                foreach($graph_collection->keys()->all() as $graphmonths){
                    array_push($graph_display_months,$graphmonths);
                }

                return response()->json([
                    'status' => 200,
                    'graph_display_months'=> $graph_display_months,
                    'graph_collection'=>$graph_collection,
                    'total_listed_months'=>$total_listed_months,

                ]);
            }
        }

    }

    public function selectquarterfreqgraph(Request $request)
    {
        if ($request->ajax()) {
            if (empty($request->quarter_to_select)) {
                $objective_id = $request->objective_id;
                $current_year = Date('Y');
                $reports = DB::table('objreport')
                                    ->select('quarter','target','achieved')
                                    ->where('Oid', $objective_id)
                                    ->whereNotNull('year')
                                    ->where('frequency','Quarterly')
                                    ->get();

                $month_list = ['Jan-Mar','Apr-Jun','Jul-Sep','Oct-Dec'];

                $count = 1;
                $graph_collection = collect();
                $total_listed_quarters = array();
                for ($index = 0; $index < count($month_list); $index++) {
                    $listed_quarter = $current_year.'/'.$month_list[$index];
                    array_push($total_listed_quarters,$listed_quarter);
                    if ($count == 13) {
                        break;
                    }
                    $count++;
                }

                foreach($total_listed_quarters as $total_listed_quarter){
                    $target_entry = "";
                    $achieved_entry = "";
                    $entry_list = collect([]);
                    foreach($reports as $report){
                    $report_quarter = preg_replace('/\s+/', '', $report->quarter);
                    if($report_quarter==$total_listed_quarter){
                            $target_entry = $report->target;
                            $achieved_entry = $report->achieved;
                            $entry_list->push($target_entry);
                            $entry_list->push($achieved_entry);

                    }
                    }
                    $graph_collection->put($total_listed_quarter, $entry_list);
                }

                $quarterlist= '';
                $graph_display_quarters = array();
                foreach($graph_collection->keys()->all() as $graphquarters){
                        $quarterlist = explode("/",$graphquarters);
                        if($quarterlist[1]=='Jan-Mar'){
                            $pass_value = 'Q1'. " " .$quarterlist[0];
                        }
                        else if($quarterlist[1]=='Apr-Jun'){
                            $pass_value = 'Q2'. " " .$quarterlist[0];
                        }
                        else if($quarterlist[1]=='Jul-Sep'){
                            $pass_value = 'Q3'. " " .$quarterlist[0];
                        }
                        else if($quarterlist[1]=='Oct-Dec'){
                            $pass_value = 'Q4'. " " .$quarterlist[0];
                        }

                    array_push($graph_display_quarters,$pass_value);
                }

                return response()->json([
                                        'status' => 200,
                                        'graph_display_quarters'=> $graph_display_quarters,
                                        'graph_collection'=>$graph_collection,
                                        'total_listed_quarter'=>$total_listed_quarter,
                                    ]);


            }
            else{
                $objective_id = $request->objective_id;
                $frm_quarter = preg_replace('/\s+/', '', $request->quarter_frm_select);
                $frm_quarter_array = explode('/',$frm_quarter);
                $frm_year = $frm_quarter_array[0];
                $frm_month = $frm_quarter_array[1];

                $to_quarter = preg_replace('/\s+/', '', $request->quarter_to_select);
                $to_quarter_array = explode('/',$to_quarter);
                $to_year = $to_quarter_array[0];
                $to_month = $to_quarter_array[1];

                $month_list = ['Jan-Mar','Apr-Jun','Jul-Sep','Oct-Dec'];

                $quarter_index = array_search($frm_month,$month_list);
                $next_quarter_index = $quarter_index + 1;

                $to_quarter_index = array_search($to_month,$month_list);

                $next_to_quarter_index = $to_quarter_index + 1;

                $count = 1;
                $graph_collection = collect();

                $reports = DB::table('objreport')
                                    ->select('quarter','target','achieved')
                                    ->where('Oid', $objective_id)
                                    ->whereNotNull('year')
                                    ->where('frequency','Quarterly')
                                    ->get();

                $total_listed_quarters = array();
                for ($index = $quarter_index; $index < count($month_list); $index++) {
                    $listed_months = $frm_year.'/'.$month_list[$index];
                    array_push($total_listed_quarters,$listed_months);

                    if($index==$to_quarter_index && $frm_year==$to_year){
                        break;
                    }

                    if ($index == count($month_list)-1) {
                        $index = -1;
                        $frm_year++;
                    }

                    if ($count == 13) {
                        break;
                    }
                    $count++;
                }


                foreach($total_listed_quarters as $total_listed_quarter){
                    $target_entry = "";
                    $achieved_entry = "";
                    $entry_list = collect([]);
                    foreach($reports as $report){
                    $report_quarter = preg_replace('/\s+/', '', $report->quarter);
                    if($report_quarter==$total_listed_quarter){
                            $target_entry = $report->target;
                            $achieved_entry = $report->achieved;
                            $entry_list->push($target_entry);
                            $entry_list->push($achieved_entry);

                    }
                    }
                    $graph_collection->put($total_listed_quarter, $entry_list);
                }

                $quarterlist= '';
                $graph_display_quarters = array();
                foreach($graph_collection->keys()->all() as $graphquarters){
                        $quarterlist = explode("/",$graphquarters);
                        if($quarterlist[1]=='Jan-Mar'){
                            $pass_value = 'Q1'. " " .$quarterlist[0];
                        }
                        else if($quarterlist[1]=='Apr-Jun'){
                            $pass_value = 'Q2'. " " .$quarterlist[0];
                        }
                        else if($quarterlist[1]=='Jul-Sep'){
                            $pass_value = 'Q3'. " " .$quarterlist[0];
                        }
                        else if($quarterlist[1]=='Oct-Dec'){
                            $pass_value = 'Q4'. " " .$quarterlist[0];
                        }

                    array_push($graph_display_quarters,$pass_value);
                }

                return response()->json([
                    'status' => 200,
                    'graph_display_quarters'=> $graph_display_quarters,
                    'graph_collection'=>$graph_collection,
                    'total_listed_quarter'=>$total_listed_quarter,

                ]);
            }
        }

    }

    public function updateCAR(Request $request, $id)
    {
        $objective = Objective::where('Oid', $id)->firstOrFail();
        abort_unless(app(\App\Services\ModuleWorkflowAccess::class)->objective($objective, 'report'), 403);
        $CAR = $request->validate(['CAR' => 'present|nullable|string|max:255'])['CAR'];
        DB::table('objectives')->where('Oid', $id)->update(['CAR' => $CAR]);
        //inserting values to activity table superadmin
        $activity = "Objective CAR value is Updated with " . $CAR . " where Objective Id" . $id;
        $date = Carbon::now()->toDateTimeString();
        $date = Carbon::parse($date);
        $now = Carbon::now()->format('Y-m-d H:i:s');
        $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user', 'created_at' => $now, 'updated_at' => $now);
        ViewActivity::insert($datas);
        //end of superadmin code
        $models = DB::table('modenadisable')->First();
        return redirect()->back()->with('model', $models);
    }

    public function close()
    {
        if (isset($_GET['val'])) {
            $id = $_GET['val'];
            $departments = Departments::all();

            $mr = DB::table('representatives')->pluck('email');
            $models = DB::table('modenadisable')->First();
            return view('user.objectives.close')->withId($id)->withDepartments($departments)->withmr($mr)->with('model', $models);
        }
    }
    public function closing(Request $req)
    {
        $d = $req->input('close');
        $CAR = $req->input('CAR');
        $now = Carbon::now()->format('Y-m-d H:i:s');
        $id = $req->input('id');
        if ($d == 2) {
            $data = array('status' => 'Achieved');

            //inserting values to activity table superadmin code
            $activity = "Objective closed with Status  Updated to Achieved Objective Id" . $id;
            $date = Carbon::now()->toDateTimeString();
            $date = Carbon::parse($date);
            $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user', 'created_at' => $now, 'updated_at' => $now);
            ViewActivity::insert($datas);
            //end of superadmin code
        } else {
            $data = array('status' => 'Not Achieved', 'CAR' => $CAR);
        }

        DB::table('objectives')
            ->where('Oid', $id)
            ->update($data);

        //inserting values to activity table superadmin code
        $activity = "Objective closed with Status  Updated to Not Achieved Objective Id" . $id;
        $date = Carbon::now()->toDateTimeString();
        $date = Carbon::parse($date);
        $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user', 'created_at' => $now, 'updated_at' => $now);
        Viewactivity::insert($datas);
        //end of superadmin code

        $models = DB::table('modenadisable')->First();
        $departments = DB::table('departments')->pluck('departmentname');
        return redirect('/user/objectives/folders')->with('model', $models)->with('departments', $departments);
    }

    public function achieved()
    {
        $data1 = array();
        $data = DB::table('objectives')->where('department', Session::get('objdept'))
            ->whereIn('status', ['Achieved'])
            ->get();
        if (count($data) > 0) {
            foreach ($data as $d1) {
                if (!Session::get('year') || substr($d1->tardate, 0, 4) === (string)Session::get('year')) {
                    $data1[] = $d1;
                }
            }
        }

        $status = DB::table('objectives')->get();
        $departments = DB::table('departments')->get();
        $mr = DB::table('representatives')->pluck('email');
        $md = DB::table('managements')->pluck('email');
        $models = DB::table('modenadisable')->First();
        return view('user.objectives.achieved')->with('data1', $data1)->withDepartments($departments)->withMr($mr)->withMd($md)->with('model', $models);
    }
    public function notachieved()
    {
        $data2 = array();
        $data = DB::table('objectives')->where('department', Session::get('objdept'))
            ->whereIn('status', ['Not Achieved'])
            ->get();
        if (count($data) > 0) {
            foreach ($data as $d1) {
                if (!Session::get('year') || substr($d1->tardate, 0, 4) === (string)Session::get('year')) {
                    $data2[] = $d1;
                }
            }
        }
        $status = DB::table('objectives')->get();
        $departments = DB::table('departments')->get();
        $mr = DB::table('representatives')->pluck('email');
        $md = DB::table('managements')->pluck('email');
        $models = DB::table('modenadisable')->First();
        return view('user.objectives.notachieved')->with('data2', $data2)->withDepartments($departments)->withMr($mr)->withMd($md)->with('model', $models);
    }
    public function my_obj()
    {
        $departments = DB::table('departments')->get();
        foreach ($departments as $d) {
            if ($d->hod == Auth::user()->email) {
                $dep = $d->departmentname;
            }

        }
        $dep = $d->departmentname;
        $data3 = array();
        $data = DB::table('objectives')->where('department', Session::get('objdept'))
            ->where('department', $dep)
            ->get();
        if (count($data) > 0) {
            foreach ($data as $d1) {
                if (!Session::get('year') || substr($d1->tardate, 0, 4) === (string)Session::get('year')) {
                    $data3[] = $d1;
                }
            }
        }
        $status = DB::table('objectives')->get();

        $mr = DB::table('representatives')->pluck('email');
        $md = DB::table('managements')->pluck('email');
        $models = DB::table('modenadisable')->First();
        return view('user.objectives.my_obj')->with('data3', $data3)->withDepartments($departments)->withMr($mr)->withMd($md)->with('model', $models);
    }
    public function search(Request $req)
    {

        $status = DB::table('objectives')->get();
        $departments = DB::table('departments')->get();
        $mr = DB::table('representatives')->pluck('email');
        $md = DB::table('managements')->pluck('email');
        // --------------------achieved-------------
        $data1 = DB::table('objectives')
            ->whereIn('status', ['Achieved'])
            ->paginate(100);
        //  ---------------Not achieved-----------
        $data2 = DB::table('objectives')
            ->whereIn('status', ['Not Achieved'])
            ->paginate(100);
        //-----------------My objectives

        $deptm = null;
        $deptm = Auth::user()->deptid;

        $data3 = DB::table('objectives')
            ->where('department', $deptm)
            ->paginate(100);

        //---------------------Objectives report

        $ldate = date('Y-m-d');
        $date1 = date('Y-03-01');
        $date2 = date('Y-06-01');

        $date4 = date('Y-12-01');
        if ($ldate <= $date1) {
            $data4 = DB::table('objectives')
                ->where('frequency', '=', 'Quarterly')
                ->whereIn('status', ['Approved'])
                ->paginate(100);
        } else if ($ldate <= $date4 && $ldate >= $date1) {
            $data4 = DB::table('objectives')
                ->whereIn('frequency', ['Quarterly', 'Half yearly'])
                ->whereIn('status', ['Approved'])
                ->paginate(100);
        } else if ($ldate >= $date4) {
            $data4 = DB::table('objectives')
                ->whereIn('frequency', ['Quarterly', 'Half yearly', 'Yearly'])
                ->whereIn('status', ['Approved'])
                ->paginate(100);
        }

        //------------------search---------------
        $departmentname = DB::table('departments')->pluck('departmentname');
        $keyword = $req->input('keyword');

        $data = DB::table('objectives')
            ->where(function ($query) use ($req) {
                $query

                    ->where('department', '=', $req->input('keyword'))
                    ->orWhere('objectives', '=', $req->input('keyword'))
                    ->orWhere('description', '=', $req->input('keyword'))
                    ->orWhere('responsibility', '=', $req->input('keyword'))
                    ->orWhere('fromdate', '=', $req->input('keyword'))
                    ->orWhere('todate', '=', $req->input('keyword'))
                    ->orWhere('methodology', '=', $req->input('keyword'))
                    ->orWhere('resources', '=', $req->input('keyword'))
                    ->orWhere('remarks', '=', $req->input('keyword'))
                    ->orWhere('proposal', '=', $req->input('keyword'))
                    ->orWhere('higherremarks', '=', $req->input('keyword'))
                    ->orWhere('higherproposal', '=', $req->input('keyword'))
                    ->orWhere('created_at', '=', $req->input('keyword'))
                    ->orWhere('otarget', '=', $req->input('keyword'))
                    ->orWhere('span', '=', $req->input('keyword'))
                    ->orWhere('status', '=', $req->input('keyword'))

                    ->orWhere('tardate', '=', $req->input('keyword'))
                    ->orWhere('reviewed_at', '=', $req->input('keyword'))
                    ->orWhere('frequency', '=', $req->input('keyword'));
            })
            ->paginate(100)
            ->setpath('');

        $data->appends(array(
            'department' => $req->input('keyword'),
        ));

        $models = DB::table('modenadisable')->First();
        $departments = DB::table('departments')->pluck('departmentname');
        return view('user.objectives.folder', compact('data', 'data1', 'data2', 'data3', 'data4', 'departments', 'mr', 'md'))->with('model', $models)->with('departments', $departments);
    }
    //delete request
    public function delete(Request $request)
    {
        $id = $request->validate(['val' => 'required|integer|min:1'])['val'];
        DB::transaction(function () use ($id, $request) {
            $record = Objective::where('Oid', $id)->lockForUpdate()->firstOrFail();
            abort_unless(app(\App\Services\ModuleWorkflowAccess::class)->objective($record, 'delete'), 403);
            DB::table('objreport')->where('Oid', $id)->delete();
            DB::table('objectives')->where('Oid', $id)->delete();
            $actor = $request->user();
            $now = now();
            ViewActivity::insert(['activity' => 'Objective removed: '.$record->objectives, 'name' => $actor->name,
                'email' => $actor->email, 'type' => 'user', 'date' => $now->toDateString(), 'time' => $now->toTimeString(),
                'created_at' => $now, 'updated_at' => $now]);
        });
        return redirect()->route('objectives.portfolio')->with('msg', 'Objective removed.');
    }

    public function ajaxReview(Request $request)
    {
        return $this->bulkDecision($request, 'review');
    }

    public function ajaxApprove(Request $request)
    {
        return $this->bulkDecision($request, 'approve');
    }

    private function bulkDecision(Request $request, string $action): array
    {
        $ids = $request->validate(['ids' => 'required|array|min:1|max:200', 'ids.*' => 'required|integer|min:1|distinct'])['ids'];
        sort($ids, SORT_NUMERIC);
        $decision = app(\App\Services\ObjectiveDecision::class);
        $statuses = DB::transaction(function () use ($ids, $decision, $action) {
            $statuses = [];
            foreach ($ids as $id) $statuses[$id] = $decision->save((int) $id, $action, true);
            return $statuses;
        });
        return ['data' => $statuses, 'error' => null];
    }

    private function objectiveAssignees(array $ids, string $role): array
    {
        $ids = array_map(fn ($id) => trim((string) $id), $ids);
        if (!$ids || count($ids) > 100 || count(array_unique($ids)) !== count($ids)
            || count(array_filter($ids, fn ($id) => preg_match('/^[1-9][0-9]*$/D', $id))) !== count($ids)
            || User::whereIn('id', $ids)->where('is_email_verified', true)->where('approved', true)
                ->whereIn('id', UserGate::where('key', 'objective-'.$role)->select('users_id'))->count() !== count($ids)) {
            throw \Illuminate\Validation\ValidationException::withMessages([$role => 'Choose active, verified users with the objective '.$role.' role.']);
        }
        return $ids;
    }

    private function replaceObjectiveAssignment(int $id, string $role, string $people): array
    {
        return DB::transaction(function () use ($id, $role, $people) {
            $record = Objective::where('Oid', $id)->lockForUpdate()->firstOrFail();
            abort_unless(app(\App\Services\ModuleWorkflowAccess::class)->objective($record, 'assign'), 403);
            $reviewers = $role === 'reviewer';
            abort_unless(in_array($record->status, $reviewers ? ['Review Pending', 'Resubmit'] : ['Reviewed'], true), 409,
                'This objective has already moved to another stage.');
            $ids = $this->objectiveAssignees(explode(',', $people), $role);
            if ((!$reviewers && count($ids) !== 1) ||
                ($reviewers && !app(\App\Services\ObjectiveDecision::class)->pendingReviewers($record, $ids))) {
                throw \Illuminate\Validation\ValidationException::withMessages([$role =>
                    $reviewers ? 'Assign at least one reviewer who has not completed this review.' : 'Choose exactly one approver.']);
            }
            $column = $reviewers ? 'reviewers' : 'approver';
            $assignment = implode(',', $ids);
            $changed = (string) $record->$column !== $assignment;
            if ($changed) DB::table('objectives')->where('Oid', $id)->update([$column => $assignment]);
            return [$record, $assignment, $changed];
        });
    }

    public function changeApprover(Request $req)
    {
        $input = $req->validate(['Oid' => 'required|integer|min:1', 'approver' => 'required|string|max:1200']);
        [$objective, $approver, $obj] = $this->replaceObjectiveAssignment((int) $input['Oid'], 'approver', $input['approver']);
        if ($obj) {

                $mails = EmailNotification::where('module','objectives')
                        ->where('item','Objective Approver Changed')
                        ->where('is_blocked',false)
                        ->first();
                if($mails){
                    $emaildata = array(
                        'department' => DB::table('departments')->where('id',$objective->department)->value('departmentname'),
                        'objectives' => $objective->objectives,
                        'description' => $objective->description,
                        'targetdate' => date('d-m-Y',strtotime($objective->tardate)),
                        'objective_id' => $objective->objective_id,
                        'objective_record_id'=>$objective->Oid,
                        'item' => $mails->item,
                        'email_content' => $mails->email_content,
                        'status' => $objective->status,
                    );
                    //sending mail when Objective approve successfully
                    $app = User::where('id',$approver)->where('is_email_verified',true)->value('email');
                    if($app){
                        \App\Services\ModuleMailer::send($app,new ObjectiveApproverChanged($emaildata),'objectives');
                    }
                    $userdatas1 = EmailNotificationsUserDetails::where('notification_id',$mails->id)->get();
                    if(count($userdatas1) > 0)
                    {
                        $adminaddedusers = $userdatas1->pluck('user_id')->toArray();
                        $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                        if(count($userdatas)>0){
                            \App\Services\ModuleMailer::send($userdatas,new ObjectiveApproverChanged($emaildata),'objectives');
                        }
                    }
                }else{
                    Session::flash('errmsg', 'Mail Sending Blocked for Objective Approver Changed');
                }
            }
        return ['error' => null];
    }
    public function changeReviewer(Request $req)
    {
        $input = $req->validate(['Oid' => 'required|integer|min:1', 'reviewer' => 'required|string|max:1200']);
        [$objective, $rev, $obj] = $this->replaceObjectiveAssignment((int) $input['Oid'], 'reviewer', $input['reviewer']);
        if ($obj) {

                $mails = EmailNotification::where('module','objectives')
                        ->where('item','Objective Reviewer Changed')
                        ->where('is_blocked',false)
                        ->first();
                if($mails){
                    $emaildata = array(
                        'department' => DB::table('departments')->where('id',$objective->department)->value('departmentname'),
                        'objectives' => $objective->objectives,
                        'description' => $objective->description,
                        'targetdate' => date('d-m-Y',strtotime($objective->tardate)),
                        'objective_id' => $objective->objective_id,
                        'objective_record_id'=>$objective->Oid,
                        'item' => $mails->item,
                        'email_content' => $mails->email_content,
                        'status' => $objective->status,
                    );
                    //sending mail when Objective approve successfully
                    $reviewers = User::whereIn('id',explode(',',$rev))->pluck('email')->toArray();
                    if(count($reviewers)>0){
                        \App\Services\ModuleMailer::send($reviewers,new ObjectiveReviewerChanged($emaildata),'objectives');
                    }
                    $userdatas1 = EmailNotificationsUserDetails::where('notification_id',$mails->id)->get();
                    if(count($userdatas1) > 0)
                    {
                        $adminaddedusers = $userdatas1->pluck('user_id')->toArray();
                        $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                        if(count($userdatas)>0){
                            \App\Services\ModuleMailer::send($userdatas,new ObjectiveReviewerChanged($emaildata),'objectives');
                        }
                    }
                }else{
                    Session::flash('errmsg', 'Mail Sending Blocked for Objective Reviewer Changed');
                }
            }

        return ['error' => null];
    }
    public function displayobjectivegroupnameajax(Request $request)
    {
        $obj_category_name = $request->input('obj_category_name');
        $obj_names = ObjectiveCategoryDetails::where('objective_category', $obj_category_name)->pluck('objective_name');
        return response()->json([
                'status'=>200,
                'objnames'=>$obj_names,
            ]);
    }

    public function displayobjectivegroupdetailsajax(Request $request)
    {
        $obj_name = $request->input('obj_name');
        $category_name = $request->input('category_name');
        $obj_desp = ObjectiveCategoryDetails::where('objective_category',$category_name)->where('objective_name',$obj_name)->value('objective_description');
        $obj_target = ObjectiveCategoryDetails::where('objective_category',$category_name)->where('objective_name',$obj_name)->value('objective_target');
        $obj_unit = ObjectiveCategoryDetails::where('objective_category',$category_name)->where('objective_name',$obj_name)->value('objective_unit');
        $obj_method = ObjectiveCategoryDetails::where('objective_category',$category_name)->where('objective_name',$obj_name)->value('objective_methodology');
        $obj_resource = ObjectiveCategoryDetails::where('objective_category',$category_name)->where('objective_name',$obj_name)->value('objective_resources');

        return response()->json([
            'status'=>200,
            'obj_desp'=>$obj_desp,
            'obj_target'=>$obj_target,
            'obj_unit'=>$obj_unit,
            'obj_method'=>$obj_method,
            'obj_resource' => $obj_resource,
        ]);

    }

     /**
     * Display the detail popup when click "View" button
     *
     * @param $id
     * @return JsonResponse
     * @throws Throwable
     */
    public function show($id): JsonResponse
    {
        $responseData = [];

        try {
            $value = Objective::with([
                'responsiblePersonName', 'responsiblePersonEmail',
                'dep','division','area','approverDetails','creator','approvedBy','objectiveTypes'
                ])
                ->where('Oid', $id)->first();
            $models = DB::table('modenadisable')->first();
            abort_unless($value, 404);
            $recordView = app(\App\Services\ObjectiveViewData::class)->forRecord($value);
            $responseData['view'] = \view('user.objectives._viewDetailsModal', compact(
                'value', 'models', 'recordView',
            ))->render();
            $responseData['id'] = $id;
            $responseData['success'] = true;
        } catch (\Exception $exception) {
            Log::error($exception);
            $responseData['msg'] = 'Unable to open this objective.';
            $responseData['success'] = false;
        }

        return response()->json($responseData);
    }

    public function detail($id)
    {
        $model = DB::table('modenadisable')->First();
        $objective = Objective::with('objectiveTypes', 'dep','division','area','approverDetails','creator','approvedBy')->where('Oid', $id)->first();
        abort_unless($objective, 404);
        $recordView = app(\App\Services\ObjectiveViewData::class)->forRecord($objective);
        $scheduleReports=DB::table('objreport')->where('Oid',$objective->Oid)->get();
        $performance = app(\App\Services\ObjectivePerformanceService::class)->present($objective,$scheduleReports);
        return view('user.objectives.detail', compact('model', 'objective', 'recordView', 'performance','scheduleReports'));
    }

    public function exportPdf($id)
    {
        $clientDetails = ClientDetail::first();
        $objective = Objective::with('objectiveTypes', 'dep','division','area','approverDetails','creator','approvedBy')->where('Oid', $id)->first();
        abort_unless($objective, 404);
        $recordView = app(\App\Services\ObjectiveViewData::class)->forRecord($objective);
        $pdf = \PDF::loadView('user.objectives.detail_pdf',compact('objective', 'clientDetails', 'recordView'));
        return $pdf->download('detail_' . $objective->objective_id . '.pdf');
    }

    public function exportData(Request $request)
    {
        $format = $request->format;
        $ids = $request->ids;
        $headers = $request->headings;
        $contextData = $request->contextData;

        $contextData = [
            'department' => $contextData['department'],
            'division' => $contextData['division'] ? Division::find($contextData['division'])->name : $contextData['division'],
            'subDivision' => $contextData['subDivision'] ? Area::find($contextData['subDivision'])->name : $contextData['subDivision']
        ];
        return ObjectiveExportHelper::exportData($ids, $headers, $format, $contextData);
    }
}

