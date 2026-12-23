<?php

namespace App\Http\Controllers;

use App;
use App\Admin;
use App\AuditRootCauseCorrectiveActionDetail;
use App\Categories;
use App\Departments;
use App\Hse;
use App\HseCategory;
use App\HseIssue;
use App\Mail\HSEAddIssue;
use App\Mail\HSEImplementationStatus;
use App\Mail\HSEIssueClosed;
use App\Mail\HSEProposed;
use App\Mail\HSEResponseNotification;
use App\Mail\HSEResponsibilityChanged;
use App\Mail\HSEReviewStatusFoundNotOK;
use App\Mail\HSEReviewStatusFoundOK;
use App\Mail\HSEUpdated;
use App\ModenaDisable;
use App\Modpageload;
use App\Multiplehseissue;
use App\Risk;
use App\Type;
use App\User;
use App\UserGate;
use App\ViewActivity;
use Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Session;
use Validator;
use App\EmailNotification;
use App\EmailNotificationsUserDetails;

use function PHPSTORM_META\map;

class HseObservationController extends Controller
{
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
        return view('user.hseobservation.home');
    }
    public function addissue()
    {
        $categories = HseCategory::get();
        $departments = Departments::where('is_active',true)->get();
        $type = DB::table('hsetypes')->get();
        $user = User::where('approved',true)->orderBy('name')->get();
        $models = ModenaDisable::First();

        return view('user.hseobservation.addissue')->with([
            'categories' => $categories,
            'departments' => $departments,
            'type' => $type,
            'user' => $user,
            'model' => $models,
        ]);
    }
    public function insertissue(Request $req, \App\Services\AttachmentFiles $attachments)
    {
        $v = Validator::make($req->all(), [
            'duedate' => 'required|date',
            'department' => 'required'
        ]);
        if ($v->fails()) {
            $models = ModenaDisable::First();
            return redirect()->back()->withErrors($v->errors())->withInput()->with('model', $models);
        } else {
            $postdate = date('d-m-Y h:i:s A', time());
            $categoryId = $req->input('category');
            $category = HseCategory::find($categoryId);
            $category = $category ? $category->categoryname : 'No Category';
            $approvement = "yes";
            $processstage = "Awaiting actions";
            $status = "open";
            $approvedby = Auth::user()->employeeid;
            $area = $req->input('area');
            $type = $req->input('type');
            $department = $req->input('department');
            $departmentname = Departments::where('id', $department)->value('departmentname');
            $division = $req->input('division')??'0';
            $sub_div = $req->input('sub_div')??'0';
            $title = $req->input('title');
            $observation = $req->input('observation');
            $agreedaction = $req->input('agreedaction');
            $due_date = $req->input('duedate');
            if ($req->frequency) {
                $freq = $req->input('frequency');
                $frequency = implode(',', $freq);
            } else {
                $frequency = null;
            }

            $resp = $req->input('responsibility');
            if ($req->notification) {
                $notify = $req->input('notification');
                $notification = implode(',', $notify);
            } else {
                $notification = null;
            }

            $postedby = $req->input('postedby');
            $exist = HseIssue::where('category_id', $categoryId)->orderBy('id', 'desc')->first();
            if ($exist) {
                $c = $exist->count;
                $count = $c + 1;
            } else {
                $count = "1";
            }
            $data4 = array(
                'postdate' => $postdate,
                'count' => $count,
                'category' => $category,
                'category_id' => $categoryId,
                'type' => $type,
                'department' => $department,
                'division_id' => $division,
                'area_id' => $sub_div,
                'title' => $title,
                'area' => $area,
                'observation' => $observation,
                'duedate' => $due_date,
                'frequency' => $frequency,
                'agreedaction' => $agreedaction,
                'postedby' => $postedby,
                'responsibility' => $resp,
                'notification' => $notification,
                'approvement' => $approvement,
                'processstage' => $processstage,
                'approvedby' => $approvedby,
                'status' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            );
            $year = date('Y');
            $data4['issueid'] = 'PENDING-'.bin2hex(random_bytes(6));
            $data4['year'] = $year;
            $d = $attachments->save($req, ['issue_file'], public_path('storage/issue_hse'),
                function (array $names) use ($data4) {
                    $files = $names['issue_file'] ?? [];
                    $issue = HseIssue::create($data4 + ['file' => $files ? implode(',', $files) : 'NULL']);
                    $issue->forceFill(['issueid' => $issue->register_reference])->save();
                    $reviewDate = date('Y-m-d', strtotime($issue->postdate));
                    HseIssue::where('id', $issue->id)->update(['Monthlyfreq' => $reviewDate, 'Weeklyfreq' => $reviewDate]);
                    foreach ($files as $file) {
                        DB::table('multiplehseissues')->insert(['id' => $issue->id, 'issue_file' => $file]);
                    }
                    return $issue;
                });
            $activity = 'An issue is added with title '.$title;
            $now = Carbon::now();
            ViewActivity::insert([
                'name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $now->toDateString(),
                'time' => $now->toTimeString(), 'activity' => $activity, 'type' => 'admin',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $id = $d->id;
            $postedby = $d->postedby;
            $name = Auth::user()->name;
            $typename = DB::table('hsetypes')->where('id',$d->type)->value('hsetype');
            $hse_respon_emails = EmailNotification::where('module', 'hse')
                ->where('item', 'HSE Response Notification')
                ->where('is_blocked', false)
                ->first();
            if ($hse_respon_emails) {
                // Sending Mail(Responsibility Notification) To responsibile HOD
                $mailData = array(
                    'issueid' => $d->issueid,
                    'name' => $name,
                    'email_content' => $hse_respon_emails->email_content,
                    'item' => $hse_respon_emails->item,
                    'type' => $typename,
                    'department' => $departmentname,
                    'duedate' => $d->duedate ? date("d/m/Y", strtotime($d->duedate)) : '',
                );
                if ($notification) {
                    $noti = getNonDeletedUsersEmail(explode(',', $notification));
                    try{
                        \App\Services\ModuleMailer::sendAfterSave($noti, new HSEResponseNotification($mailData), 'hseobservation');
                    }catch(\Exception $e){
                        Log::info('Mail not sent to '.implode(',',$noti).' for issueid '.$d->issueid);
                    }
                }

                //sending mail for participants and management participants
                $hse_respon_userdatas = EmailNotificationsUserDetails::where('notification_id', $hse_respon_emails->id)->get();
                if (count($hse_respon_userdatas) > 0) {
                    $adminaddedusers = $hse_respon_userdatas->pluck('user_id')->toArray();
                    $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                    if (count($userdatas) > 0) {
                        try{
                            \App\Services\ModuleMailer::sendAfterSave($userdatas, new HSEResponseNotification($mailData), 'hseobservation');
                        }catch(\Exception $e){
                            Log::info('Mail not sent to '.implode(',',$userdatas).' for issueid '.$d->issueid);
                        }
                    }
                }
            } else {
                Session::flash('msg', 'Mail Sending Blocked for HSE Response Notification');
            }
            // Sending Mail(AddIssue Notification) To Other HOD
            $hse_add_emails = EmailNotification::where('module', 'hse')
                ->where('item', 'HSE Issue Added')
                ->where('is_blocked', false)
                ->first();
            if ($hse_add_emails) {
                $mailData = array(
                    'issueid' => $d->issueid,
                    'name' => $name,
                    'email_content' => $hse_add_emails->email_content,
                    'item' => $hse_add_emails->item,
                    'type' => $typename,
                    'department' => $departmentname,
                    'duedate' => $d->duedate ? date("d/m/Y", strtotime($d->duedate)) : '',
                );
                if ($resp) {
                    try{
                        \App\Services\ModuleMailer::sendAfterSave($resp, new HSEAddIssue($mailData), 'hseobservation');
                    }catch(\Exception $e){
                        Log::info('Mail not sent to responsible person for issueid '.$d->issueid);
                    }
                }
                //sending mail for participants and management participants
                $hse_add_userdatas = EmailNotificationsUserDetails::where('notification_id', $hse_add_emails->id)->get();
                if (count($hse_add_userdatas) > 0) {
                    $adminaddedusers = $hse_add_userdatas->pluck('user_id')->toArray();
                    $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                    if (count($userdatas) > 0) {
                        try{
                            \App\Services\ModuleMailer::sendAfterSave($userdatas, new HSEAddIssue($mailData), 'hseobservation');
                        }catch(\Exception $e){
                            Log::info('Mail not sent to '.implode(',',$userdatas).' for issueid '.$d->issueid);
                        }
                    }
                }
            } else {
                Session::flash('msg', 'Mail Sending Blocked for Add HSE Issue');
            }
            Session::flash('msg', "Issue submitted successfully");
            $models = ModenaDisable::First();

            return redirect()->back()->with('model', $models);
        }
    }
    public function viewlist(?string $type = null)
    {
        $today = date('Y-m-d');
        //below is superadmin related codes
        $hse = Modpageload::where('id', 1)->get();
        if (sizeof($hse) == 0) {
            Modpageload::insert(['id' => 1, 'hse' => 1]);
        } else {
            $hse = Modpageload::where('id', 1)->First();
            $hse->hse += 1;
            $hse->save();
            //Modpageload::update(['hse'=> $hse->hse]);
        }
        //end of superadmin codes
        //Assessment
        $issuedocs = DB::table('multiplehseissues')->get();
        $actiondocs = DB::table('multiplehseactions')->get();
        $issues = HseIssue::with(['approvedByHse', 'hseCategory', 'departmentHse', 'postedBy', 'closedByHse', 'responsible', 'division', 'subdiv'])->where(function ($query) use ($type) {
            if ($type != 'awaiting' && $type != 'proposed') {
                $query->where('status', 'open');
            }
            })->where(function ($query) use ($type) {
                $hsetypes = DB::table('hsetypes')->pluck('id','hsetype')->toArray();
                if (in_array($type,array_keys($hsetypes))) {
                    $query->where('type', $hsetypes[$type]);
                }
            })->where(function ($query) use ($type, $today) {
                if ($type == 'due') {
                    $query->where('duedate', '<', $today);
                }
            })->where(function ($query) use ($type) {
                if ($type == 'awaiting') {
                    $query->wherein('processstage', array('Approved', 'Awaiting actions'));
                } else if ($type == 'proposed') {
                    $query->where('processstage', 'Actions Proposed');
                } else if ($type == 'closure') {
                    $query->where('processstage', 'Actions Completed');
                }
            })->where('category', '!=', 'Near Miss')
            ->when(request()->boolean('management_decision'), function ($query) {
                \App\Services\ManagementReviewInputs::agedSafetyActions($query, 'duedate', today('Asia/Riyadh'));
            })
            ->orderBy('id', 'desc')
            ->get();
        $overviewScope = request()->query('overview_scope');
        if (in_array($overviewScope, ['open', 'overdue', 'in-review', 'awaiting', 'awaiting-closure'], true)) {
            $overview = new \App\Services\SafetyOverview('hseobservation');
            $issues = $overview->filterDepartment($issues, request()->query('department'));
            $issues = $overview->filterCreatedYear($issues, request()->query('opened_year'));
            if ($overviewScope === 'awaiting') {
                $issues = $issues->where('processstage', 'Awaiting actions');
            } else {
                $group = ['overdue' => 'overdue', 'in-review' => 'review', 'awaiting-closure' => 'closure'][$overviewScope] ?? null;
                $issues = $overview->filterQueue($issues, $group);
            }
            $issues = $issues->values();
        }
        foreach ($issues as $dat) {
            if ($dat->duedate > $today) {
                $freq = explode(',', $dat->frequency);
                foreach ($freq as $f) {
                    if ($f == 'Monthly' && $today == date("Y-m-d", strtotime($dat->Monthlyfreq . ' + 31 days'))) {
                        $Monthlyfreq = date('Y-m-d');
                        $data1 = array('Monthlyfreq' => $Monthlyfreq);
                        HseIssue::where('id', $dat->id)->update($data1);
                        $this->sendMailHse($dat->id);
                    } elseif ($f == 'Weekly' && $today == date("Y-m-d", strtotime($dat->Weeklyfreq . ' + 7 days'))) {
                        $Weeklyfreq = date('Y-m-d');
                        $data1 = array('Weeklyfreq' => $Weeklyfreq);
                        HseIssue::where('id', $dat->id)->update($data1);
                        $this->sendMailHse($dat->id);
                    } elseif ($f == '2 Days Before' && $today == date("Y-m-d", strtotime($dat->duedate . ' - 2 days')) && $dat->Dayfreq == '0') {
                        $Dayfreq = '1';
                        $data1 = array('Dayfreq' => $Dayfreq);
                        HseIssue::where('id', $dat->id)->update($data1);
                        $this->sendMailHse($dat->id);
                    }
                }
            }
        }
        $hsetypes = DB::table('hsetypes')->pluck('hsetype','id')->toArray();
        $alltypenames = implode(',', array_values($hsetypes));

        $processstages = ['Awaiting actions','Actions Proposed','Action Approved',
                           'Action Rejected','Need More Action','Actions Completed'
                         ];
        $allpstages = implode(',', $processstages);

        $yearvalues = HseIssue::select(DB::raw('YEAR(duedate) AS year'))->where('status','open')->distinct()->get()->toArray();
        $year_arr = array();
        foreach($yearvalues as $yearvalue)
        {
            array_push($year_arr,$yearvalue['year']);
        }
        sort($year_arr);
        $years = implode(',', array_unique($year_arr));

        $hsedepts = HseIssue::groupBy('department')->where('status','open')->pluck('department')->toArray();
        $dept = Departments::pluck('id')->toArray();
        $defaultDepartments = array_diff($hsedepts,$dept);
        $departmentDB = Departments::whereIn('id',array_diff($hsedepts,$defaultDepartments))->pluck('departmentname')->toArray();
        $departmentDB = array_merge($departmentDB,$defaultDepartments);
        $alldeptnames = implode(',',$departmentDB);

        $categoriesname = HseCategory::pluck('categoryname')->toArray();
        $allcategoriesname = implode(',',$categoriesname);

        $responsible_emails = HseIssue::groupBy('responsibility')->where('status','open')->pluck('responsibility')->toArray();
        $usernameslist = array();
        foreach($responsible_emails as $responsible_email)
        {
            $resp_names = User::where('email',$responsible_email)->value('name');
            if($resp_names){
                array_push($usernameslist,$resp_names);
            }
        }
        $allusernames = implode(',',$usernameslist);

        $models = ModenaDisable::First();

        return view('user.hseobservation.issues')->with([
            'issues' => $issues,
            'hsetypes' => $hsetypes,
            'alltypenames'=>$alltypenames,
            'allpstages'=>$allpstages,
            'years'=>$years,
            'alldeptnames'=>$alldeptnames,
            'allcategoriesname'=>$allcategoriesname,
            'allusernames'=>$allusernames,
            'issuedocs' => $issuedocs,
            'actiondocs' => $actiondocs,
            'model' => $models,
        ]);
    }
    private function sendMailHse($id){
        $hse_respon_emails = EmailNotification::where('module', 'hse')
                ->where('item', 'HSE Response Notification')
                ->where('is_blocked', false)
                ->first();
        $d = HseIssue::with('departmentHse')->find($id);
        $name = User::where('employeeid', $d->postedby)->value('name');
        $typename = DB::table('hsetypes')->where('id', $d->type)->value('hsetype');
        if ($hse_respon_emails) {
            // Sending Mail(Responsibility Notification) To responsibile HOD
            $mailData = array(
                'issueid' => $d->issueid,
                'name' => $name,
                'email_content' => $hse_respon_emails->email_content,
                'item' => $hse_respon_emails->item,
                'type' => $typename,
                'department' => $d->departmentHse? $d->departmentHse->departmentname : $d->department,
                'duedate' => $d->duedate ? date("d/m/Y", strtotime($d->duedate)) : '',
            );
            if ($d->responsibility) {
                $noti = getNonDeletedUsersEmail($d->responsibility);
                try{
                    \App\Services\ModuleMailer::sendAfterSave($noti, new HSEResponseNotification($mailData), 'hseobservation');
                }catch(\Exception $e){
                    Log::info('Mail not sent to '.$d->responsibility.' for issueid '.$d->issueid);
                }
            }

            //sending mail for participants and management participants
            $hse_respon_userdatas = EmailNotificationsUserDetails::where('notification_id', $hse_respon_emails->id)->get();
            if (count($hse_respon_userdatas) > 0) {
                $adminaddedusers = $hse_respon_userdatas->pluck('user_id')->toArray();
                $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                if (count($userdatas) > 0) {
                    try{
                        \App\Services\ModuleMailer::sendAfterSave($userdatas, new HSEResponseNotification($mailData), 'hseobservation');
                    }catch(\Exception $e){
                        Log::info('Mail not sent to '.implode(',',$userdatas).' for issueid '.$d->issueid);
                    }
                }
            }
        } else {
            Session::flash('msg', 'Mail Sending Blocked for HSE Response Notification');
        }
    }
    public function hseActionAttachment(Request $request, int $id, \App\Services\SafetyAttachmentUpload $upload, \App\Services\AttachmentFiles $files)
    {
        return response()->json(['uploaded' => $upload->store($request, $id, true, $files)]);
    }
    public function downloadAttachment(string $name)
    {
        abort_unless(auth('admin')->check() || \Illuminate\Support\Facades\Gate::any(['hse-all-pages', 'enable-all']), 403);
        abort_if($name !== basename($name) || strpos($name, chr(92)) !== false || in_array($name, ['.', '..'], true), 404);
        $linked = DB::table('multiplehseissues')->where('issue_file', $name)->exists()
            || DB::table('multiplehseactions')->where('action_file', $name)->exists();
        abort_unless($linked, 404);
        foreach ([storage_path('app/hse-attachments'), public_path('storage/issue_hse')] as $directory) {
            $root = realpath($directory);
            $path = $root ? realpath($root.DIRECTORY_SEPARATOR.$name) : false;
            if ($path && strpos($path, $root.DIRECTORY_SEPARATOR) === 0 && is_file($path) && is_readable($path)) {
                $headers = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'];
                $image = @getimagesize($path);
                if ($image && in_array($image['mime'], ['image/jpeg','image/png','image/gif','image/webp','image/avif','image/bmp'], true)) {
                    return response()->file($path, $headers + ['Content-Type' => $image['mime']]);
                }
                return response()->download($path, $name, $headers);
            }
        }
        abort(404);
    }

    //edit responsibility
    public function editresp(int $id)
    {

        $data = HseIssue::find($id);
        $type = DB::table('hsetypes')->where('id',$data->type)->value('hsetype');
        $departments = Departments::where('is_active',true)->get();
        $resname = User::where('email', $data->responsibility)->value('name');
        $user = User::where('approved',true)->get();
        $models = ModenaDisable::First();
        return view('user.hseobservation.editresp',compact('type'))
            ->withUser($user)->withDepartments($departments)
            ->withData($data)
            ->withResname($resname)
            ->with('model', $models);
    }
    public function submittresp(Request $req)
    {
        $id = $req->input('id');
        $resp = $req->input('resp');
        $department = $req->input('department');
        $departmentname = Departments::where('id', $department)->value('departmentname');
        $division = $req->input('division');
        $area = $req->input('area');
        $a = User::get();
        $e = Auth::user()->email;
        $data = array(
            'responsibility' => $resp,
            'department' => $department,
            'division_id' => $division ?? 0,
            'area_id' => $area ?? 0,
            'updated_at' => now(),
        );
        HseIssue::where('id', $id)->update($data);
        $d = HSEIssue::with('departmentHse')->find($id);
        $hse_add_emails = EmailNotification::where('module', 'hse')
            ->where('item', 'HSE Responsibility Changed')
            ->where('is_blocked', false)
            ->first();
        if ($hse_add_emails) {
            $mailData = array(
                'issueid' => $d->issueid,
                'email_content' => $hse_add_emails->email_content,
                'item' => $hse_add_emails->item,
                'type' => DB::table('hsetypes')->where('id', $d->type)->value('hsetype'),
                'department' => $departmentname,
                'duedate' => $d->duedate ? date("d/m/Y", strtotime($d->duedate)) : '',
            );
            if ($resp) {
                try{
                    \App\Services\ModuleMailer::sendAfterSave($resp, new HSEResponsibilityChanged($mailData), 'hseobservation');
                }catch(\Exception $e){
                    Log::info('Mail not sent to for issueid '.$d->issueid);
                }
            }
            //sending mail for participants and management participants
            $hse_add_userdatas = EmailNotificationsUserDetails::where('notification_id', $hse_add_emails->id)->get();
            if (count($hse_add_userdatas) > 0) {
                $adminaddedusers = $hse_add_userdatas->pluck('user_id')->toArray();
                $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                if (count($userdatas) > 0) {
                    try{
                        \App\Services\ModuleMailer::sendAfterSave($userdatas, new HSEResponsibilityChanged($mailData), 'hseobservation');
                    }catch(\Exception $e){
                        Log::info('Mail not sent to '.implode(',',$userdatas).' for issueid '.$d->issueid);
                    }
                }
            }
        } else {
            Session::flash('msg', 'Mail Sending Blocked for HSE Responsibility Changed');
        }
        //inserting values to activity table
        $activity = "Hse Observation Issue is Edited and updated with Responsibility  as " . $resp . "  where Issue ID is  " . $id;
        $date = Carbon::now()->toDateTimeString();
        $date = Carbon::parse($date);
        $now = Carbon::now()->format('Y-m-d H:i:s');
        $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user', 'created_at' => $now, 'updated_at' => $now);
        ViewActivity::insert($datas);
        //end of superadmin code
        Session::flash('msg', "Data edited successfully");
        $models = ModenaDisable::First();

        if ($req->boolean('_dialog')) {
            return view('shared.forms.task-saved', ['message' => 'Responsibility updated.']);
        }

        return redirect()->back()->with('model', $models);
    }
    public function closedissue()
    {
        $issues1 = HseIssue::with(['hseCategory','departmentHse'])->whereIn('status', array('closed', 'closed after due'))
            ->where('category', '!=', 'Near Miss')
            ->orderByDesc('id')
            ->get();
        $hsetypes = DB::table('hsetypes')->pluck('hsetype','id')->toArray();
        $alltypenames = implode(',', array_values($hsetypes));

        $processstages = ['Closed','Closed After Due'];
        $allpstages = implode(',', $processstages);

        $yearvalues = HseIssue::select(DB::raw('YEAR(duedate) AS year'))->whereIn('status', array('closed', 'closed after due'))->distinct()->get()->toArray();
        $year_arr = array();
        foreach($yearvalues as $yearvalue)
        {
            array_push($year_arr,$yearvalue['year']);
        }
        sort($year_arr);
        $years = implode(',', array_unique($year_arr));

        $hsedepts = HseIssue::groupBy('department')->whereIn('status', array('closed', 'closed after due'))->pluck('department')->toArray();
        $dept = Departments::pluck('id')->toArray();
        $defaultDepartments = array_diff($hsedepts,$dept);
        $departmentDB = Departments::whereIn('id',array_diff($hsedepts,$defaultDepartments))->pluck('departmentname')->toArray();
        $departmentDB = array_merge($departmentDB,$defaultDepartments);
        $alldeptnames = implode(',',$departmentDB);

        $categoriesname = HseCategory::pluck('categoryname')->toArray();
        $allcategoriesname = implode(',',$categoriesname);

        $models = ModenaDisable::First();

        return view('user.hseobservation.closedissue')->with([
            'issues1' => $issues1,
            'alltypenames'=>$alltypenames,
            'allpstages'=>$allpstages,
            'years'=>$years,
            'alldeptnames'=>$alldeptnames,
            'allcategoriesname'=>$allcategoriesname,
            'model' => $models,
            'hsetypes' => $hsetypes,
        ]);
    }

    public function detail(int $id)
    {
        $issue = HseIssue::with(['postedBy', 'approvedByHse', 'closedByHse', 'departmentHse', 'responsible', 'division', 'subdiv', 'hseCategory'])
            ->whereIn('status', ['open', 'closed', 'closed after due'])
            ->where('category', '!=', 'Near Miss')
            ->findOrFail($id);

        return view('user.safety.detail', [
            'safetyModule' => 'hseobservation',
            'issue' => $issue,
            'model' => ModenaDisable::first(),
            'hsetypes' => DB::table('hsetypes')->where('id', $issue->type)->pluck('hsetype', 'id'),
            'issuedocs' => DB::table('multiplehseissues')->where('id', $id)->get(),
            'actiondocs' => DB::table('multiplehseactions')->where('id', $id)->get(),
        ]);
    }

    /**
     * @param $id
     * @return array
     * @throws \Throwable
     */
    public function showClosedIssueDetail($id)
    {
        $response = [];
        try {
            $issue = HseIssue::with(['postedBy', 'approvedByHse', 'closedByHse', 'departmentHse', 'responsible', 'division', 'subdiv', 'hseCategory'])->findOrFail($id);
            $models = ModenaDisable::First();
            $issuedocs = DB::table('multiplehseissues')->where('id', $issue->id)->get();
            $actiondocs = DB::table('multiplehseactions')->where('id', $issue->id)->get();
            $issue->type = DB::table('hsetypes')->where('id', $issue->type)->value('hsetype')??'--';
            $response['success'] = true;
            $response['view'] = view('user.hseobservation._closedissue_item', [
                'issue' => $issue,
                'model' => $models,
                'issuedocs' => $issuedocs,
                'actiondocs' => $actiondocs,
            ])->render();
        } catch (\Exception $exception) {
            Log::error($exception);
            $response['success'] = false;
        }

        return $response;
    }

    public function openissue()
    {
        $de = Auth::user()->email;
        $issues2 = HseIssue::with(['postedBy', 'approvedByHse', 'closedByHse', 'departmentHse', 'responsible', 'division', 'subdiv', 'hseCategory'])
            ->where('responsibility', '=', $de)
            ->where('status', 'open')
            ->where('category', '!=', 'Near Miss')
            ->wherein('processstage', array(
                'Awaiting actions',
                'Actions Proposed',
                'Action Reviewed, OK',
                'Action Reviewed, Not OK',
                'rejected',
                'Need More Action',
                'Actions Completed',
            ))
            ->where('status', '!=', 'removed')
            ->orderByDesc('id')
            ->get();
        $overview = new \App\Services\SafetyOverview('hseobservation');
        $issues2 = $overview->filterDepartment($issues2, request()->query('department'));
        $issues2 = $overview->filterCreatedYear($issues2, request()->query('opened_year'));
        $issues2 = $overview->filterQueue($issues2, request()->query('queue'));
        $issues2Ids = $issues2->pluck('id')->toArray();
        $issuedocs = DB::table('multiplehseissues')->whereIn('id', $issues2Ids)
            ->where('issue_file', '!=', 'NULL')
            ->get();
        $actiondocs = DB::table('multiplehseactions')->whereIn('id', $issues2Ids)
            ->where('action_file', '!=', 'NULL')
            ->get();
        $hsetypes = DB::table('hsetypes')->pluck('hsetype','id')->toArray();
        $alltypenames = implode(',', array_values($hsetypes));
        $processstages = ['Awaiting actions','Actions Proposed','Action Approved',
                           'Action Rejected','Need More Action','Actions Completed'
                         ];
        $allpstages = implode(',', $processstages);

        $yearvalues = HseIssue::select(DB::raw('YEAR(duedate) AS year'))->where('responsibility', '=', $de)
            ->where('status', 'open')->where('category', '!=', 'Near Miss')
            ->wherein('processstage', array(
                'Awaiting actions',
                'Actions Proposed',
                'Action Reviewed, OK',
                'Action Reviewed, Not OK',
                'rejected',
                'Need More Action',
                'Actions Completed',
            ))
            ->where('status', '!=', 'removed')->distinct()->get()->toArray();
        $year_arr = array();
        foreach($yearvalues as $yearvalue)
        {
            array_push($year_arr,$yearvalue['year']);
        }
        sort($year_arr);
        $years = implode(',', array_unique($year_arr));

        $hsedepts = HseIssue::groupBy('department')->where('responsibility', '=', $de)
            ->where('status', 'open')->where('category', '!=', 'Near Miss')
            ->wherein('processstage', array(
                'Awaiting actions',
                'Actions Proposed',
                'Action Reviewed, OK',
                'Action Reviewed, Not OK',
                'rejected',
                'Need More Action',
                'Actions Completed',
            ))
            ->where('status', '!=', 'removed')->pluck('department')->toArray();
        $dept = Departments::pluck('id')->toArray();
        $defaultDepartments = array_diff($hsedepts,$dept);
        $departmentDB = Departments::whereIn('id',array_diff($hsedepts,$defaultDepartments))->pluck('departmentname')->toArray();
        $departmentDB = array_merge($departmentDB,$defaultDepartments);
        $alldeptnames = implode(',',$departmentDB);

        $categoriesname = HseCategory::pluck('categoryname')->toArray();
        $allcategoriesname = implode(',',$categoriesname);
        $models = ModenaDisable::First();
        return view('user.hseobservation.openissue', compact('issues2'))->with('issuedocs', $issuedocs)->with('actiondocs', $actiondocs)->with('model', $models)
        ->with([
            'alltypenames'=>$alltypenames,
            'allpstages'=>$allpstages,
            'years'=>$years,
            'alldeptnames'=>$alldeptnames,
            'allcategoriesname'=>$allcategoriesname,
            'hsetypes' => $hsetypes,
        ]);
    }
    public function editopen()
    {
        if (isset($_GET['val'])) {
            $id = $_GET['val'];
            $data = HseIssue::with('departmentHse')->findOrFail($id);
            $resp = User::where('email', $data->responsibility)->value('name');
            $type = DB::table('hsetypes')->get();
            $rec1 = DB::table('multiplehseissues')->where('id', $id)->select('issue_file')->distinct()->get();
            $rec2 = DB::table('multiplehseactions')->where('id', $id)->select('action_file')->distinct()->get();
            $models = ModenaDisable::First();
            $department = Departments::where('id', $data->department)->value('departmentname') ?? $data->department;
            $rootcorrectives = AuditRootCauseCorrectiveActionDetail::all();
            return view('user.hseobservation.editopen',compact('department'))
                ->withData($data)
                ->withRec1($rec1)
                ->withRec2($rec2)
                ->withType($type)
                ->with('resp', $resp)
                ->with('rootcorrectives', $rootcorrectives)
                ->with('model', $models);
        }
    }

    public function displayrootcorrectiveajax(Request $request)
    {
        $data_id = $request->input('data_id');
        $rootcause = AuditRootCauseCorrectiveActionDetail::where('id', $data_id)->value('root_cause');
        $corrective_action = AuditRootCauseCorrectiveActionDetail::where('id', $data_id)->value('corrective_action');
        return response()->json([
            'status' => 200,
            'rootdata' => $rootcause,
            'correctdata' => $corrective_action,
        ]);
    }
    public function updateopen(Request $r, \App\Services\AttachmentFiles $attachments)
    {
        $attachments->save($r, ['action_file'], public_path('storage/issue_hse'),
            static function (array $names) use ($r) {
                $issue = HseIssue::lockForUpdate()->findOrFail($r->input('posted'));
                $files = $names['action_file'] ?? [];
                if ($files) {
                    $existing = array_filter(explode(',', (string) $issue->action_file), function ($file) {
                        return trim($file) !== '' && strtolower(trim($file)) !== 'null';
                    });
                    $issue->action_file = implode(',', array_merge($existing, $files));
                    $issue->save();
                    foreach ($files as $file) {
                        DB::table('multiplehseactions')->insert(['id' => $issue->id, 'action_file' => $file]);
                    }
                }
            });
        //$updated_at = date('d-m-Y h:i:s A', time());
        $type = $r->input('type');
        $rootcause = $r->input('rootcause');
        $correctiveaction = $r->input('correctiveaction');
        $correction = $r->input('correction');
        $id = $r->input('posted');
        $reviewer = UserGate::where('key', 'hse-observation-reviewer')->pluck('users_id')->toArray();
        $reviewer = getNonDeletedUsersEmail($reviewer);
        $typename = DB::table('hsetypes')->where('id', $type)->value('hsetype');
        if ($r->confirm_propose == 'yes') {
            $data = array(
                'type' => $type,
                'rootcause' => $rootcause,
                'correctiveaction' => $correctiveaction,
                'correction' => $correction,

                'processstage' => 'Actions Completed',
                'impl_status' => 'Completed-100%',
                'updated_at' => now(),
            );

            HseIssue::where('id', '=', $id)->update($data);
            $title = HseIssue::where('id', $id)->pluck('title');
            $activity = "An  issue " . $title . " process stage is updated as Action Completed and implementation_status as Completed-100%";
            $date = Carbon::now()->toDateTimeString();
            $date = Carbon::parse($date);
            $now = Carbon::now()->format('Y-m-d H:i:s');
            $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'admin', 'created_at' => $now, 'updated_at' => $now);
            ViewActivity::insert($datas);

            $type = HseIssue::where('id', '=', $id)->value('type');
            $updateddata = HseIssue::where('id', $id)->first();
            $hse_imple_emails = EmailNotification::where('module', 'hse')
                ->where('item', 'HSE Implementation Status')
                ->where('is_blocked', false)
                ->first();
            if ($hse_imple_emails) {
                $mailData = array(
                    'issueid' => $updateddata->issueid,
                    'email_content' => $hse_imple_emails->email_content,
                    'item' => $hse_imple_emails->item,
                    'type' => $typename,
                    'department' => Departments::where('id', $updateddata->department)->value('departmentname')?? $updateddata->department,
                    'duedate' => $updateddata->duedate ? date("d/m/Y", strtotime($updateddata->duedate)) : '',
                );
                if (count($reviewer) > 0) {
                    try{
                        \App\Services\ModuleMailer::sendAfterSave($reviewer, new HSEImplementationStatus($mailData), 'hseobservation');
                    }catch(\Exception $e){
                        Log::info('Mail not sent to '.implode(',',$reviewer).' for issueid '.$updateddata->issueid);
                    }
                }
                //sending mail for participants and management participants
                $hse_imple_userdatas = EmailNotificationsUserDetails::where('notification_id', $hse_imple_emails->id)->get();
                if (count($hse_imple_userdatas) > 0) {
                    $adminaddedusers = $hse_imple_userdatas->pluck('user_id')->toArray();
                    $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                    if (count($userdatas) > 0) {
                        try{
                            \App\Services\ModuleMailer::sendAfterSave($userdatas, new HSEImplementationStatus($mailData), 'hseobservation');
                        }catch(\Exception $e){
                            Log::info('Mail not sent to '.implode(',',$userdatas).' for issueid '.$updateddata->issueid);
                        }
                    }
                }
            } else {
                Session::flash('msg', 'Mail Sending Blocked for HSE Implementation Status');
            }

        } else if ($r->confirm_propose == 'no') {
            $data = array(
                'type' => $type,
                'rootcause' => $rootcause,
                'correctiveaction' => $correctiveaction,
                'correction' => $correction,

                'processstage' => 'Actions Proposed',
                'updated_at' => now(),
            );
            HseIssue::where('id', $id)->update($data);

            $updateddata = HseIssue::where('id', $id)->first();
            // Sending Mail(AddIssue Notification) To Other HOD
            $hse_proposed_emails = EmailNotification::where('module', 'hse')
                ->where('item', 'HSE Issue Proposed Actions')
                ->where('is_blocked', false)
                ->first();
            if ($hse_proposed_emails) {
                $mailData = array(
                    'issueid' => $updateddata->issueid,
                    'email_content' => $hse_proposed_emails->email_content,
                    'item' => $hse_proposed_emails->item,
                    'type' => $typename,
                    'department' => Departments::where('id', $updateddata->department)->value('departmentname')?? $updateddata->department,
                    'duedate' => $updateddata->duedate ? date("d/m/Y", strtotime($updateddata->duedate)) : '',
                );
                if (count($reviewer) > 0) {
                    try{
                        \App\Services\ModuleMailer::sendAfterSave($reviewer, new HSEProposed($mailData), 'hseobservation');
                    }catch(\Exception $e){
                        Log::info('Mail not sent to '.implode(',',$reviewer).' for issueid '.$updateddata->issueid);
                    }
                }
                //sending mail for participants and management participants
                $hse_proposed_userdatas = EmailNotificationsUserDetails::where('notification_id', $hse_proposed_emails->id)->get();
                if (count($hse_proposed_userdatas) > 0) {
                    $adminaddedusers = $hse_proposed_userdatas->pluck('user_id')->toArray();
                    $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                    if (count($userdatas) > 0) {
                        try{
                            \App\Services\ModuleMailer::sendAfterSave($userdatas, new HSEProposed($mailData), 'hseobservation');
                        }catch(\Exception $e){
                            Log::info('Mail not sent to '.implode(',',$userdatas).' for issueid '.$updateddata->issueid);
                        }
                    }
                }
            } else {
                Session::flash('msg', 'Mail Sending Blocked for HSE Issue Proposed Actions');
            }
            $title = HseIssue::where('id', $id)->pluck('title');
            $activity = "An open issue " . $title . " process stage is updated as Action Proposed ";
            $date = Carbon::now()->toDateTimeString();
            $date = Carbon::parse($date);
            $now = Carbon::now()->format('Y-m-d H:i:s');
            $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'admin', 'created_at' => $now, 'updated_at' => $now);
            ViewActivity::insert($datas);
        }
        $models = ModenaDisable::First();
        return redirect('/user/hseobservation/issues')->with('model', $models);
    }
    public function editrespondedissue()
    {
        if (isset($_GET['val'])) {
            $id = $_GET['val'];
            $data = HseIssue::findOrFail($id);
            $resp = User::where('email', $data->responsibility)->value('name');
            $type = DB::table('hsetypes')->get();
            $department = Departments::where('id', $data->department)->value('departmentname') ?? $data->department;
            $rec1 = DB::table('multiplehseissues')->where('id', $id)->select('issue_file')->distinct()->get();
            $rec2 = DB::table('multiplehseactions')->where('id', $id)->select('action_file')->distinct()->get();
            $models = ModenaDisable::First();
            return view('user.hseobservation.editrespondedissue',compact('department'))
                ->withData($data)
                ->withRec1($rec1)
                ->withRec2($rec2)
                ->withType($type)
                ->with('resp', $resp)
                ->with('model', $models);
        }
    }
    public function updaterespondedissue(Request $r, \App\Services\AttachmentFiles $attachments)
    {
        $v = Validator::make($r->all(), [
            'rootcause' => 'required',
            'correctiveaction' => 'required',
            'correction' => 'required',
        ]);

        if ($v->fails()) {
            $models = ModenaDisable::First();

            return redirect()->back()->withErrors($v->errors())->withInput()->with('model', $models);
        } else {
            $attachments->save($r, ['action_file'], public_path('storage/issue_hse'),
                static function (array $names) use ($r) {
                    $issue = HseIssue::lockForUpdate()->findOrFail($r->input('posted'));
                    $files = $names['action_file'] ?? [];
                    if ($files) {
                        $existing = array_filter(explode(',', (string) $issue->action_file), function ($file) {
                            return trim($file) !== '' && strtolower(trim($file)) !== 'null';
                        });
                        $issue->action_file = implode(',', array_merge($existing, $files));
                        $issue->save();
                        foreach ($files as $file) {
                            DB::table('multiplehseactions')->insert(['id' => $issue->id, 'action_file' => $file]);
                        }
                    }
                });
            $type = $r->input('type');
            $rootcause = $r->input('rootcause');
            $correctiveaction = $r->input('correctiveaction');
            $correction = $r->input('correction');
            $id = $r->input('posted');

            $data = array(
                'type' => $type,
                'rootcause' => $rootcause,
                'correctiveaction' => $correctiveaction,
                'correction' => $correction,

                'status' => 'open',
                'processstage' => 'Actions Proposed',
                'updated_at' => now(),
            );

            HseIssue::where('id', $id)->update($data);

            $d = HseIssue::findOrFail($id);
            $title = HseIssue::where('id', $id)->pluck('title');
            $activity = "An  issue " . $title . " process stage is updated as Actions Proposed and  status as open";
            $date = Carbon::now()->toDateTimeString();
            $date = Carbon::parse($date);
            $now = Carbon::now()->format('Y-m-d H:i:s');
            $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'admin', 'created_at' => $now, 'updated_at' => $now);
            ViewActivity::insert($datas);
            $reviewer = UserGate::where('key', 'hse-observation-reviewer')->pluck('users_id')->toArray();
            $reviewer = getNonDeletedUsersEmail($reviewer);
            $hse_issue_emails = EmailNotification::where('module', 'hse')
                ->where('item', 'HSE Issue Updated')
                ->where('is_blocked', false)
                ->first();
            if ($hse_issue_emails) {
                $mailData = array(
                    'issueid' => $d->issueid,
                    'email_content' => $hse_issue_emails->email_content,
                    'item' => $hse_issue_emails->item,
                    'type' => DB::table('hsetypes')->where('id', $d->type)->value('hsetype'),
                    'department' => Departments::where('id', $d->department)->value('departmentname')?? $d->department,
                    'duedate' => $d->duedate ? date("d/m/Y", strtotime($d->duedate)) : '',
                );
                if (count($reviewer) > 0) {
                    try{
                        \App\Services\ModuleMailer::sendAfterSave($reviewer, new HSEUpdated($mailData), 'hseobservation');
                    }catch(\Exception $e){
                        Log::info('Mail not sent to '.implode(',',$reviewer).' for issueid '.$d->issueid);
                    }
                }
                //sending mail for participants and management participants
                $hse_issue_userdatas = EmailNotificationsUserDetails::where('notification_id', $hse_issue_emails->id)->get();
                if (count($hse_issue_userdatas) > 0) {
                    $adminaddedusers = $hse_issue_userdatas->pluck('user_id')->toArray();
                    $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                    if (count($userdatas) > 0) {
                        try{
                            \App\Services\ModuleMailer::sendAfterSave($userdatas, new HSEUpdated($mailData), 'hseobservation');
                        }catch(\Exception $e){
                            Log::info('Mail not sent to '.implode(',',$userdatas).' for issueid '.$d->issueid);
                        }
                    }
                }
            } else {
                Session::flash('msg', 'Mail Sending Blocked for HSE Issue Updated');
            }

            echo "<script>alert('Issue edited successfully')</script>";
            $models = ModenaDisable::First();
            return redirect('/user/hseobservation/issues')->with('model', $models);
        }
    }
    public function reviewstatus(int $id)
    {
        $data = HseIssue::with(['departmentHse', 'postedBy', 'responsible', 'hseCategory'])->findOrFail($id);
        $data->type = DB::table('hsetypes')->where('id', $data->type)->value('hsetype')??$data->type;
        $rec1 = DB::table('multiplehseissues')->where('id', $id)->select('issue_file')->distinct()->get();
        $rec2 = DB::table('multiplehseactions')->where('id', $id)->select('action_file')->distinct()->get();
        $models = ModenaDisable::First();
        return view('user.hseobservation.statusreview')->withData($data)
            ->withRec1($rec1)
            ->withRec2($rec2)
            ->with('model', $models);
    }
    public function actionreviewed_ok(Request $req, \App\Services\AttachmentFiles $attachments)
    {

        abort_unless(auth('admin')->check() || \Illuminate\Support\Facades\Gate::allows('hse-observation-reviewer'), 403);
        $id = $req->validate(['id' => 'required|integer|min:1', 'correction' => 'required|string',
            'rootcause' => 'required|string', 'correctiveaction' => 'required|string'])['id'];
        $data = array(
            'status' => 'open',
            'processstage' => 'Action Reviewed, OK',
            'active' => 'yes',
            'rootcause' => $req->input('rootcause'),
            'correctiveaction' => $req->input('correctiveaction'),
            'correction' => $req->input('correction'),
            'approvedby' => Auth::user()->employeeid,
            'updated_at' => now(),
            'impl_status' =>'Progress-25%'
        );
        $attachments->save($req, ['review_files'], public_path('storage/issue_hse'), function (array $names) use ($id, $data) {
            $record = HseIssue::lockForUpdate()->findOrFail($id);
            abort_unless($record->status === 'open' && $record->processstage === 'Actions Proposed', 409);
            $record->forceFill($data)->save();
            foreach ($names['review_files'] ?? [] as $file) {
                DB::table('multiplehseactions')->insert(['id' => $id, 'action_file' => $file]);
            }
        });
        $reviewer = UserGate::where('key', 'hse-observation-reviewer')->pluck('users_id')->toArray();
        $reviewer = getNonDeletedUsersEmail($reviewer);
        $updateddata = HseIssue::where('id', $id)->first();
        $name = User::where('employeeid', $updateddata->postedby)->value('name');
        $hse_imple_emails = EmailNotification::where('module', 'hse')
            ->where('item', 'HSE Review Status Found OK')
            ->where('is_blocked', false)
            ->first();
        if ($hse_imple_emails) {
            $mailData = array(
                'issueid' => $updateddata->issueid,
                'email_content' => $hse_imple_emails->email_content,
                'item' => $hse_imple_emails->item,
                'type' => $req->input('type'),
                'name' => $name,
                'department' => Departments::where('id', $updateddata->department)->value('departmentname')?? $updateddata->department,
                'duedate' => $updateddata->duedate ? date("d/m/Y", strtotime($updateddata->duedate)) : '',
            );
            if (count($reviewer) > 0) {
                try{
                    \App\Services\ModuleMailer::sendAfterSave($reviewer, new HSEReviewStatusFoundOK($mailData), 'hseobservation');
                }catch(\Exception $e){
                    Log::info('Mail not sent to '.implode(',',$reviewer).' for issueid '.$updateddata->issueid);
                }
            }
            $notification = $updateddata->notification;
            $noti = getNonDeletedUsersEmail(explode(',', $notification));
            if (count($noti) > 0) {
                try{
                    \App\Services\ModuleMailer::sendAfterSave($noti, new HSEReviewStatusFoundOK($mailData), 'hseobservation');
                }catch(\Exception $e){
                    Log::info('Mail not sent to '.implode(',',$reviewer).' for issueid '.$updateddata->issueid);
                }
            }
            //sending mail for participants and management participants
            $hse_imple_userdatas = EmailNotificationsUserDetails::where('notification_id', $hse_imple_emails->id)->get();
            if (count($hse_imple_userdatas) > 0) {
                $adminaddedusers = $hse_imple_userdatas->pluck('user_id')->toArray();
                $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                if (count($userdatas) > 0) {
                    try{
                        \App\Services\ModuleMailer::sendAfterSave($userdatas, new HSEReviewStatusFoundOK($mailData), 'hseobservation');
                    }catch(\Exception $e){
                        Log::info('Mail not sent to '.implode(',',$userdatas).' for issueid '.$updateddata->issueid);
                    }
                }
            }
        } else {
            Session::flash('msg', 'Mail Sending Blocked for HSE Review Status Found OK');
        }
        $title = HseIssue::where('id', $id)->pluck('title');
        $activity = "An  issue " . $title . " process stage is updated as Action Reviewed, OK and  status as open";
        $date = Carbon::now()->toDateTimeString();
        $date = Carbon::parse($date);
        $now = Carbon::now()->format('Y-m-d H:i:s');
        $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'admin', 'created_at' => $now, 'updated_at' => $now);
        ViewActivity::insert($datas);

        return $this->reviewSaved($req, 'Action approved.');
    }
    public function notok_remarks()
    {
        if (isset($_GET['val'])) {
            $id = $_GET['val'];
            $models = ModenaDisable::First();
            return view('user.hseobservation.notok_remarks')->withId($id)->with('model', $models);
        }
    }
    public function notok_addremarks(Request $req)
    {

        $action_remarks = $req->input('action_remarks');
        $id = $req->input('id');
        $data = array(
            'status' => 'open',
            'processstage' => 'Action Reviewed, Not OK',
            'action_remarks' => $action_remarks,
            'updated_at' => now(),
            'impl_status' => 'Progress-10%',
        );
        HseIssue::where('id', $id)->update($data);
        $reviewer = UserGate::where('key', 'hse-observation-reviewer')->pluck('users_id')->toArray();
        $reviewer = getNonDeletedUsersEmail($reviewer);
        $updateddata = HseIssue::where('id', $id)->first();
        $name = User::where('employeeid', $updateddata->postedby)->value('name');
        $hse_imple_emails = EmailNotification::where('module', 'hse')
            ->where('item', 'HSE Review Status Found Not OK')
            ->where('is_blocked', false)
            ->first();
        if ($hse_imple_emails) {
            $mailData = array(
                'issueid' => $updateddata->issueid,
                'email_content' => $hse_imple_emails->email_content,
                'item' => $hse_imple_emails->item,
                'type' => DB::table('hsetypes')->where('id', $updateddata->type)->value('hsetype'),
                'name' => $name,
                'department' => Departments::where('id', $updateddata->department)->value('departmentname')?? $updateddata->department,
                'duedate' => $updateddata->duedate ? date("d/m/Y", strtotime($updateddata->duedate)) : '',
                'action_remarks' => $action_remarks,
            );
            if (count($reviewer) > 0) {
                try{
                    \App\Services\ModuleMailer::sendAfterSave($reviewer, new HSEReviewStatusFoundNotOK($mailData), 'hseobservation');
                }catch(\Exception $e){
                    Log::info('Mail not sent to '.implode(',',$reviewer).' for issueid '.$updateddata->issueid);
                }
            }
            $notification = $updateddata->notification;
            $noti = getNonDeletedUsersEmail(explode(',', $notification));
            if (count($noti) > 0) {
                try{
                    \App\Services\ModuleMailer::sendAfterSave($noti, new HSEReviewStatusFoundNotOK($mailData), 'hseobservation');
                }catch(\Exception $e){
                    Log::info('Mail not sent to '.implode(',',$reviewer).' for issueid '.$updateddata->issueid);
                }
            }
            //sending mail for participants and management participants
            $hse_imple_userdatas = EmailNotificationsUserDetails::where('notification_id', $hse_imple_emails->id)->get();
            if (count($hse_imple_userdatas) > 0) {
                $adminaddedusers = $hse_imple_userdatas->pluck('user_id')->toArray();
                $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                if (count($userdatas) > 0) {
                    try{
                        \App\Services\ModuleMailer::sendAfterSave($userdatas, new HSEReviewStatusFoundNotOK($mailData), 'hseobservation');
                    }catch(\Exception $e){
                        Log::info('Mail not sent to '.implode(',',$userdatas).' for issueid '.$updateddata->issueid);
                    }
                }
            }
        } else {
            Session::flash('msg', 'Mail Sending Blocked for HSE Review Status Found Not OK');
        }
        $title = HseIssue::where('id', $id)->pluck('title');
        $activity = "An  issue " . $title . " process stage is updated as Action Reviewed, Not OK and  status as open";
        $date = Carbon::now()->toDateTimeString();
        $date = Carbon::parse($date);
        $now = Carbon::now()->format('Y-m-d H:i:s');
        $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'admin', 'created_at' => $now, 'updated_at' => $now);
        ViewActivity::insert($datas);

        return $this->reviewSaved($req, 'Action rejected.');
    }
    public function closure(int $id)
    {

        $type = DB::table('hsetypes')->get();
        $data = HseIssue::with(['departmentHse', 'postedBy', 'responsible', 'hseCategory'])->findOrFail($id);
        $rec1 = DB::table('multiplehseissues')->where('id', $id)->select('issue_file')->distinct()->get();
        $rec2 = DB::table('multiplehseactions')->where('id', $id)->select('action_file')->distinct()->get();
        $models = ModenaDisable::First();
        return view('user.hseobservation.closurereview')->withData($data)
            ->withType($type)
            ->withRec1($rec1)
            ->withRec2($rec2)
            ->with('model', $models);
    }
    public function changes()
    {
        if (isset($_GET['val'])) {
            $id = $_GET['val'];
            $models = ModenaDisable::First();
            return view('user.hseobservation.suggestchanges')->withId($id)->with('model', $models);
        }
    }
    public function suggestchanges(Request $req)
    {
        abort_unless(auth('admin')->check() || \Illuminate\Support\Facades\Gate::allows('hse-observation-reviewer'), 403);
        $req->validate(['id' => 'required|integer|min:1', 'remarks' => 'required|string|max:10000', 'action_modified' => 'required|in:yes,no']);
        if ($req->action_modified == "yes") {
            $remarks = $req->input('remarks');
            $id = $req->input('id');

            $data = array(
                'status' => 'open',
                'processstage' => 'Need More Action',
                'impl_status' => 'Partially Completed-50%',
                'remarks' => $remarks, 'updated_at' => now(),
            );
            HseIssue::where('id', $id)->update($data);
            $reviewer = UserGate::where('key', 'hse-observation-reviewer')->pluck('users_id')->toArray();
            $reviewer = getNonDeletedUsersEmail($reviewer);
            $updateddata = HseIssue::where('id', $id)->first();
            $name = User::where('employeeid', $updateddata->postedby)->value('name');
            $hse_imple_emails = EmailNotification::where('module', 'hse')
                ->where('item', 'HSE Review Status Found Not OK')
                ->where('is_blocked', false)
                ->first();
            if ($hse_imple_emails) {
                $mailData = array(
                    'issueid' => $updateddata->issueid,
                    'email_content' => $hse_imple_emails->email_content,
                    'item' => $hse_imple_emails->item,
                    'type' => DB::table('hsetypes')->where('id', $updateddata->type)->value('hsetype'),
                    'name' => $name,
                    'department' => Departments::where('id', $updateddata->department)->value('departmentname')?? $updateddata->department,
                    'duedate' => $updateddata->duedate ? date("d/m/Y", strtotime($updateddata->duedate)) : '',
                    'action_remarks' => $remarks,
                );
                if (count($reviewer) > 0) {
                    try{
                        \App\Services\ModuleMailer::sendAfterSave($reviewer, new HSEReviewStatusFoundNotOK($mailData), 'hseobservation');
                    }catch(\Exception $e){
                        Log::info('Mail not sent to '.implode(',',$reviewer).' for issueid '.$updateddata->issueid);
                    }
                }
                $notification = $updateddata->notification;
                $noti = getNonDeletedUsersEmail(explode(',', $notification));
                if (count($noti) > 0) {
                    try{
                        \App\Services\ModuleMailer::sendAfterSave($noti, new HSEReviewStatusFoundNotOK($mailData), 'hseobservation');
                    }catch(\Exception $e){
                        Log::info('Mail not sent to '.implode(',',$reviewer).' for issueid '.$updateddata->issueid);
                    }
                }
                //sending mail for participants and management participants
                $hse_imple_userdatas = EmailNotificationsUserDetails::where('notification_id', $hse_imple_emails->id)->get();
                if (count($hse_imple_userdatas) > 0) {
                    $adminaddedusers = $hse_imple_userdatas->pluck('user_id')->toArray();
                    $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                    if (count($userdatas) > 0) {
                        try{
                            \App\Services\ModuleMailer::sendAfterSave($userdatas, new HSEReviewStatusFoundNotOK($mailData), 'hseobservation');
                        }catch(\Exception $e){
                            Log::info('Mail not sent to '.implode(',',$userdatas).' for issueid '.$updateddata->issueid);
                        }
                    }
                }
            } else {
                Session::flash('msg', 'Mail Sending Blocked for HSE Review Status Found Not OK');
            }
            $title = HseIssue::where('id', $id)->pluck('title');
            $activity = "An  issue " . $title . " process stage is updated as Need More Action, status as open and implementation_status as Partially Completed-50%";
            $date = Carbon::now()->toDateTimeString();
            $date = Carbon::parse($date);
            $now = Carbon::now()->format('Y-m-d H:i:s');
            $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'admin', 'created_at' => $now, 'updated_at' => $now);
            ViewActivity::insert($datas);
        } elseif ($req->action_modified == "no") {
            $remarks = $req->input('remarks');
            $id = $req->input('id');
            $data = array(
                'processstage' => 'Action Reviewed, OK',
                'impl_status' => 'Partially Completed-50%',
                'remarks' => $remarks,
                'updated_at' => now(),
            );

            HseIssue::where('id', $id)->update($data);
            $reviewer = UserGate::where('key', 'hse-observation-reviewer')->pluck('users_id')->toArray();
            $reviewer = getNonDeletedUsersEmail($reviewer);
            $updateddata = HseIssue::where('id', $id)->first();
            $name = User::where('employeeid', $updateddata->postedby)->value('name');
            $hse_imple_emails = EmailNotification::where('module', 'hse')
                ->where('item', 'HSE Review Status Found OK')
                ->where('is_blocked', false)
                ->first();
            if ($hse_imple_emails) {
                $mailData = array(
                    'issueid' => $updateddata->issueid,
                    'email_content' => $hse_imple_emails->email_content,
                    'item' => $hse_imple_emails->item,
                    'type' => DB::table('hsetypes')->where('id', $updateddata->type)->value('hsetype'),
                    'name' => $name,
                    'department' => Departments::where('id', $updateddata->department)->value('departmentname')?? $updateddata->department,
                    'duedate' => $updateddata->duedate ? date("d/m/Y", strtotime($updateddata->duedate)) : '',
                );
                if (count($reviewer) > 0) {
                    try{
                        \App\Services\ModuleMailer::sendAfterSave($reviewer, new HSEReviewStatusFoundOK($mailData), 'hseobservation');
                    }catch(\Exception $e){
                        Log::info('Mail not sent to '.implode(',',$reviewer).' for issueid '.$updateddata->issueid);
                    }
                }
                $notification = $updateddata->notification;
                $noti = getNonDeletedUsersEmail(explode(',', $notification));
                if (count($noti) > 0) {
                    try{
                        \App\Services\ModuleMailer::sendAfterSave($noti, new HSEReviewStatusFoundOK($mailData), 'hseobservation');
                    }catch(\Exception $e){
                        Log::info('Mail not sent to '.implode(',',$reviewer).' for issueid '.$updateddata->issueid);
                    }
                }
                //sending mail for participants and management participants
                $hse_imple_userdatas = EmailNotificationsUserDetails::where('notification_id', $hse_imple_emails->id)->get();
                if (count($hse_imple_userdatas) > 0) {
                    $adminaddedusers = $hse_imple_userdatas->pluck('user_id')->toArray();
                    $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                    if (count($userdatas) > 0) {
                        try{
                            \App\Services\ModuleMailer::sendAfterSave($userdatas, new HSEReviewStatusFoundOK($mailData), 'hseobservation');
                        }catch(\Exception $e){
                            Log::info('Mail not sent to '.implode(',',$userdatas).' for issueid '.$updateddata->issueid);
                        }
                    }
                }
            } else {
                Session::flash('msg', 'Mail Sending Blocked for HSE Review Status Found OK');
            }

            //inserting values to activity table
            $activity = "Issue Process Stage is Updated to 'Action Reviewed, OK' and Implementation Status is updated to 'Partially Completed-50%'  where Issue Id is " . $id;
            $date = Carbon::now()->toDateTimeString();
            $date = Carbon::parse($date);
            $now = Carbon::now()->format('Y-m-d H:i:s');
            $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user', 'created_at' => $now, 'updated_at' => $now);
            ViewActivity::insert($datas);
            //end of superadmin code

        }

        return $this->reviewSaved($req, 'Closure feedback saved.');
    }
    public function closed(Request $request, ?int $id = null)
    {
        abort_unless(auth('admin')->check() || \Illuminate\Support\Facades\Gate::allows('hse-observation-reviewer'), 403);
        $id = $id ?? $request->query('val');
        if ($id) {
            $date = date('Y-m-d');
            $closedby = Auth::user()->employeeid;
            $data = array(
                'status' => 'closed',
                'processstage' => 'Accomplished',
                'closed' => $date,
                'closedby' => $closedby,
                'updated_at' => now(),
            );
            if (\Illuminate\Support\Facades\Schema::hasColumn('hseissues', 'closed_at')) {
                $data['closed_at'] = now();
            }
            HseIssue::where('id', $id)
                ->update($data);
            $title = HseIssue::where('id', $id)->pluck('title');
            $activity = "An  issue " . $title . " process stage is updated as Accomplished, status as closed.";
            $date = Carbon::now()->toDateTimeString();
            $date = Carbon::parse($date);
            $now = Carbon::now()->format('Y-m-d H:i:s');
            $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'admin', 'created_at' => $now, 'updated_at' => $now);
            ViewActivity::insert($datas);
            $updateddata = HSEIssue::with('departmentHse')->find($id);
            $hse_add_emails = EmailNotification::where('module', 'hse')
                ->where('item', 'HSE Issue Closed')
                ->where('is_blocked', false)
                ->first();
            if ($hse_add_emails) {
                $mailData = array(
                    'issueid' => $updateddata->issueid,
                    'email_content' => $hse_add_emails->email_content,
                    'item' => $hse_add_emails->item,
                    'type' => DB::table('hsetypes')->where('id', $updateddata->type)->value('hsetype'),
                    'department' => $updateddata->departmentHse ? $updateddata->departmentHse->departmentname : $updateddata->department,
                    'closed' => $updateddata->closed ? date("d/m/Y", strtotime($updateddata->closed)) : '',
                );
                if ($updateddata->responsibility) {
                    $resp = getNonDeletedUsersEmail($updateddata->responsibility);
                    try{
                        \App\Services\ModuleMailer::sendAfterSave($resp, new HSEIssueClosed($mailData), 'hseobservation');
                    }catch(\Exception $e){
                        Log::info('Mail not sent to responsible person for issueid '.$updateddata->issueid);
                    }
                }
                if($updateddata->notification){
                    $noti = getNonDeletedUsersEmail(explode(',', $updateddata->notification));
                    if (count($noti) > 0) {
                        try{
                            \App\Services\ModuleMailer::sendAfterSave($noti, new HSEIssueClosed($mailData), 'hseobservation');
                        }catch(\Exception $e){
                            Log::info('Mail not sent to '.implode(',',$noti).' for issueid '.$updateddata->issueid);
                        }
                    }
                }
                //sending mail for participants and management participants
                $hse_add_userdatas = EmailNotificationsUserDetails::where('notification_id', $hse_add_emails->id)->get();
                if (count($hse_add_userdatas) > 0) {
                    $adminaddedusers = $hse_add_userdatas->pluck('user_id')->toArray();
                    $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                    if (count($userdatas) > 0) {
                        try{
                            \App\Services\ModuleMailer::sendAfterSave($userdatas, new HSEIssueClosed($mailData), 'hseobservation');
                        }catch(\Exception $e){
                            Log::info('Mail not sent to '.implode(',',$userdatas).' for issueid '.$updateddata->issueid);
                        }
                    }
                }
            } else {
                Session::flash('msg', 'Mail Sending Blocked for HSE Issue Closed');
            }
            return $this->reviewSaved($request, 'Observation closed.');
        }
    }
    private function reviewSaved(Request $request, string $message)
    {
        $destination = route('hseobservation.index');
        if ($request->boolean('_dialog')) {
            return view('shared.forms.task-saved', ['message' => $message, 'destination' => $destination]);
        }

        return redirect()->to($destination)->with('msg', $message);
    }

    public function search(Request $req)
    {
        $today = date('Y-m-d');
        $types = Type::all();
        $categories = Categories::all();
        $departments = DB::table('departments')->get();
        //$issuereviewers = Hse::pluck('email');
        $issuereviewers = UserGate::where('key', 'hse-observation-reviewer')->get();
        foreach ($issuereviewers as $r) {
            $is_admin = Admin::find($r->users_id);
            if ($is_admin) {
                $issuereviewers = $issuereviewers->pluck('admin.email');
            } else {
                $issuereviewers = $issuereviewers->pluck('user.email');
            }
        }
        $departmentname = null;
        $keyword = $req->input('keyword');
        //$mr = Hse::pluck('email');
        $users = User::pluck('name');
        $rec1 = DB::table('multiplehseissues')->distinct()->get();
        $rec2 = DB::table('multiplehseactions')->distinct()->get();
        $issues = HseIssue::wherein('status', array('open', 'open,due', 'closed', 'NULL'))
            ->wherein('approvement', array('yes', 'no'))
            ->where('status', '!=', 'removed')
            ->orderBy('category')
            ->where(function ($query) use ($req) {
                $query

                    ->where('category', '=', $req->input('keyword'))
                    ->orWhere('department', '=', $req->input('keyword'))
                    ->orWhere('type', '=', $req->input('keyword'))
                    ->orWhere('title', '=', $req->input('keyword'))
                    ->orWhere('file', '=', $req->input('keyword'))
                    ->orWhere('action_file', '=', $req->input('keyword'))
                    ->orWhere('observation', '=', $req->input('keyword'))
                    ->orWhere('postdate', '=', $req->input('keyword'))
                    ->orWhere('duedate', '=', $req->input('keyword'))
                    ->orWhere('agreedaction', '=', $req->input('keyword'))
                    ->orWhere('rootcause', '=', $req->input('keyword'))
                    ->orWhere('correctiveaction', '=', $req->input('keyword'))
                    ->orWhere('correction', '=', $req->input('keyword'))
                    ->orWhere('status', '=', $req->input('keyword'))
                    ->orWhere('postedby', '=', $req->input('keyword'))
                    ->orWhere('responsibility', '=', $req->input('keyword'))
                    ->orWhere('processstage', '=', $req->input('keyword'))
                    ->orWhere('impl_status', '=', $req->input('keyword'))
                    ->orWhere('remarks', '=', $req->input('keyword'))
                    ->orWhere('issueid', '=', $req->input('keyword'));
            })
            ->paginate(100)
            ->setpath('');
        $issues->appends(array(
            'department' => $req->input('keyword'),
        ));

        $models = ModenaDisable::First();
        return view('user.hseobservation.issues', compact('users', 'types', 'categories', 'departments', 'issues', 'issuereviewers'))->with('model', $models)->withRec1($rec1)->withRec2($rec2)->withMr($mr);
    }
    public function hundred()
    {
        if (isset($_GET['val'])) {
            $id = $_GET['val'];
            $data = array(
                'processstage' => 'Actions Completed',
                'impl_status' => 'Completed-100%',
                'updated_at' => now(),
            );
            HseIssue::where('id', '=', $id)->update($data);
            $issueid = HseIssue::where('id', '=', $id)->pluck('issueid');
            $type = HseIssue::where('id', '=', $id)->pluck('type');
            $department = HseIssue::where('id', '=', $id)->pluck('department');
            $duedate = HseIssue::where('id', '=', $id)->pluck('duedate');
            $data = array(
                'issueid' => $issueid,
                'name' => Auth::user()->name,
                'type' => $type,
                'department' => $department,
                'duedate' => date("d/m/Y", strtotime($duedate)),
            );
            $title = HseIssue::where('id', $id)->pluck('title');
            $activity = "An  issue " . $title . " process stage is updated as Action Completed and implementation_status as Completed-100%";
            $date = Carbon::now()->toDateTimeString();
            $date = Carbon::parse($date);
            $now = Carbon::now()->format('Y-m-d H:i:s');
            $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'admin', 'created_at' => $now, 'updated_at' => $now);
            ViewActivity::insert($datas);
            $reviewer = UserGate::where('key', 'hse-observation-reviewer')->pluck('users_id')->toArray();
            $reviewer = getNonDeletedUsersEmail($reviewer);
            $updateddata = HseIssue::where('id', $id)->first();
            $hse_imple_emails = EmailNotification::where('module', 'hse')
                ->where('item', 'HSE Implementation Status')
                ->where('is_blocked', false)
                ->first();
            if ($hse_imple_emails) {
                $mailData = array(
                    'issueid' => $updateddata->issueid,
                    'email_content' => $hse_imple_emails->email_content,
                    'item' => $hse_imple_emails->item,
                    'type' => DB::table('hsetypes')->where('id', $updateddata->type)->value('hsetype'),
                    'department' => Departments::where('id', $updateddata->department)->value('departmentname')?? $updateddata->department,
                    'duedate' => $updateddata->duedate ? date("d/m/Y", strtotime($updateddata->duedate)) : '',
                );
                if (count($reviewer) > 0) {
                    try{
                        \App\Services\ModuleMailer::sendAfterSave($reviewer, new HSEImplementationStatus($mailData), 'hseobservation');
                    }catch(\Exception $e){
                        Log::info('Mail not sent to '.implode(',',$reviewer).' for issueid '.$updateddata->issueid);
                    }
                }
                //sending mail for participants and management participants
                $hse_imple_userdatas = EmailNotificationsUserDetails::where('notification_id', $hse_imple_emails->id)->get();
                if (count($hse_imple_userdatas) > 0) {
                    $adminaddedusers = $hse_imple_userdatas->pluck('user_id')->toArray();
                    $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                    if (count($userdatas) > 0) {
                        try{
                            \App\Services\ModuleMailer::sendAfterSave($userdatas, new HSEImplementationStatus($mailData), 'hseobservation');
                        }catch(\Exception $e){
                            Log::info('Mail not sent to '.implode(',',$userdatas).' for issueid '.$updateddata->issueid);
                        }
                    }
                }
            } else {
                Session::flash('msg', 'Mail Sending Blocked for HSE Implementation Status');
            }

            $models = ModenaDisable::First();
            return redirect('/user/hseobservation/issues')->with('model', $models);
        }
    }
    public function five()
    {
        if (isset($_GET['val'])) {
            $id = $_GET['val'];

            $updated_at = date('d-m-Y h:i:s A', time());

            $data = array(
                'impl_status' => 'Partially Completed-50%',
                'updated_at' => now(),
            );
            HseIssue::where('id', '=', $id)
                ->update($data);
            $title = HseIssue::where('id', $id)->pluck('title');
            $activity = "An  issue " . $title . " process stage is updated as Action Completed and implementation_status as Partially Completed-50%";
            $date = Carbon::now()->toDateTimeString();
            $date = Carbon::parse($date);
            $now = Carbon::now()->format('Y-m-d H:i:s');
            $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'admin', 'created_at' => $now, 'updated_at' => $now);
            ViewActivity::insert($datas);

            $models = ModenaDisable::First();
            return redirect('/user/hseobservation/issues')->with('model', $models);
        }
    }
    public function two()
    {
        if (isset($_GET['val'])) {
            $id = $_GET['val'];

            $updated_at = date('d-m-Y h:i:s A', time());

            $data = array(
                'impl_status' => 'Progress-25%',
                'updated_at' => now(),
            );
            HseIssue::where('id', '=', $id)
                ->update($data);
            $models = ModenaDisable::First();
            return redirect('/user/hseobservation/issues')->with('model', $models);
        }
    }
    public function zero()
    {
        if (isset($_GET['val'])) {
            $id = $_GET['val'];

            $updated_at = date('d-m-Y h:i:s A', time());

            $data = array(
                'impl_status' => 'Not Started-0%',
                'updated_at' => now(),
            );
            HseIssue::where('id', '=', $id)
                ->update($data);
            $models = ModenaDisable::First();
            return redirect('/user/hseobservation/issues')->with('model', $models);
        }
    }
    public function reopen(int $id)
    {
        $type = DB::table('hsetypes')->get();
        $user = User::all();
        $categories = Categories::all();
        $departments = Departments::where('is_active',true)->get();
        $data = HseIssue::where('id', $id)->first();
        $rec1 = DB::table('multiplehseissues')->where('id', $id)->select('issue_file')->distinct()->paginate(10);
        $rec2 = DB::table('multiplehseactions')->where('id', $id)->select('action_file')->distinct()->paginate(10);
        $models = ModenaDisable::First();
        return view('user.hseobservation.reopen')->withCategories($categories)
            ->withDepartments($departments)
            ->withType($type)
            ->withUser($user)
            ->withData($data)
            ->with('id', $id)
            ->withRec1($rec1)
            ->withRec2($rec2)
            ->with('model', $models);
    }
    public function reopenissue(Request $req, \App\Services\AttachmentFiles $attachments)
    {
        $v = Validator::make($req->all(), [
            'title' => 'required',
            'observation' => 'required',
            'duedate' => 'required|date|after:tomorrow',
            'agreedaction' => 'required',
        ]);

        if ($v->fails()) {
            $models = ModenaDisable::First();
            return redirect()->back()->withErrors($v->errors())->withInput()->with('model', $models);
        } else {
            $attachments->save($req, ['file'], public_path('storage/issue_hse'),
                static function (array $names) use ($req) {
                    $issue = HseIssue::lockForUpdate()->findOrFail($req->input('id'));
                    $files = $names['file'] ?? [];
                    if ($files) {
                        $existing = array_filter(explode(',', (string) $issue->file), function ($file) {
                            return trim($file) !== '' && strtolower(trim($file)) !== 'null';
                        });
                        $issue->file = implode(',', array_merge($existing, $files));
                        $issue->save();
                        foreach ($files as $file) {
                            DB::table('multiplehseissues')->insert(['id' => $issue->id, 'issue_file' => $file]);
                        }
                    }
                });
            $id = $req->input('id');
            $title = $req->input('title');
            $status = "open";
            $approvement = "yes";
            $processstage = "Awaiting actions";
            $impl_status = "Not Started-0%";
            $approvedby = Auth::user()->employeeid;

            $department = $req->input('department');
            $departmentname = Departments::where('id', $department)->value('departmentname');
            $division = $req->input('division');
            $area = $req->input('area');
            $type = $req->input('type');
            $observation = $req->input('observation');
            $agreedaction = $req->input('agreedaction');
            $resp = $req->input('responsibility');
            $due_date = $req->input('duedate');

            if ($req->notification) {
                $notify = $req->input('notification');
                $notification = implode(',', $notify);
            } else {
                $notification = null;
            }

            $postedby = $req->input('postedby');

            $updated_at = date('d-m-Y h:i:s A', time());

            $data = array(
                'updated_at' => now(),
                'type' => $type,
                'department' => $department,
                'division_id' => $division ?? 0,
                'area_id' => $area ?? 0,
                'title' => $title,

                'observation' => $observation,
                'duedate' => $due_date,
                'agreedaction' => $agreedaction,
                'postedby' => $postedby,
                'responsibility' => $resp,
                'notification' => $notification,
                'approvement' => $approvement,
                'status' => $status,
                'processstage' => $processstage,
                'impl_status' => $impl_status,
                'year' => date("Y"),
                'approvedby' => $approvedby,
                'active' => 'yes',
            );
            HseIssue::where('id', $id)->update($data);


            Session::flash('msg', "Issue reopened successfully");
            $models = ModenaDisable::First();
            return redirect()->back()->with('model', $models);
        }
    }
    public function delete(int $id)
    {

        $name = HseIssue::where('id', $id)->pluck('title');
        $activity = "An issue is Removed with title " . $name;
        $date = Carbon::now()->toDateTimeString();
        $date = Carbon::parse($date);
        $now = Carbon::now()->format('Y-m-d H:i:s');
        $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user', 'created_at' => $now, 'updated_at' => $now);
        ViewActivity::insert($datas);
        DB::delete('delete from hseissues where id = :eid', ['eid' => $id]);
        $models = ModenaDisable::First();
        return redirect('/user/hseobservation/issues')->with('model', $models);
    }
    public function editreq(string $id)
    {

        $type = DB::table('hsetypes')->get();
        $id = explode(',', $id);
        $m = count($id);
        $n = 0;
        foreach ($id as $d) {
            if ($n < $m) {
                $data1[] = HseIssue::where('id', $d)->first();
            }
            $n = $n + 1;
        }
        $data = $data1;
        $models = ModenaDisable::First();
        return view('user/hseobservation/editrequest')->withData($data)
            ->with('id', $id)
            ->with('type', $type)
            ->with('model', $models);
    }
    public function editrequest(Request $req)
    {
        $m = count($req->docnumber);

        $type = $req->input('type');
        $observation = $req->input('observation');
        $agreedaction = $req->input('agreedaction');
        $correction = $req->input('correction');
        $rootcause = $req->input('rootcause');
        $correctiveaction = $req->input('correctiveaction');

        $sno = $req->input('sno');
        $m = count($sno);
        $n = 0;
        foreach ($sno as $d) {
            if ($n < $m) {
                $data2[] = HseIssue::where('id', $d)->first();
            }
        }

        foreach ($data2 as $dat) {
            foreach ($sno as $s) {
                if ($dat->id == $s && $n < $m) {
                    DB::table('hseissues')->where('id', $s)
                        ->update(array(
                            'type' => $req->type[$n],
                            'observation' => $req->observation[$n],
                            'agreedaction' => $req->agreedaction[$n],
                            'correction' => $req->correction[$n],
                            'rootcause' => $req->rootcause[$n],
                            'correctiveaction' => $req->correctiveaction[$n],
                            'updated_at' => now(),
                        ));

                    $activity = "Issue is  Edited and Updated with new Details  where  ID " . $s;
                    $date = Carbon::now()->toDateTimeString();
                    $date = Carbon::parse($date);
                    $now = Carbon::now()->format('Y-m-d H:i:s');
                    $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user', 'created_at' => $now, 'updated_at' => $now);
                    ViewActivity::insert($datas);
                }
            }
            $n = $n + 1;
        }
        $models = ModenaDisable::First();
        return redirect('/user/hseobservation/issues')->with('model', $models);
    }
    public function analysis(Request $request)
    {
        return app(\App\Services\RecordWorkflowAnalysis::class)->show($request, 'hseobservation');
    }

    public function getListDetails($id)
    {
        $issue = HseIssue::with('postedBy', 'approvedBy')->where('id', $id)->first();
        $responsibleUser = User::where('email', $issue->responsibility)->first();
        $postedByUser = User::find($issue->postedby);
        $issue->postedByUser = $postedByUser;
        $issue->responsibleUser = $responsibleUser;
        return response()->json(['data' => $issue]);
    }
    public function getIssueAttachment($id)
    {
        $issuedocs = DB::table('multiplehseissues')->where('id', $id)->where('issue_file', '!=', 'null')->get();

        return response()->json(['data' => $issuedocs]);
    }
    public function getActionAttachment($id)
    {
        $actiondocs = DB::table('multiplehseactions')->where('id', $id)->where('action_file', '!=', 'null')->get();

        return response()->json(['data' => $actiondocs]);
    }
}
