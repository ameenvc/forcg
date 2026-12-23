<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use App\Services\AssessmentSubmission;
use App\Area;
use App\Departments;
use App\Division;
use App\EmployeeDetails;

// use Validator;
use App\Http\Controllers\Controller;
use App\Location;
use App\Mail\NewOhsRiskAdded;
use App\Mail\OhsRiskReviewed;
use App\Ohs;
use App\Ohsrisk;
use App\OhsRiskowner;
use App\OhsTeam;
use App\User;
use Auth;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Session;

class OhsRiskController extends Controller
{
    //
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:web,admin', 'mfa']);
    }

    public function index()
    {
        return view('user.ohsrisk.home');
    }
    public function folder(?string $type = null)
    {
        session(['ohsdept' => " "]);
        switch ($type) {
            case null:
                $departments = DB::table('departments')->get();
                break;
            case 'divisional':
                $ids = Division::pluck('department_id');
                $departments = Departments::whereIn('id', $ids)->get();
                break;
            case 'subdivisional':
                $areas = Area::pluck('division_id');
                $ids = Division::whereIn('id', $areas)->pluck('department_id');
                $departments = Departments::whereIn('id', $ids)->get();
                break;
            default:
                $departments = DB::table('departments')->get();
                break;
        }
        $departmentIds = $departments->pluck('id');
        $summary = Ohs::whereIn('department', $departmentIds)->groupBy('department')
            ->select('department')
            ->selectRaw("COUNT(DISTINCT COALESCE(location, '')) as location_count")
            ->selectRaw('COUNT(*) as assessment_count, MAX(last_review_date) as last_review')
            ->selectRaw('SUM(CASE WHEN risk_status = ? THEN 1 ELSE 0 END) as pending_count', ['Review Pending'])
            ->get()->keyBy('department');
        $residuals = Ohs::query()->join('ohsrisk', 'ohs.id', '=', 'ohsrisk.ohs_id')
            ->whereIn('ohs.department', $departmentIds)->groupBy('ohs.department')->select('ohs.department')
            ->selectRaw('SUM(CASE WHEN RR >= 8 THEN 1 ELSE 0 END) as high_count')
            ->selectRaw('SUM(CASE WHEN RR >= 4 AND RR < 8 THEN 1 ELSE 0 END) as medium_count')
            ->selectRaw('SUM(CASE WHEN RR > 0 AND RR < 4 THEN 1 ELSE 0 END) as low_count')
            ->get()->keyBy('department');
        $divisionDepartments = Division::whereIn('department_id', $departmentIds)->distinct()->pluck('department_id')->flip();

        foreach ($departments as $department) {
            $metrics = $summary->get($department->id);
            $reviewedAt = strtotime($metrics->last_review ?? '');
            $department->residual_counts = $residuals->get($department->id);
            $department->assessment_count = (int) ($metrics->assessment_count ?? 0);
            $department->pending_count = (int) ($metrics->pending_count ?? 0);
            $department->location_count = (int) ($metrics->location_count ?? 0);
            $department->last_review = $reviewedAt ? date('Y-m-d', $reviewedAt) : null;
            $department->has_divisions = $divisionDepartments->has($department->id);
            $department->browse_path = $type && $department->has_divisions ? 'divisionsubfolder' : 'subfolder';
        }
        return view('user.ohsrisk.folder')->with([
            'model' => DB::table('modenadisable')->first(),
            'departments' => $departments,
            'type' => $type,
        ]);
    }
    public function subfolder($dept, ?string $type = null)
    {
        session(['ohsdept' => $dept]);
        $department = Departments::where('departmentname', $dept)->firstOrFail();
        $locations = Ohs::where('department', $department->id)->groupBy('location')
            ->selectRaw('location, COUNT(*) as assessment_count, MAX(last_review_date) as last_review')
            ->get()->groupBy(function ($row) {
                return (string) $row->location;
            })->map(function ($rows) {
                return (object) [
                    'location' => $rows->first()->location === '' ? null : $rows->first()->location,
                    'assessment_count' => $rows->sum('assessment_count'),
                    'last_review' => $rows->max('last_review'),
                ];
            })->values();
        $names = Location::whereIn('id', $locations->pluck('location')->filter())->pluck('name', 'id');
        $base = '/user/ohsrisk/list/'.rawurlencode($dept).'/';
        $suffix = $type ? '/'.rawurlencode($type) : '';
        $entries = $locations->map(function ($row) use ($names, $base, $suffix) {
            return [
                'name' => $names->get($row->location) ?? ($row->location ?? 'Unassigned location'),
                'url' => url($base.rawurlencode($row->location ?? 'unassigned').$suffix),
                'count' => $row->assessment_count, 'review' => $row->last_review,
            ];
        });

        return $this->organizationDirectory($entries, 'Locations', $dept, url('user/ohsrisk/folder'.$suffix));
    }

    public function divisionSubFolder($dept, ?string $type = null)
    {
        $department = Departments::where('departmentname', $dept)->firstOrFail();
        $divisions = Division::where('department_id', $department->id)->get();
        $areas = Area::whereIn('division_id', $divisions->pluck('id'))->pluck('division_id')->flip();
        $suffix = $type ? '/'.rawurlencode($type) : '';
        $entries = $divisions->map(function ($division) use ($department, $areas, $type, $suffix, $dept) {
            $register = route('ohsrisk.organization', [$department->id, $division->id]);
            $hasSubdivisions = $type === 'subdivisional' && $areas->has($division->id);
            return [
                'name' => $division->name,
                'url' => $hasSubdivisions
                    ? url('user/ohsrisk/divsionsubdivisionfolder/'.$division->id.'/'.rawurlencode($dept).$suffix)
                    : $register,
                'register_url' => $hasSubdivisions ? $register : null,
            ];
        });
        return $this->organizationDirectory($entries, 'Divisions', $dept, url('user/ohsrisk/folder'));
    }

    public function subDivisionSubFolder(int $id, $dept, ?string $type = null)
    {
        $department = Departments::where('departmentname', $dept)->firstOrFail();
        $division = Division::where('department_id', $department->id)->findOrFail($id);
        $entries = Area::where('division_id', $division->id)->get()->map(function ($area) use ($department, $division) {
            return ['name' => $area->name, 'url' => route('ohsrisk.organization', [$department->id, $division->id, $area->id])];
        });
        $back = url('user/ohsrisk/divisionsubfolder/'.rawurlencode($dept).($type ? '/'.rawurlencode($type) : ''));
        return $this->organizationDirectory($entries, 'Subdivisions', $division->name, $back);
    }

    private function organizationDirectory($entries, string $title, string $context, string $back)
    {
        return view('user.assessment.directory', compact('entries', 'title', 'context', 'back') + [
            'model' => DB::table('modenadisable')->first(),
        ]);
    }

    public function organizationRegister(Request $request, int $department, int $division, ?int $subdivision = null)
    {
        $departmentRecord = Departments::findOrFail($department);
        $divisionRecord = Division::where('department_id', $department)->findOrFail($division);
        $scope = ['department' => $department, 'division_id' => $division];
        $context = [$departmentRecord->departmentname, $divisionRecord->name];
        if ($subdivision !== null) {
            $context[] = Area::where('division_id', $division)->findOrFail($subdivision)->name;
            $scope['area_id'] = $subdivision;
        }
        $back = $subdivision === null
            ? url('user/ohsrisk/divisionsubfolder/'.rawurlencode($departmentRecord->departmentname).'/divisional')
            : url('user/ohsrisk/divsionsubdivisionfolder/'.$division.'/'.rawurlencode($departmentRecord->departmentname).'/subdivisional');
        return app(AssessmentRegisterController::class)->show($request, false, $subdivision === null ? 'divisional' : 'subdivisional', $scope, implode(' / ', $context), $back);
    }

    public function add(Request $req, ?string $type = null)
    {
        $ohsinfo = DB::table('ohsinfo')->get();
        $monitor = DB::table('monitor')->get();
        $departments = DB::table('departments')->where('is_active', 1)->get();
        $users = User::where('is_email_verified', 1)->where('approved', 1)->orderBy('name')->get();
        $employees = EmployeeDetails::all();
        $models = DB::table('modenadisable')->First();
        switch ($type) {
            case null:
                $locations = Location::where('locationable_type', 'App\Departments')->get();
                break;
            case 'divisional':
                $locations = Location::where('locationable_type', 'App\Division')->get();
                break;
            case 'subdivisional':
                $locations = Location::where('locationable_type', 'App\Area')->get();
                break;
        }

        return view('user.ohsrisk.add')->with([
            'model' => $models,
            'departments' => $departments,
            'monitor' => $monitor,
            'ohsinfo' => $ohsinfo,
            'users' => $users,
            'employees' => $employees,
            'locations' => $locations,
            'type' => $type,
        ]);
    }

    public function insert(Request $req)
    {
        $illustrations = app(\App\Services\AssessmentIllustrations::class)->forRows('risk', $req->input('doc'));
        app(\App\Services\OhsControlReview::class)->validateNewRisks($req);
        $req->validate([
            'department' => 'required|integer|exists:departments,id',
            'type' => 'required',
            'activity' => 'required',
            'legal' => 'nullable|string',
            'location' => 'required',
            'team' => 'required|array|min:1',
            'owner' => 'required|array|min:1',
            'division_select' => 'nullable|exists:divisions,id',
            'area_select' => 'nullable|exists:areas,id',
        ]);
        $n = count($req->doc);
        $department = $req->input('department');
        $department_name = Departments::where('id', $department)->value('departmentname');
        $division = $req->input('division_select') ?? 0;
        $area = $req->input('area_select') ?? 0;
        $type = $req->input('type');
        $created_at = $req->input('date_created');
        $activity = $req->input('activity');
        $legal = $req->input('legal');
        $loc = $req->input('location');
        $location = ucwords($loc);
        $team = $req->input('team');
        $owner = $req->input('owner');
        $postedby = $req->user()->employeeid;
        $exist = Ohs::where('department', $department)->orderBy('id', 'desc')->first();
        if ($exist) {
            $c = $exist->count;
            $count = $c + 1;
        } else {
            $count = "1";
        }

        $created_at = date('d-m-Y h:i:s A', time());

        $data = array(
            'created_at'  => $created_at,
            'count'       => $count,
            'department'  => $department,
            'type'        => $type,
            'legal'       => $legal,
            /*'team' => $team,*/
            'location'    => $location,
            'activity'    => $activity,
            'postedby'    => $postedby,
            'division_id' => $division,
            'area_id'     => $area
        );
        $Rid = Ohs::query()->insertGetId($data);
        $currentTime = now();
        $ohsTeamData = [];
        foreach ($team as $t) {
            $ohsTeamData[] = [
                'employee_id' => $t,
                'ohs_id' => $Rid,
                'created_at' => $currentTime,
                'updated_at' => $currentTime,
            ];
        }
        if (count($ohsTeamData)) {
            OhsTeam::insert($ohsTeamData);
        }

        $ohsRiskOwnerData = [];
        foreach ($owner as $o) {
            $ohsRiskOwnerData[] = [
                'user_id' => $o,
                'ohs_id' => $Rid,
                'created_at' => $currentTime,
                'updated_at' => $currentTime,
            ];
        }
        if (count($ohsRiskOwnerData)) {
            OhsRiskowner::insert($ohsRiskOwnerData);
        }

        $code = DB::table('departments')->where('departmentname', $department)->value('code');
        $code = strtoupper(substr($code, 0, 3));
        $actnum = $code . $count;

        $d = 0;
        $ohriskExtend = [];
        $data1 = array('actid' => $actnum);
        Ohs::where('id', $Rid)->update($data1);
        foreach ($req->doc as $key => $value) {

            ['OrR' => $OrR, 'RR' => $RR, 'category' => $category] = $this->scoreRisk($value);

            if ($d <= $n) {
                $d = $d + 1;
            }

            $ohriskExtend[] = array(
                'ohs_id' => $Rid,
                'department' => $department,
                'R_NR_EM' => $value['R_NR_EM'],
                'hazards' => $value['hazards'],
                'affect' => $value['affect'],
                'control' => $value['control'],
                'OrS' => $value['OrS'],
                'OrL' => $value['OrL'],
                'OrR' => $OrR,
                'additional' => $value['additional'],
                'RS' => $value['RS'],
                'RL' => $value['RL'],
                'RR' => $RR,
                'monitor' => $value['monitor'],
                'created_at' => $created_at,
                'category' => $category,
                'riskid' => $d,
            ) + ($illustrations[$key] ?? []);
        }

        if (count($ohriskExtend)) {
            Ohsrisk::insert($ohriskExtend);
        }
        //inserting values to activity table
        $activity = "New OHS Risk is Added with Activity Name as " . $activity . " and with Department as " . $department_name;
        $date = Carbon::now()->toDateTimeString();
        $date = Carbon::parse($date);
        $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user');
        DB::table('viewactivity')->insert($datas);
        //end of superadmin code

        //Sending mail to risk reviewer(hse).
        $dat = Ohs::findOrFail($Rid);
        $maildata = array(
            'actid' => $dat->actid,
        );
        $riskrev = DB::table('hses')->pluck('email');
        try {
            \App\Services\ModuleMailer::sendAfterSave($riskrev, new NewOhsRiskAdded($maildata), 'ohsrisk');
        } catch (\Exception $exception) {
            Log::error($exception);
            Log::info('Send mail is not work');
        }

        Session::flash('msg', "OHS Risk added successfully");
        $models = DB::table('modenadisable')->First();
        app(ModuleDraftController::class)->clearAssessmentDraft($req, 'ohsrisk', 'new');
        return redirect()->back()->with('model', $models);
    }

    public function list($dept, $area, ?string $type = null)
    {
        session(['area' => $area]);
        app(\App\Services\PageLoadCounter::class)->record('ohsrisk');
        $department = Departments::where('departmentname', $dept)->firstOrFail();
        $location = $area === 'unassigned' ? null : $area;
        $locationName = $location === null ? 'Unassigned location'
            : (ctype_digit((string) $location) ? (Location::find($location)->name ?? $area) : $area);
        $back = url('user/ohsrisk/subfolder/'.rawurlencode($dept).($type ? '/'.rawurlencode($type) : ''));

        return app(AssessmentRegisterController::class)->show(request(), false, $type,
            ['department' => $department->id, 'location' => $location], $dept.' / '.$locationName, $back, true);
    }

    public function list2($location)
    {
        app(\App\Services\PageLoadCounter::class)->record('ohsrisk');
        $locationName = Location::find($location)->name ?? $location;

        return app(AssessmentRegisterController::class)->show(request(), false, null,
            ['location' => $location], $locationName, url('user/ohsrisk/folder'), true);
    }

    public function assessmentRecord(Request $request, int $assessmentId)
    {
        return app(AssessmentRegisterController::class)->show($request, false, null, [], null, null, false, $assessmentId);
    }

    public function masterlist(?string $type = null)
    {
        return app(AssessmentRegisterController::class)->show(request(), false, $type);
    }

    public function analysis(Request $request)
    {
        return app(AssessmentRegisterController::class)->overview($request, false);
    }

    public function filtr(Request $req)
    {
        $e = Auth::user()->email;
        $dep = DB::table('departments')->where('hod', $e)->get('departmentname');

        $dept = null;
        $hses = DB::table('hses')->pluck('email');
        $departments = Departments::all();
        $categories = Ohsrisk::select('category')->distinct()->get();
        $locations = Ohs::select('location')->distinct()->get();
        $mr = DB::table('representatives')->pluck('email');
        $dept = $req->input('dept');
        $cate = $req->input('category');
        $loc = $req->input('location');

        $data1 = Ohs
            ::join('ohsrisk', 'ohs.id', '=', 'ohsrisk.ohs_id')
            ->select(
                'ohs.id',
                'ohs.risk_status',
                'ohs.actid',
                'ohs.department',
                'ohs.type',
                'ohs.proposechange',
                'ohs.postedby',
                'ohs.team',
                'ohs.location',
                'ohs.legal',
                'ohs.activity',
                'ohs.approvedby'
            )
            ->where('ohsrisk.department', $dept)
            ->orwhere('ohsrisk.category', '=', $cate)
            ->orwhere('ohs.location', '=', $loc)
            // ->orderBy('ohs.created_at','desc')
            ->orderBy('department')
            ->distinct()
            ->paginate(2000);
        //dd($data1)    ;
        $data2 = Ohs
            ::join('ohsrisk', 'ohs.id', '=', 'ohsrisk.ohs_id')
            ->select(
                'ohsrisk.ohs_id',
                'ohsrisk.id',
                'ohs.risk_status',
                'ohsrisk.category',
                'ohsrisk.R_NR_EM',
                'ohsrisk.hazards',
                'ohsrisk.affect',
                'ohsrisk.control',
                'ohs.actid',
                'ohs.department',
                'ohs.type',
                'ohs.proposechange',
                'ohs.postedby',
                'ohs.team',
                'ohs.location',
                'ohs.legal',
                'ohs.activity',
                'ohs.approvedby',
                'ohsrisk.monitor',
                'ohsrisk.OrS',
                'ohsrisk.OrL',
                'ohsrisk.OrR',
                'ohsrisk.additional',
                'ohsrisk.RS',
                'ohsrisk.RL',
                'ohsrisk.RR',
                'ohsrisk.proc_no',
                'ohsrisk.procedur',
                'ohsrisk.created_at',
                'ohsrisk.reviewed_at',
                'ohsrisk.riskid'
            )
            ->where('ohsrisk.department', $dept)
            ->orwhere('ohsrisk.category', '=', $cate)
            ->orwhere('ohs.location', '=', $loc)
            ->distinct()
            ->paginate(2000);

        $data1->appends(array(
            'department' => $req->input('dept'),
            'category' => $req->input('cate'),
            'location' => $req->input('loc'),
        ));

        //--------------------------Register
        $ID = Auth::user()->employeeid;
        $poss = DB::table('users')->where('employeeid', $ID)->get();
        foreach ($poss as $dat) {
            $e = $dat->email;
        }
        $e = Auth::user()->email; // added this
        $dep = DB::table('departments')->where('hod', $e)->get('departmentname');
        $data3 = Ohs
            ::join('ohsrisk', 'ohs.id', '=', 'ohsrisk.ohs_id')
            ->select(
                'ohsrisk.ohs_id',
                'ohsrisk.id',
                'ohs.risk_status',
                'ohsrisk.category',
                'ohsrisk.R_NR_EM',
                'ohsrisk.hazards',
                'ohsrisk.affect',
                'ohsrisk.control',
                'ohs.actid',
                'ohs.department',
                'ohs.type',
                'ohs.proposechange',
                'ohs.postedby',
                'ohs.team',
                'ohs.location',
                'ohs.legal',
                'ohs.activity',
                'ohs.approvedby',
                'ohsrisk.monitor',
                'ohsrisk.OrS',
                'ohsrisk.OrL',
                'ohsrisk.OrR',
                'ohsrisk.additional',
                'ohsrisk.RS',
                'ohsrisk.RL',
                'ohsrisk.RR',
                'ohsrisk.proc_no',
                'ohsrisk.procedur',
                'ohsrisk.created_at',
                'ohsrisk.reviewed_at',
                'ohsrisk.riskid'
            )
            ->wherein('ohsrisk.category', ['High', 'Medium'])
            ->paginate(2000);

        //---------------------Analysis

        $chart = new OhsRiskAnalysis;
        $chart->title("Ohs Risk Summary-Department Wise");
        $names = DB::select("select departmentname from departments order by departmentname ASC");
        $x = [];
        foreach ($names as $key) {
            array_push($x, $key->departmentname);
        }
        $chart->labels($x);
        $num = DB::select("select s.departmentname,COUNT(r.category)AS number
                    FROM  ohsrisk AS r
                    right JOIN departments AS s
                    ON r.department= s.id
                    and  r.category='High' and r.active='Yes'
                    group by s.departmentname
                    order by s.departmentname ASC
                   ");

        $num1 = DB::select("select s.departmentname,COUNT(r.category)AS number
                    FROM  ohsrisk AS r
                    right JOIN departments AS s
                    ON r.department= s.id
                    and  r.category='Medium' and r.active='Yes'
                    group by s.departmentname
                    order by s.departmentname ASC
                   ");

        $num2 = DB::select("select s.departmentname,COUNT(r.category)AS number
                    FROM  ohsrisk AS r
                    right JOIN departments AS s
                    ON r.department= s.id
                    and  r.category='Low' and r.active='Yes'
                    group by s.departmentname
                    order by s.departmentname ASC
                   ");
        $total = DB::select("select s.departmentname,COUNT(r.category)AS number
                    FROM  ohsrisk AS r
                    right JOIN departments AS s
                    ON r.department= s.id
                    and r.active='Yes'
                    group by s.departmentname
                    order by s.departmentname ASC
                   ");

        $a = [];
        foreach ($num as $key) {
            array_push($a, $key->number);
        }
        $b = [];
        foreach ($num1 as $key) {
            array_push($b, $key->number);
        }
        $c = [];
        foreach ($num2 as $key) {
            array_push($c, $key->number);
        }
        $chart->dataset('High', 'bar', $a)->backgroundcolor('#f7533e')->color('#f7533e');
        $chart->dataset('Medium', 'bar', $b)->backgroundcolor('#FFD700')->color('#FFD700');
        $chart->dataset('Low', 'bar', $c)->backgroundcolor('#a6ff00')->color('#a6ff00');
        $chart->dataset('Total', 'bar', $c)->backgroundcolor('#575553')->color('#575553');
        $chart->height(400);

        $processes = DB::select("select departmentname from departments order by departmentname ASC");
        $process = [];
        foreach ($processes as $key) {
            array_push($process, $key->departmentname);
        }

        $phigh = DB::select("select s.departmentname,COUNT(r.category)AS number
                    FROM  ohsrisk AS r
                    right JOIN departments AS s
                    ON r.department= s.id
                    and  r.category='High' and r.active='Yes'
                    group by s.departmentname
                    order by s.departmentname ASC
                   ");

        $pmedium = DB::select("select s.departmentname,COUNT(r.category)AS number
                    FROM  ohsrisk AS r
                    right JOIN departments AS s
                    ON r.department= s.id
                    and  r.category='Medium' and r.active='Yes'
                    group by s.departmentname
                    order by s.departmentname ASC
                   ");

        $plow = DB::select("select s.departmentname,COUNT(r.category)AS number
                    FROM  ohsrisk AS r
                    right JOIN departments AS s
                    ON r.department= s.id
                    and  r.category='Low' and r.active='Yes'
                    group by s.departmentname
                    order by s.departmentname ASC
                   ");

        $highp = [];
        foreach ($phigh as $key) {
            array_push($highp, $key->number);
        }
        $mediump = [];
        foreach ($pmedium as $key) {
            array_push($mediump, $key->number);
        }
        $lowp = [];
        foreach ($plow as $key) {
            array_push($lowp, $key->number);
        }

        $chart2 = new OhsRiskAnalysis;
        $chart2->title("Ohs Risk Summary(High)-Department Wise");
        $chart2->labels($process);
        $chart2->dataset('High', 'bar', $highp)->backgroundcolor('#f7533e')->color('#f7533e');
        $chart2->height(200);

        $chart3 = new OhsRiskAnalysis;
        $chart3->title("Ohs Risk Summary(Medium)-Department Wise");
        $chart3->labels($process);
        $chart3->dataset('Medium', 'bar', $mediump)->backgroundcolor('#FFD700')->color('#FFD700');
        $chart3->height(200);

        $chart4 = new OhsRiskAnalysis;
        $chart4->title("Ohs Risk Summary(Low)-Department Wise");
        $chart4->labels($process);
        $chart4->dataset('Medium', 'bar', $lowp)->backgroundcolor('#baeb34')->color('#baeb34');
        $chart4->height(200);

        $models = DB::table('modenadisable')->First();

        return view('user.ohsrisk.list')->with('data2', $data2)
            ->withDepartments($departments)
            ->withCategories($categories)
            ->withLocations($locations)
            ->with('dep', $dep)
            ->with('hses', $hses)
            ->with('model', $models)

            ->with('data3', $data3)

            ->with('chart', $chart)
            ->with('chart2', $chart2)
            ->with('chart3', $chart3)
            ->with('chart4', $chart4)

            ->with('data1', $data1)
            ->with('data_1', $data1)
            ->withMr($mr);
    }

    public function masterfiltr(Request $req)
    {
        $ID = Auth::user()->employeeid;
        $poss = DB::table('users')->where('employeeid', $ID)->get();
        foreach ($poss as $dat) {
            $e = $dat->email;
        }
        $e = Auth::user()->email;
        $dep = DB::table('departments')->where('hod', $e)->get('departmentname');
        $dept = null;
        $hses = DB::table('hses')->pluck('email');

        $departments = Departments::all();
        $mr = DB::table('representatives')->pluck('email');
        $categories = Ohsrisk::select('category')->distinct()->get();
        $locations = Ohs::select('location')->distinct()->get();
        $dept = $req->input('dept');
        $cate = $req->input('category');
        $loc = $req->input('location');

        $data1 = Ohs
            ::join('ohsrisk', 'ohs.id', '=', 'ohsrisk.ohs_id')
            ->select(
                'ohs.id',
                'ohs.risk_status',
                'ohs.actid',
                'ohs.department',
                'ohs.type',
                'ohs.proposechange',
                'ohs.postedby',
                'ohs.team',
                'ohs.location',
                'ohs.legal',
                'ohs.activity',
                'ohs.approvedby'
            )
            ->orderBy('ohs.created_at', 'desc')
            ->distinct()
            ->paginate(2000);

        $data2 = Ohs
            ::join('ohsrisk', 'ohs.id', '=', 'ohsrisk.ohs_id')
            ->select(
                'ohsrisk.id',
                'ohsrisk.ohs_id',
                'ohs.risk_status',
                'ohsrisk.category',
                'ohsrisk.R_NR_EM',
                'ohsrisk.hazards',
                'ohsrisk.affect',
                'ohsrisk.control',
                'ohs.actid',
                'ohs.department',
                'ohs.type',
                'ohs.proposechange',
                'ohs.postedby',
                'ohs.team',
                'ohs.location',
                'ohs.legal',
                'ohs.activity',
                'ohs.approvedby',
                'ohsrisk.monitor',
                'ohsrisk.OrS',
                'ohsrisk.OrL',
                'ohsrisk.OrR',
                'ohsrisk.additional',
                'ohsrisk.RS',
                'ohsrisk.RL',
                'ohsrisk.RR',
                'ohsrisk.proc_no',
                'ohsrisk.procedur',
                'ohsrisk.created_at',
                'ohsrisk.reviewed_at',
                'ohsrisk.riskid'
            )
            ->where('ohsrisk.category', '!=', 'Low')
            ->distinct()
            ->paginate(2000);

        //--------------------------Register
        $ID = Auth::user()->employeeid;
        $poss = DB::table('users')->where('employeeid', $ID)->get();
        foreach ($poss as $dat) {
            $e = $dat->email;
        }
        $e = Auth::user()->email; // added this
        $dep = DB::table('departments')->where('hod', $e)->get('departmentname');

        $data_1 = Ohs
            ::join('ohsrisk', 'ohs.id', '=', 'ohsrisk.ohs_id')
            ->select(
                'ohs.id',
                'ohs.risk_status',
                'ohs.actid',
                'ohs.department',
                'ohs.type',
                'ohs.proposechange',
                'ohs.postedby',
                'ohs.team',
                'ohs.location',
                'ohs.legal',
                'ohs.activity',
                'ohs.approvedby'
            )
            ->where('ohsrisk.department', $dept)
            ->orwhere('ohsrisk.category', '=', $cate)
            ->orwhere('ohs.location', '=', $loc)
            ->orderBy('department')
            ->distinct()
            ->paginate(2000);
        $data3 = Ohs
            ::join('ohsrisk', 'ohs.id', '=', 'ohsrisk.ohs_id')
            ->select(
                'ohsrisk.ohs_id',
                'ohsrisk.id',
                'ohs.risk_status',
                'ohsrisk.category',
                'ohsrisk.R_NR_EM',
                'ohsrisk.hazards',
                'ohsrisk.affect',
                'ohsrisk.control',
                'ohs.actid',
                'ohs.department',
                'ohs.type',
                'ohs.proposechange',
                'ohs.postedby',
                'ohs.team',
                'ohs.location',
                'ohs.legal',
                'ohs.activity',
                'ohs.approvedby',
                'ohsrisk.monitor',
                'ohsrisk.OrS',
                'ohsrisk.OrL',
                'ohsrisk.OrR',
                'ohsrisk.additional',
                'ohsrisk.RS',
                'ohsrisk.RL',
                'ohsrisk.RR',
                'ohsrisk.proc_no',
                'ohsrisk.procedur',
                'ohsrisk.created_at',
                'ohsrisk.reviewed_at',
                'ohsrisk.riskid'
            )
            ->wherein('ohsrisk.category', ['High', 'Medium'])
            ->where('ohsrisk.department', $dept)
            ->orwhere('ohsrisk.category', '=', $cate)
            ->orwhere('ohs.location', '=', $loc)
            ->paginate(2000);

        $data3->appends(array(
            'department' => $req->input('dept'),
            'category' => $req->input('cate'),
            'location' => $req->input('loc'),
        ));

        //---------------------Analysis

        $chart = new OhsRiskAnalysis;
        $chart->title("Ohs Risk Summary-Department Wise");
        $names = DB::select("select departmentname from departments order by departmentname ASC");
        $x = [];
        foreach ($names as $key) {
            array_push($x, $key->departmentname);
        }
        $chart->labels($x);
        $num = DB::select("select s.departmentname,COUNT(r.category)AS number
                            FROM  ohsrisk AS r
                            right JOIN departments AS s
                            ON r.department= s.id
                            and  r.category='High' and r.active='Yes'
                            group by s.departmentname
                            order by s.departmentname ASC
                        ");

        $num1 = DB::select("select s.departmentname,COUNT(r.category)AS number
                            FROM  ohsrisk AS r
                            right JOIN departments AS s
                            ON r.department= s.id
                            and  r.category='Medium' and r.active='Yes'
                            group by s.departmentname
                            order by s.departmentname ASC
                        ");

        $num2 = DB::select("select s.departmentname,COUNT(r.category)AS number
                            FROM  ohsrisk AS r
                            right JOIN departments AS s
                            ON r.department= s.id
                            and  r.category='Low' and r.active='Yes'
                            group by s.departmentname
                            order by s.departmentname ASC
                        ");
        $total = DB::select("select s.departmentname,COUNT(r.category)AS number
                            FROM  ohsrisk AS r
                            right JOIN departments AS s
                            ON r.department= s.id
                            and r.active='Yes'
                            group by s.departmentname
                            order by s.departmentname ASC
                        ");

        $a = [];
        foreach ($num as $key) {
            array_push($a, $key->number);
        }
        $b = [];
        foreach ($num1 as $key) {
            array_push($b, $key->number);
        }
        $c = [];
        foreach ($num2 as $key) {
            array_push($c, $key->number);
        }
        $chart->dataset('High', 'bar', $a)->backgroundcolor('#f7533e')->color('#f7533e');
        $chart->dataset('Medium', 'bar', $b)->backgroundcolor('#FFD700')->color('#FFD700');
        $chart->dataset('Low', 'bar', $c)->backgroundcolor('#a6ff00')->color('#a6ff00');
        $chart->dataset('Total', 'bar', $c)->backgroundcolor('#575553')->color('#575553');
        $chart->height(400);

        $processes = DB::select("select departmentname from departments order by departmentname ASC");
        $process = [];
        foreach ($processes as $key) {
            array_push($process, $key->departmentname);
        }

        $phigh = DB::select("select s.departmentname,COUNT(r.category)AS number
                            FROM  ohsrisk AS r
                            right JOIN departments AS s
                            ON r.department= s.id
                            and  r.category='High' and r.active='Yes'
                            group by s.departmentname
                            order by s.departmentname ASC
                        ");

        $pmedium = DB::select("select s.departmentname,COUNT(r.category)AS number
                            FROM  ohsrisk AS r
                            right JOIN departments AS s
                            ON r.department= s.id
                            and  r.category='Medium' and r.active='Yes'
                            group by s.departmentname
                            order by s.departmentname ASC
                        ");

        $plow = DB::select("select s.departmentname,COUNT(r.category)AS number
                            FROM  ohsrisk AS r
                            right JOIN departments AS s
                            ON r.department= s.id
                            and  r.category='Low' and r.active='Yes'
                            group by s.departmentname
                            order by s.departmentname ASC
                        ");

        $highp = [];
        foreach ($phigh as $key) {
            array_push($highp, $key->number);
        }
        $mediump = [];
        foreach ($pmedium as $key) {
            array_push($mediump, $key->number);
        }
        $lowp = [];
        foreach ($plow as $key) {
            array_push($lowp, $key->number);
        }

        $chart2 = new OhsRiskAnalysis;
        $chart2->title("Ohs Risk Summary(High)-Department Wise");
        $chart2->labels($process);
        $chart2->dataset('High', 'bar', $highp)->backgroundcolor('#f7533e')->color('#f7533e');
        $chart2->height(200);

        $chart3 = new OhsRiskAnalysis;
        $chart3->title("Ohs Risk Summary(Medium)-Department Wise");
        $chart3->labels($process);
        $chart3->dataset('Medium', 'bar', $mediump)->backgroundcolor('#FFD700')->color('#FFD700');
        $chart3->height(200);

        $chart4 = new OhsRiskAnalysis;
        $chart4->title("Ohs Risk Summary(Low)-Department Wise");
        $chart4->labels($process);
        $chart4->dataset('Medium', 'bar', $lowp)->backgroundcolor('#baeb34')->color('#baeb34');
        $chart4->height(200);

        $models = DB::table('modenadisable')->First();

        return view('user.ohsrisk.list')->withDepartments($departments)
            ->withCategories($categories)
            ->withLocations($locations)
            ->with('dep', $dep)
            ->with('hses', $hses)
            ->with('model', $models)
            ->with('chart', $chart)
            ->with('chart2', $chart2)
            ->with('chart3', $chart3)
            ->with('chart4', $chart4)
            ->with('data1', $data1)
            ->with('data2', $data2)
            ->with('data_1', $data_1)
            ->with('data3', $data3)
            ->withMr($mr);
    }

    public function addmore(?string $type = null)
    {
        if (isset($_GET['val'])) {
            $ohsinfo = DB::table('ohsinfo')->get();
            $Rid = $_GET['val'];
            $data = Ohs::where('id', $Rid)->get();
            $models = DB::table('modenadisable')->First();
            return view('user/ohsrisk/addmore')->withData($data)->withRid($Rid)->with('model', $models)->withOhsinfo($ohsinfo)->with('type', $type);
        }
    }

    public function insertmore(Request $req)
    {
        $illustrations = app(\App\Services\AssessmentIllustrations::class)->forRows('risk', $req->input('doc'));
        app(\App\Services\OhsControlReview::class)->validateNewRisks($req);
        $m = count($req->doc);
        $department = $req->input('department');
        $department_id = Departments::where('departmentname', $department)->value('id');
        $type = $req->input('type');
        $created_at = $req->input('date_created');
        $activity = $req->input('activity');
        $legal = $req->input('legal');
        $location = $req->input('location');
        $team = $req->input('team');
        $postedby = $req->input('postedby');
        $Rid = $req->input('Rid');

        date_default_timezone_set('Asia/Kuwait');
        $created_at = date('d-m-Y h:i:s A', time());
        $data = array(
            'created_at' => $created_at,
            'department' => $department,
            'type' => $type,
            'legal' => $legal,
            'team' => $team,
            'location' => $location,
            'activity' => $activity,
            'postedby' => $postedby,
            'created_at' => $created_at,
            'risk_status' => 'Review Pending',
        );

        $d = Ohsrisk::where('ohs_id', $Rid)->latest('riskid')->pluck('riskid')->first();
        $n = $m + $d;
        foreach ($req->doc as $key => $value) {
            ['OrR' => $OrR, 'RR' => $RR, 'category' => $category] = $this->scoreRisk($value);

            if ($d <= $n) {
                $d = $d + 1;
            }

            $data1 = array(
                'ohs_id' => $Rid,
                'department' => $department_id,
                'R_NR_EM' => $value['R_NR_EM'],
                'hazards' => $value['hazards'],
                'affect' => $value['affect'],
                'control' => $value['control'],
                'OrS' => $value['OrS'],
                'OrL' => $value['OrL'],
                'additional' => $value['additional'],
                'RS' => $value['RS'],
                'RL' => $value['RL'],
                'monitor' => $value['monitor'],
                'OrR' => $OrR,
                'RR' => $RR,
                'created_at' => $created_at,
                'category' => $category,
                'riskid' => $d,
            );
            Ohsrisk::insert($data1 + ($illustrations[$key] ?? []));
        }
        //inserting values to activity table
        $activity = "New Risk is Added to the existing Activity " . $activity . " where Activity Id is " . $Rid;
        $date = Carbon::now()->toDateTimeString();
        $date = Carbon::parse($date);
        $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user');
        DB::table('viewactivity')->insert($datas);
        //end of superadmin code
        Session::flash('msg', "Request sent for approval Successfully");
        $models = DB::table('modenadisable')->First();
        app(ModuleDraftController::class)->clearAssessmentDraft($req, 'ohsrisk', 'add-'.(int) $Rid);
        return redirect()->back()->with('model', $models);
    }

    public function action(Request $req, ?string $type = null)
    {
        if (isset($_GET['val'])) {
            $id = $_GET['val'];
            $data = Ohsrisk::where('id', $id)->get();
            $models = DB::table('modenadisable')->First();
            return view('user.ohsrisk.action')->withId($id)->withData($data)->with('model', $models)->with('type', $type);
        }
    }

    public function control_pro(Request $req)
    {
        $proc_no = $req->input('proc_no');
        $procedure = $req->input('procedure');
        $id = $req->input('id');
        $ohs_id = Ohsrisk::where('id', $id)->value('ohs_id');
        $location = Ohs::where('id', $ohs_id)->value('location');
        $department_id = Ohs::where('id', $ohs_id)->value('department');
        $department_name = Departments::where('id', $department_id)->value('departmentname');

        $reviewed_at = date('Y-m-d H:i:s', time());

        $data = array(
            'reviewed_at' => $reviewed_at,
            'proc_no' => $proc_no,
            'procedur' => $procedure,
        );

        Ohsrisk::where('id', $id)
            ->update($data);
        //inserting values to activity table
        $Rid = Ohsrisk::where('id', $id)->pluck('ohs_id');
        $activity = "Control Procedure is Added to the OHS Risk where id is " . $id . " and  where Activity Id is " . $Rid;
        $date = Carbon::now()->toDateTimeString();
        $date = Carbon::parse($date);
        $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user');
        DB::table('viewactivity')->insert($datas);
        //end of superadmin code

        $models = DB::table('modenadisable')->First();
        return redirect('/user/ohsrisk/list/' . $department_name . '/' . $location)->with('model', $models);
    }

    public function adds(?string $type = null)
    {
        app(\App\Services\AssessmentDecisionAccess::class)->authorize(request(), false, 'initial');
        if (isset($_GET['val'])) {
            $Rid = $_GET['val'];

            $data = Ohs::where('id', $Rid)->get();
            $data1 = Ohsrisk::where('ohs_id', $Rid)->get();
            $mn = DB::table('departments')->get();
            $models = DB::table('modenadisable')->First();
            return view('user/ohsrisk/review')->with('model', $models)->withData($data)->withMn($mn)->with('Rid', $Rid)->withData1($data1)->with('type', $type);
        }
    }

    public function updateinitial(Request $req)
    {
        return $this->saveRiskDecision($req, 'initial');
    }

    public function addsecondary(?string $type = null)
    {
        app(\App\Services\AssessmentDecisionAccess::class)->authorize(request(), false, 'periodic');
        if (isset($_GET['val'])) {
            $Rid = $_GET['val'];
            $data = Ohs::where('id', $Rid)->get();
            $data1 = Ohsrisk::where('ohs_id', $Rid)->get();
            $mn = DB::table('departments')->get();
            $models = DB::table('modenadisable')->First();
            return view('user/ohsrisk/secondaryreview')->with('model', $models)->withData($data)->withMn($mn)->with('Rid', $Rid)->withData1($data1)->with('type', $type);
        }
    }

    public function updatesecondary(Request $req)
    {
        return $this->saveRiskDecision($req, 'periodic');
    }

    private function saveRiskDecision(Request $req, string $stage)
    {
        $input = $req->validate([
            'question' => 'required|in:1,2', 'proposal' => 'required_if:question,1|nullable|string|max:2000',
        ]);
        $rows = $this->submittedRisks($req, 'slno');
        $id = (int) $req->input('posted');
        $status = (int) $input['question'] === 2 ? 'Reviewed' : 'Rejected';
        $parent = DB::transaction(function () use ($req, $stage, $input, $rows, $id, $status) {
            $parent = Ohs::where('id', $id)->lockForUpdate()->firstOrFail();
            app(\App\Services\AssessmentDecisionAccess::class)->authorize($req, false, $stage);
            $items = Ohsrisk::where('ohs_id', $id);
            AssessmentSubmission::verifyItems($rows, (clone $items)->lockForUpdate()->pluck('id'), 'slno');

            $approver = $stage === 'initial' && $status === 'Reviewed' ? ['approvedby' => $req->user()->employeeid] : [];
            foreach ($rows as $itemId => $row) {
                (clone $items)->where('id', $itemId)->update($this->scoreRisk($row) + $approver + ['risk_status' => $status]);
            }
            Ohs::where('id', $id)->update($approver + [
                'risk_status' => $status, 'last_review_date' => now(),
                'reviewed_at' => now()->format('d-m-Y h:i:s A'),
                'proposechange' => $status === 'Rejected' ? $input['proposal'] : null,
            ]);
            AssessmentSubmission::event($req, 'ohs', $id, $stage, $status, $input['proposal'] ?? null);
            AssessmentSubmission::log($req, "OHS assessment {$id} completed {$stage} with status {$status}.");

            return $parent;
        });
        if ($stage === 'initial' && $status === 'Reviewed') {
            $maildata = ['actid' => $parent->actid, 'department' => $parent->department, 'type' => $parent->type];
            $emails = DB::table('users')->where('employeeid', $parent->postedby)->pluck('email')
                ->merge(DB::table('departments')->where('id', $parent->department)->pluck('hod'))->filter()->unique();
            foreach ($emails as $email) {
                try {
                    \App\Services\ModuleMailer::sendAfterSave($email, new OhsRiskReviewed($maildata), 'ohsrisk');
                } catch (\Throwable $error) {
                    report($error);
                }
            }
        }

        return redirect()->route('ohsrisk.assessment', ['assessmentId' => $id])
            ->with('assessment_decision_saved', $status === 'Rejected' ? 'Assessment returned for changes.' : 'Review completed.');
    }

    private function submittedRisks(Request $request, string $idField): array
    {
        return AssessmentSubmission::items($request, $idField, [
            'hazards' => 'required|string', 'R_NR_EM' => 'required|string', 'affect' => 'nullable|string',
            'control' => 'nullable|string', 'additional' => 'nullable|string', 'monitor' => 'nullable|string',
            'OrS' => 'required|integer|between:1,4', 'OrL' => 'required|integer|between:1,4',
            'RS' => 'required|integer|between:1,4', 'RL' => 'required|integer|between:1,4',
        ]);
    }

    private function scoreRisk(array $row): array
    {
        $residual = $row['RS'] * $row['RL'];

        return [
            'OrR' => $row['OrS'] * $row['OrL'], 'RR' => $residual,
            'category' => $residual >= 8 ? 'High' : ($residual >= 4 ? 'Medium' : 'Low'),
        ] + $row;
    }

    public function resubmit(?string $pagetype = null)
    {
        if (isset($_GET['val'])) {
            $Rid = $_GET['val'];

            $record = Ohs::where('id', $Rid)->firstOrFail();
            abort_unless($record->postedby && (string) $record->postedby === (string) Auth::user()->employeeid, 403);
            abort_unless($record->risk_status === 'Rejected', 409);
            $data = Ohs::where('id', $Rid)->get();
            $data1 = Ohsrisk::where('ohs_id', $Rid)->get();
            $mn = DB::table('departments')->get();
            $departments = Departments::all();
            $users = User::all();
            foreach ($data as $dat) {
                $dep = $dat->dept ? $dat->dept->departmentname : '-';
                $type = $dat->type;
            }
            $models = DB::table('modenadisable')->First();
            return view('user/ohsrisk/resubmit')->withDep($dep)
                ->withType($type)
                ->withDepartments($departments)
                ->withData($data)
                ->withMn($mn)
                ->with('Rid', $Rid)
                ->with('pagetype', $pagetype)
                ->withData1($data1)
                ->with('model', $models);
        }
    }

    public function updateresubmit(Request $req)
    {
        $rows = $this->submittedRisks($req, 'idd');
        $fields = $req->validate([
            'department' => 'required|integer|exists:departments,id', 'activity' => 'required|string',
            'type' => 'required|string', 'legal' => 'nullable|string',
            'team' => 'nullable|string',
        ]);
        $id = (int) $req->input('posted');

        DB::transaction(function () use ($id, $rows, $fields, $req) {
            $assessment = Ohs::where('id', $id)->lockForUpdate()->firstOrFail();
            abort_unless($req->user()->employeeid && (string) $assessment->postedby === (string) $req->user()->employeeid, 403);
            abort_unless($assessment->risk_status === 'Rejected', 409, 'This assessment is no longer awaiting resubmission.');
            $items = Ohsrisk::where('ohs_id', $id);
            AssessmentSubmission::verifyItems($rows, (clone $items)->lockForUpdate()->pluck('id'), 'idd');

            foreach ($rows as $itemId => $row) {
                (clone $items)->where('id', $itemId)->update($this->scoreRisk($row) + [
                    'risk_status' => 'Review Pending', 'department' => $fields['department'], 'active' => 'Yes',
                ]);
            }
            Ohs::where('id', $id)->update($fields + ['risk_status' => 'Review Pending']);
            AssessmentSubmission::event($req, 'ohs', $id, 'resubmit', 'Review Pending');
            AssessmentSubmission::log($req, "OHS assessment {$id} resubmitted for review.");
        });

        return redirect()->route('ohsrisk.register')->with('mssg', 'Assessment resubmitted for review.');
    }

    // public function search(Request $req)

    // {

    //     $ID = Auth::user()->employeeid;
    //     $poss = DB::table('users')->where('employeeid', $ID)->get();
    //     foreach ($poss as $dat) {
    //         $e = $dat->email;
    //     }
    //     $e = Auth::user()->email; // added this
    //     $dep = DB::table('departments')->where('hod', $e)->get('departmentname');
    //     $mr = DB::table('representatives')->pluck('email');
    //     $hses = DB::table('hses')->pluck('email');
    //     $departments = Departments::all();
    //     $categories =  Ohsrisk::select('category')->distinct()->get();
    //     $locations =  Ohs::select('location')->distinct()->get();

    //     $keyword = $req->input('keyword');

    //     $data1 = Ohs
    //         ::join('ohsrisk', 'ohs.id', '=', 'ohsrisk.ohs_id')
    //         ->select('ohs.id', 'ohs.actid', 'ohs.department', 'ohs.activity', 'ohs.risk_status', 'ohs.postedby')
    //         ->where(function ($query) use ($req) {
    //             $query
    //                 ->where('ohs.department', '=', Departments::where('departmentname', $req->input('keyword'))->value('id'))
    //                 ->orwhere('ohs.actid', '=', $req->input('keyword'))
    //                 ->orwhere('ohsrisk.risk_status', '=', $req->input('keyword'))
    //                 ->orwhere('ohsrisk.category', '=', $req->input('keyword'))
    //                 ->orwhere('ohsrisk.R_NR_EM', '=', $req->input('keyword'))
    //                 ->orwhere('ohsrisk.hazards', '=', $req->input('keyword'))
    //                 ->orwhere('ohsrisk.affect', '=', $req->input('keyword'))
    //                 ->orwhere('ohsrisk.control', '=', $req->input('keyword'))
    //                 ->orwhere('ohs.actid', '=', $req->input('keyword'))
    //                 ->orWhere('ohs.type', '=', $req->input('keyword'))
    //                 ->orwhere('ohs.proposechange', '=', $req->input('keyword'))
    //                 ->orWhere('ohs.team', '=', $req->input('keyword'))
    //                 ->orWhere('ohs.location', '=', $req->input('keyword'))
    //                 ->orWhere('ohs.legal', '=', $req->input('keyword'))
    //                 ->orWhere('ohs.activity', '=', $req->input('keyword'))
    //                 ->orWhere('ohsrisk.monitor', '=', $req->input('keyword'))
    //                 ->orWhere('ohsrisk.proc_no', '=', $req->input('keyword'))
    //                 ->orWhere('ohsrisk.procedur', '=', $req->input('keyword'));
    //         })

    //         ->wherein('ohs.risk_status', ['Review Pending', 'Reviewed', 'Approved', 'Rejected'])
    //         ->orderBy('department')
    //         ->distinct()
    //         ->paginate(2000)
    //         ->setpath('');

    //     $data2 = Ohs
    //         ::join('ohsrisk', 'ohs.id', '=', 'ohsrisk.ohs_id')
    //         ->select(
    //             'ohsrisk.ohs_id',
    //             'ohsrisk.id',
    //             'ohs.risk_status',
    //             'ohsrisk.category',
    //             'ohsrisk.R_NR_EM',
    //             'ohsrisk.hazards',
    //             'ohsrisk.affect',
    //             'ohsrisk.control',
    //             'ohs.actid',
    //             'ohs.department',
    //             'ohs.type',
    //             'ohs.proposechange',
    //             'ohs.postedby',
    //             'ohs.team',
    //             'ohs.location',
    //             'ohs.legal',
    //             'ohs.activity',
    //             'ohs.approvedby',
    //             'ohsrisk.monitor',
    //             'ohsrisk.OrS',
    //             'ohsrisk.OrL',
    //             'ohsrisk.OrR',
    //             'ohsrisk.additional',
    //             'ohsrisk.RS',
    //             'ohsrisk.RL',
    //             'ohsrisk.RR',
    //             'ohsrisk.proc_no',
    //             'ohsrisk.procedur',
    //             'ohsrisk.created_at',
    //             'ohsrisk.reviewed_at',
    //             'ohsrisk.riskid'
    //         )
    //         ->where(function ($query) use ($req) {
    //             $query
    //                 ->where('ohs.department', '=', Departments::where('departmentname', $req->input('keyword'))->value('id'))
    //                 //->where('ohs.department', '=', $req->input('keyword'))
    //                 ->orwhere('ohs.actid', '=', $req->input('keyword'))
    //                 ->orwhere('ohsrisk.risk_status', '=', $req->input('keyword'))
    //                 ->orwhere('ohsrisk.category', '=', $req->input('keyword'))
    //                 ->orwhere('ohsrisk.R_NR_EM', '=', $req->input('keyword'))
    //                 ->orwhere('ohsrisk.hazards', '=', $req->input('keyword'))
    //                 ->orwhere('ohsrisk.affect', '=', $req->input('keyword'))
    //                 ->orwhere('ohsrisk.control', '=', $req->input('keyword'))
    //                 ->orwhere('ohs.actid', '=', $req->input('keyword'))
    //                 ->orWhere('ohs.type', '=', $req->input('keyword'))
    //                 ->orwhere('ohs.proposechange', '=', $req->input('keyword'))
    //                 ->orWhere('ohs.team', '=', $req->input('keyword'))
    //                 ->orWhere('ohs.location', '=', $req->input('keyword'))
    //                 ->orWhere('ohs.legal', '=', $req->input('keyword'))
    //                 ->orWhere('ohs.activity', '=', $req->input('keyword'))
    //                 ->orWhere('ohsrisk.monitor', '=', $req->input('keyword'))
    //                 ->orWhere('ohsrisk.proc_no', '=', $req->input('keyword'))
    //                 ->orWhere('ohsrisk.procedur', '=', $req->input('keyword'));
    //         })

    //         ->wherein('ohs.risk_status', ['Review Pending', 'Reviewed', 'Approved', 'Rejected'])
    //         //->orderBy('created_at','desc')
    //         ->paginate(2000)
    //         ->setpath('');

    //     //-------------------Register
    //     $data3 = Ohs
    //         ::join('ohsrisk', 'ohs.id', '=', 'ohsrisk.ohs_id')
    //         ->select(
    //             'ohsrisk.ohs_id',
    //             'ohsrisk.id',
    //             'ohs.risk_status',
    //             'ohsrisk.category',
    //             'ohsrisk.R_NR_EM',
    //             'ohsrisk.hazards',
    //             'ohsrisk.affect',
    //             'ohsrisk.control',
    //             'ohs.actid',
    //             'ohs.department',
    //             'ohs.type',
    //             'ohs.proposechange',
    //             'ohs.postedby',
    //             'ohs.team',
    //             'ohs.location',
    //             'ohs.legal',
    //             'ohs.activity',
    //             'ohs.approvedby',
    //             'ohsrisk.monitor',
    //             'ohsrisk.OrS',
    //             'ohsrisk.OrL',
    //             'ohsrisk.OrR',
    //             'ohsrisk.additional',
    //             'ohsrisk.RS',
    //             'ohsrisk.RL',
    //             'ohsrisk.RR',
    //             'ohsrisk.proc_no',
    //             'ohsrisk.procedur',
    //             'ohsrisk.created_at',
    //             'ohsrisk.reviewed_at',
    //             'ohsrisk.riskid'
    //         )
    //         ->wherein('ohsrisk.category', ['High', 'Medium'])

    //         ->where(function ($query) use ($req) {
    //             $query
    //                 ->where('ohs.department', '=', Departments::where('departmentname', $req->input('keyword'))->value('id'))
    //                 // ->where('ohs.department', '=', $req->input('keyword'))
    //                 ->orwhere('ohs.actid', '=', $req->input('keyword'))
    //                 ->orwhere('ohsrisk.risk_status', '=', $req->input('keyword'))
    //                 ->orwhere('ohsrisk.category', '=', $req->input('keyword'))
    //                 ->orwhere('ohsrisk.R_NR_EM', '=', $req->input('keyword'))
    //                 ->orwhere('ohsrisk.hazards', '=', $req->input('keyword'))
    //                 ->orwhere('ohsrisk.affect', '=', $req->input('keyword'))
    //                 ->orwhere('ohsrisk.control', '=', $req->input('keyword'))
    //                 ->orwhere('ohs.actid', '=', $req->input('keyword'))
    //                 ->orWhere('ohs.type', '=', $req->input('keyword'))
    //                 ->orwhere('ohs.proposechange', '=', $req->input('keyword'))
    //                 ->orWhere('ohs.team', '=', $req->input('keyword'))
    //                 ->orWhere('ohs.location', '=', $req->input('keyword'))
    //                 ->orWhere('ohs.legal', '=', $req->input('keyword'))
    //                 ->orWhere('ohs.activity', '=', $req->input('keyword'))
    //                 ->orWhere('ohsrisk.monitor', '=', $req->input('keyword'))
    //                 ->orWhere('ohsrisk.proc_no', '=', $req->input('keyword'))
    //                 ->orWhere('ohsrisk.procedur', '=', $req->input('keyword'));
    //         })

    //         ->wherein('ohs.risk_status', ['Review Pending', 'Reviewed', 'Approved', 'Rejected'])
    //         //->orderBy('created_at','desc')
    //         ->paginate(2000)
    //         ->setpath('');

    //     //---------------------Analysis

    //     $chart = new OhsRiskAnalysis;
    //     $chart->title("Ohs Risk Summary-Department Wise");
    //     $names = DB::select("select departmentname from departments order by departmentname ASC");
    //     $x = [];
    //     foreach ($names as $key) {
    //         array_push($x, $key->departmentname);
    //     }
    //     $chart->labels($x);
    //     $num = DB::select("select s.departmentname,COUNT(r.category)AS number
    //                 FROM  ohsrisk AS r
    //                 right JOIN departments AS s
    //                 ON r.department= s.id
    //                 and  r.category='High' and r.active='Yes'
    //                 group by s.departmentname
    //                 order by s.departmentname ASC
    //                ");

    //     $num1 = DB::select("select s.departmentname,COUNT(r.category)AS number
    //                 FROM  ohsrisk AS r
    //                 right JOIN departments AS s
    //                 ON r.department= s.id
    //                 and  r.category='Medium' and r.active='Yes'
    //                 group by s.departmentname
    //                 order by s.departmentname ASC
    //                ");

    //     $num2 = DB::select("select s.departmentname,COUNT(r.category)AS number
    //                 FROM  ohsrisk AS r
    //                 right JOIN departments AS s
    //                 ON r.department= s.id
    //                 and  r.category='Low' and r.active='Yes'
    //                 group by s.departmentname
    //                 order by s.departmentname ASC
    //                ");
    //     $total = DB::select("select s.departmentname,COUNT(r.category)AS number
    //                 FROM  ohsrisk AS r
    //                 right JOIN departments AS s
    //                 ON r.department= s.id
    //                 and r.active='Yes'
    //                 group by s.departmentname
    //                 order by s.departmentname ASC
    //                ");

    //     $a = [];
    //     foreach ($num as $key) {
    //         array_push($a, $key->number);
    //     }
    //     $b = [];
    //     foreach ($num1 as $key) {
    //         array_push($b, $key->number);
    //     }
    //     $c = [];
    //     foreach ($num2 as $key) {
    //         array_push($c, $key->number);
    //     }
    //     $chart->dataset('High', 'bar', $a)->backgroundcolor('#f7533e')->color('#f7533e');
    //     $chart->dataset('Medium', 'bar', $b)->backgroundcolor('#FFD700')->color('#FFD700');
    //     $chart->dataset('Low', 'bar', $c)->backgroundcolor('#a6ff00')->color('#a6ff00');
    //     $chart->dataset('Total', 'bar', $c)->backgroundcolor('#575553')->color('#575553');
    //     $chart->height(400);

    //     $processes = DB::select("select departmentname from departments order by departmentname ASC");
    //     $process = [];
    //     foreach ($processes as $key) {
    //         array_push($process, $key->departmentname);
    //     }

    //     $phigh = DB::select("select s.departmentname,COUNT(r.category)AS number
    //                 FROM  ohsrisk AS r
    //                 right JOIN departments AS s
    //                 ON r.department= s.id
    //                 and  r.category='High' and r.active='Yes'
    //                 group by s.departmentname
    //                 order by s.departmentname ASC
    //                ");

    //     $pmedium = DB::select("select s.departmentname,COUNT(r.category)AS number
    //                 FROM  ohsrisk AS r
    //                 right JOIN departments AS s
    //                 ON r.department= s.id
    //                 and  r.category='Medium' and r.active='Yes'
    //                 group by s.departmentname
    //                 order by s.departmentname ASC
    //                ");

    //     $plow = DB::select("select s.departmentname,COUNT(r.category)AS number
    //                 FROM  ohsrisk AS r
    //                 right JOIN departments AS s
    //                 ON r.department= s.id
    //                 and  r.category='Low' and r.active='Yes'
    //                 group by s.departmentname
    //                 order by s.departmentname ASC
    //                ");

    //     $highp = [];
    //     foreach ($phigh as $key) {
    //         array_push($highp, $key->number);
    //     }
    //     $mediump = [];
    //     foreach ($pmedium as $key) {
    //         array_push($mediump, $key->number);
    //     }
    //     $lowp = [];
    //     foreach ($plow as $key) {
    //         array_push($lowp, $key->number);
    //     }

    //     $chart2 = new OhsRiskAnalysis;
    //     $chart2->title("Ohs Risk Summary(High)-Department Wise");
    //     $chart2->labels($process);
    //     $chart2->dataset('High', 'bar', $highp)->backgroundcolor('#f7533e')->color('#f7533e');
    //     $chart2->height(200);

    //     $chart3 = new OhsRiskAnalysis;
    //     $chart3->title("Ohs Risk Summary(Medium)-Department Wise");
    //     $chart3->labels($process);
    //     $chart3->dataset('Medium', 'bar', $mediump)->backgroundcolor('#FFD700')->color('#FFD700');
    //     $chart3->height(200);

    //     $chart4 = new OhsRiskAnalysis;
    //     $chart4->title("Ohs Risk Summary(Low)-Department Wise");
    //     $chart4->labels($process);
    //     $chart4->dataset('Medium', 'bar', $lowp)->backgroundcolor('#baeb34')->color('#baeb34');
    //     $chart4->height(200);

    //     $models = DB::table('modenadisable')->First();
    //     return view('user.ohsrisk.list')
    //         ->withData1($data1)
    //         ->with('data_1', $data1)
    //         ->withData2($data2)
    //         ->with('data3', $data3)
    //         ->withDepartments($departments)
    //         ->withCategories($categories)
    //         ->withLocations($locations)
    //         ->with('dep', $dep)
    //         ->with('hses', $hses)
    //         ->with('model', $models)
    //         ->with('chart', $chart)
    //         ->with('chart2', $chart2)
    //         ->with('chart3', $chart3)
    //         ->with('chart4', $chart4)
    //         ->withMr($mr);
    // }

    public function deleteactivity(Request $request)
    {
        $input = $request->validate(['val' => 'required|integer|min:1', 'reason' => 'required|string|max:1000']);
        $id = (int) $input['val'];
        DB::transaction(function () use ($request, $input, $id) {
            $record = Ohs::where('id', $id)->lockForUpdate()->firstOrFail();
            $owner = $record->postedby && (string) $record->postedby === (string) $request->user()->employeeid;
            $privileged = (Gate::allows('delete-health') || DB::table('hses')->where('email', $request->user()->email)->exists())
                || Gate::allows('delete-all');
            abort_unless($privileged || ($owner && in_array($record->risk_status, ['Review Pending', 'Rejected'], true)), 403);
            abort_if($record->risk_status === 'Archived', 409);
            $record->delete();
            AssessmentSubmission::event($request, 'ohs', $id, 'archive', 'Archived', $input['reason']);
        });

        return redirect()->route('ohsrisk.register')->with('assessment_decision_saved', 'Assessment archived.');
    }

    public function delete()
    {
        if (isset($_GET['val'])) {
            $id = $_GET['val'];

            //inserting data to activities table
            $activity = "An Activity is Removed with ID " . $id;
            $date = Carbon::now()->toDateTimeString();
            $date = Carbon::parse($date);
            $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'admin');
            DB::table('viewactivity')->insert($datas);

            Ohsrisk::where('ohs_id', $id)->delete();
            Ohs::where('id', $id)->delete();

            $models = DB::table('modenadisable')->First();
            return redirect()->back()->with('model', $models);
        }
    }

    public function deleteohs(Request $request)
    {
        $input = $request->validate(['val' => 'required|integer|min:1']);
        $this->deleteAssessmentItem($request, (int) $input['val']);

        if ($request->boolean('return_to_record')) {
            return redirect()->back()->with('msg', 'Item deleted.');
        }

        return response()->noContent();
    }

    private function deleteAssessmentItem(Request $request, int $itemId, ?int $assessmentId = null): void
    {
        $item = Ohsrisk::where('id', $itemId)->firstOrFail();
        $id = (int) $item->ohs_id;
        abort_if($assessmentId !== null && $assessmentId !== $id, 404);
        DB::transaction(function () use ($request, $id, $itemId) {
            $record = Ohs::where('id', $id)->lockForUpdate()->firstOrFail();
            $owner = $record->postedby && (string) $record->postedby === (string) $request->user()->employeeid;
            abort_unless($owner || (Gate::allows('delete-health') || DB::table('hses')->where('email', $request->user()->email)->exists())
                || Gate::allows('delete-all'), 403);
            abort_unless(in_array($record->risk_status, ['Review Pending', 'Rejected'], true), 409,
                'Archive the reviewed assessment to retain its items and history.');
            if (Schema::hasTable('assessment_followups')) {
                abort_if(DB::table('assessment_followups')->where('module', 'ohs')
                    ->where('assessment_id', $id)->where('item_id', $itemId)->exists(), 409,
                    'Archive the assessment to preserve its follow-up evidence.');
            }
            $items = Ohsrisk::where('ohs_id', $id);
            abort_if((clone $items)->count() <= 1, 409, 'Archive the assessment to remove its last item.');
            abort_unless($items->where('id', $itemId)->delete(), 404);
            AssessmentSubmission::log($request, "Item {$itemId} deleted from ohs assessment {$id}.");
            if (Schema::hasTable('assessment_workflow_events')) {
                AssessmentSubmission::event($request, 'ohs', $id, 'item', 'Deleted', "Item #{$itemId}.");
            }
        });
    }

    //edit party
    public function editreq_ohs(?string $type = null)
    {
        if (isset($_GET['val'])) {
            $id = $_GET['val'];
            $id = explode(',', $_GET['val']);
            foreach ($id as $i) {
                $c = Ohsrisk::select('ohs_id')->where('id', $i)->first();
            }
            foreach ($c as $i) {
                $Rid = $i;
            }
            $m = count($id);
            $n = 0;
            foreach ($id as $d) {
                if ($n < $m) {
                    $subitem[] = Ohs
                        ::join('ohsrisk', 'ohs.id', '=', 'ohsrisk.ohs_id')
                        ->where('ohsrisk.id', $d)
                        ->where('ohsrisk.ohs_id', $Rid)
                        ->first();
                }
                $n = $n + 1;
            }
            $mainitem[] = Ohs::where('id', $Rid)->first();
        }

        $models = DB::table('modenadisable')->First();
        return view('user/ohsrisk/editrequest_ohs')->with('data1', $mainitem)
            ->with('data2', $subitem)
            ->with('id', $id)
            ->with('type', $type)
            ->with('model', $models);
    }

    public function editrequest_ohs(Request $req)
    {
        $sno = $req->input('sno');
        $additionalControls = $req->input('additional', []);
        $m = count($sno);
        $n = 0;
        foreach ($sno as $id) {
            $data2[] = Ohsrisk::findOrFail($id);
        }

        foreach ($data2 as $dat) {
            foreach ($sno as $s) {
                if ($dat->id == $s && $n < $m) {
                    $score = $this->scoreRisk([
                        'OrS' => $req->OrS[$n], 'OrL' => $req->OrL[$n],
                        'RS' => $req->RS[$n], 'RL' => $req->RL[$n],
                    ]);
                    Ohsrisk::where('id', $s)
                        ->update(array(
                            'R_NR_EM' => $req->R_NR_EM[$n],
                            'hazards' => $req->hazards[$n],
                            'affect' => $req->affect[$n],
                            'control' => $req->control[$n],
                            'OrS' => $req->OrS[$n],
                            'OrL' => $req->OrL[$n],
                            'OrR' => $score['OrR'],
                            'RS' => $req->RS[$n],
                            'RL' => $req->RL[$n],
                            'RR' => $score['RR'],
                            'additional' => array_key_exists($n, $additionalControls) ? $additionalControls[$n] : $dat->additional,
                            'monitor' => $req->monitor[$n],
                            'category' => $score['category'],
                        ));

                    //insert data to activity table superadmin code
                    if (Schema::hasTable('assessment_workflow_events')) {
                        AssessmentSubmission::event($req, 'ohs', (int) $dat->ohs_id, 'item', 'Edited', "Item #{$s}.");
                    }
                    $activity = "Risk is  Edited and Updated with new Details  where  ID " . $s;
                    $date = Carbon::now()->toDateTimeString();
                    $date = Carbon::parse($date);
                    $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user');
                    DB::table('viewactivity')->insert($datas);
                    //end of superadmin code

                }
            }
            $n = $n + 1;
        }
        $models = DB::table('modenadisable')->First();
        return redirect()->route('ohsrisk.register', ['items' => 1])->with('msg', 'Risks updated successfully')->with('model', $models);
    }
}
