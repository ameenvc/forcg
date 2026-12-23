<?php

namespace App\Http\Controllers;

use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use App\Services\AssessmentSubmission;
use App\Departments;
use App\Enviaspect;
use App\EnviaspectConsequence;
use App\EnviaspectControlMeasure;
use App\EnviaspectProbability;
use App\EnviaspectQuantity;
use App\EnviaspectRegulatoryRequirement;
use App\Enviaspects;

// use Validator;
use App\Environment;
use App\EnvironmentalImpactDetail;
use App\Http\Controllers\Controller;
use App\ModenaDisable;
// use App\Notifications;
use App\User;
use Auth;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB as FacadesDB;
use Illuminate\Support\Facades\Session as FacadesSession;
use Session;

class EnviaspectsController extends Controller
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
        return view('user.enviaspects.home');
    }

    public function assessmentRecord(Request $request, int $assessmentId)
    {
        return app(AssessmentRegisterController::class)->show($request, true, null, [], null, null, false, $assessmentId);
    }

    public function allAspects($type = null)
    {
        app(\App\Services\PageLoadCounter::class)->record('enviaspects');

        return app(AssessmentRegisterController::class)->show(request(), true, $type);
    }
    public function getText($items)
    {
        $items_text = '';
        foreach ($items as $item) {
            $w = $item->weightage;
            $text = showDescriptions($item->description);
            $items_text .= '<option value="' . $w . '">' . $text . ' [' . $w . '] ' . '</option>';
        }

        return $items_text;

    }
    public function addenviaspects()
    {
        $select_color = '#e6e6ff';
        $envinfo = DB::table('envinfo')->get();
        $departments = Departments::active()->get();
        $users = User::all();
        $x = 0;
        $data = Environment::get();
        $envi = DB::table('envireviewers')->get();
        $environmental_impact_details = EnvironmentalImpactDetail::all();
        $enviaspect_probabilities = EnviaspectProbability::all();
        $enviaspect_consequences = EnviaspectConsequence::all();
        $enviaspect_regulatory_requirements = EnviaspectRegulatoryRequirement::all();
        $enviaspect_quantities = EnviaspectQuantity::all();
        $enviaspect_control_measures = EnviaspectControlMeasure::all();

        $enviaspect_probabilities_text = $this->getText($enviaspect_probabilities);
        $enviaspect_consequences_text = $this->getText($enviaspect_consequences);
        $enviaspect_regulatory_requirements_text = $this->getText($enviaspect_regulatory_requirements);
        $enviaspect_quantities_text = $this->getText($enviaspect_quantities);
        $enviaspect_control_measures_text = $this->getText($enviaspect_control_measures);

        if (count($data) > 0) {
            $data = Environment::latest('created_at')->first();
            foreach ($envi as $e) {
                if (Auth::user()->email == $e->email) {
                    $x = 5;
                }
            }
            $Eid = $data->Eid;
            $k = $Eid + 1;
            $data2 = Enviaspect::where('Eid', $k)->get();
            $models = DB::table('modenadisable')->First();

            return view('user.enviaspects.add')->with([
                'model' => $models,
                'environmental_impact_details' => $environmental_impact_details,
                'x' => $x,
                'envinfo' => $envinfo,
                'departments' => $departments,
                'envi' => $envi,
                'data2' => $data2,
                'users' => $users,
                'enviaspect_probabilities' => $enviaspect_probabilities,
                'enviaspect_consequences' => $enviaspect_consequences,
                'enviaspect_regulatory_requirements' => $enviaspect_regulatory_requirements,
                'enviaspect_quantities' => $enviaspect_quantities,
                'enviaspect_control_measures' => $enviaspect_control_measures,
                'enviaspect_probabilities_text' => $enviaspect_probabilities_text,
                'enviaspect_consequences_text' => $enviaspect_consequences_text,
                'enviaspect_regulatory_requirements_text' => $enviaspect_regulatory_requirements_text,
                'enviaspect_quantities_text' => $enviaspect_quantities_text,
                'enviaspect_control_measures_text' => $enviaspect_control_measures_text,
                'select_color' => $select_color,
            ]);
        }
        $data2 = Enviaspect::get();

        $models = DB::table('modenadisable')->First();

        return view('user.enviaspects.add')->with([
            'model' => $models,
            'environmental_impact_details' => $environmental_impact_details,
            'x' => $x,
            'envinfo' => $envinfo,
            'departments' => $departments,
            'envi' => $envi,
            'data2' => $data2,
            'users' => $users,
            'enviaspect_probabilities' => $enviaspect_probabilities,
            'enviaspect_consequences' => $enviaspect_consequences,
            'enviaspect_regulatory_requirements' => $enviaspect_regulatory_requirements,
            'enviaspect_quantities' => $enviaspect_quantities,
            'enviaspect_control_measures' => $enviaspect_control_measures,
            'enviaspect_probabilities_text' => $enviaspect_probabilities_text,
            'enviaspect_consequences_text' => $enviaspect_consequences_text,
            'enviaspect_regulatory_requirements_text' => $enviaspect_regulatory_requirements_text,
            'enviaspect_quantities_text' => $enviaspect_quantities_text,
            'enviaspect_control_measures_text' => $enviaspect_control_measures_text,
            'select_color' => $select_color,
        ]);
    }

    public function displayimpactdetailajax(Request $request)
    {
        $data_id = $request->input('data_id');
        $title = EnvironmentalImpactDetail::where('id', $data_id)->value('title');
        $impact = EnvironmentalImpactDetail::where('id', $data_id)->value('impact');
        $details = EnvironmentalImpactDetail::where('id', $data_id)->value('details');

        return response()->json([
            'status' => 200,
            'title' => $title,
            'impact' => $impact,
            'details' => $details,
        ]);

    }

    public function adddcr(Request $req)
    {
        $req->validate([
            'department' => 'required|integer|exists:departments,id',
            'activity' => 'required|string',
            'location' => 'required|string',
        ]);
        $this->validateNewAspectItems($req);
        $illustrations = app(\App\Services\AssessmentIllustrations::class)->forRows('aspect', $req->input('doc'));
        $n = count($req->doc);
        $department = $req->input('department');
        $division = $req->input('division');
        $area = $req->input('area');

        $location = $req->input('location');

        $a = DB::table('users')->get();
        $e = Auth::user()->email;
        $post = Auth::user()->employeeid;
        foreach ($a as $b) {
            if ($e == $b->email) {
                $post = $b->id;
            }

        }
        $activity = $req->input('activity');
        $date = $req->input('date');
        $teams = $req->input('team');
        $created_date = date('d-m-Y h:i:s A', time());
        $created_by = Auth::user()->employeeid;
        $tea = null;
        if ($teams) {
            foreach ($teams as $team) {
                $t[] = $team;
            }
            $tea = implode(' , ', $t);
        }

        $exist = Environment::where('department', $department)->first();
        if ($exist) {

            $c = Environment::where('department', $department)->pluck('count');
            foreach ($c as $count) {
                $count = $count + 1;
            }
        } else {

            $count = "1";
        }
        $data1 = array('date' => $date, 'team' => $tea, 'count' => $count, 'department' => $department, 'division_id' => $division, 'area_id' => $area, 'activity' => $activity, 'useremail' => Auth::user()->email, 'location' => $location, 'created_at' => $created_date, 'created_by' => $created_by);

        //inserting values to activity table
        $activity = "New Environmental Activity is Added with activity name as " . $activity . ", team " . $tea . " and with department " . $department;
        $date = Carbon::now()->toDateTimeString();
        $date = Carbon::parse($date);
        $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user');
        DB::table('viewactivity')->insert($datas);
        //end of superadmin code
        $Eid = DB::table('environment')->insertGetId($data1, 'Eid');

        $d = 0;

        $supportsObligationReference = Schema::hasColumn('enviaspects', 'obligation_reference');
        foreach ($req->doc as $key => $value) {

            $total = ($value['A'] * $value['B'] * $value['C'] * $value['D'] * $value['E']);
            if ($total >= 200) {
                $HS = 'HS';
            } else if ($total < 200 && $total >= 100) {
                $HS = 'MS';
            } else {
                $HS = 'NS';
            }

            if ($d <= $n) {
                $d = $d + 1;
            }

            $post = Auth::user()->employeeid;

            $data2 = array(
                'Eid' => $Eid, 'enviaspects' => $value['enviaspects'],
                'ER' => $value['ER'],
                'potential' => $value['potential'],
                'details' => $value['details'] ?? null,
                'A' => $value['A'],
                'B' => $value['B'],
                'C' => $value['C'],
                'D' => $value['D'],
                'E' => $value['E'],
                'total' => $total, 'HS' => $HS, 'department' => $department, 'posted_by' => $post, 'aspect_id' => $d, 'created_at' => $created_date,
            );

            $data2['control'] = $value['control'] ?? null;
            if ($supportsObligationReference) {
                $data2['obligation_reference'] = $value['obligation_reference'] ?? null;
            }
            Enviaspect::insert($data2 + ($illustrations[$key] ?? []));
        }

        //inserting values to activity table
        $activity = "New Environmental Aspect is Added with Aspect name as " . $value['enviaspects'] . "  where Activity ID is  " . $Eid;
        $date = Carbon::now()->toDateTimeString();
        $date = Carbon::parse($date);
        $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user');
        DB::table('viewactivity')->insert($datas);
        //end of superadmin code
        Session::flash('msg', "Aspect added successfully");
        $models = DB::table('modenadisable')->First();

        app(ModuleDraftController::class)->clearAssessmentDraft($req, 'enviaspects', 'new');
        return redirect()->back()->withDate($date)->with('model', $models);
    }

    //new edit for locatin and activity
    public function editnew(Request $req)
    {

        abort_unless(Gate::any(['edit-enviaspect', 'edit-all']), 403);
        $input = $req->validate(['val' => 'required|integer|min:1']);
        $record = Environment::where('Eid', $input['val'])->where('status', '!=', 'Archived')->firstOrFail();
        if ($req->expectsJson()) {
            return response()->json(['view' => view('user.enviaspects.edit-assessment-modal', compact('record'))->render()])
                ->header('Cache-Control', 'private, no-store');
        }
        $data = collect([$record]);

        $models = DB::table('modenadisable')->First();
        return view('user.enviaspects.newedit')->withData($data)->with('model', $models);
    }

    public function newedit(Request $req)
    {

        abort_unless(Gate::any(['edit-enviaspect', 'edit-all']), 403);
        $input = $req->validate([
            'id' => 'required|integer|min:1',
            'activity' => 'required|string|max:255',
            'location' => 'required|string|max:255',
        ]);
        $id = $input['id'];
        $activity = $input['activity'];
        $location = $input['location'];
        DB::transaction(function () use ($req, $id, $activity, $location) {
            Environment::where('Eid', $id)->where('status', '!=', 'Archived')->lockForUpdate()->firstOrFail();
            Environment::where('Eid', $id)->update(['activity' => $activity, 'location' => $location]);
            if (Schema::hasTable('assessment_workflow_events')) {
                AssessmentSubmission::event($req, 'aspects', (int) $id, 'assessment', 'Edited', 'Activity details updated.');
            }
            $date = Carbon::now('Asia/Kuwait');
            DB::table('viewactivity')->insert([
                'name' => Auth::user()->name, 'email' => Auth::user()->email,
                'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'),
                'activity' => 'Environmental Aspect is Edited and updated with Activity name as '.$activity.'  where Activity ID is  '.$id,
                'type' => 'user',
            ]);
        });
        Session::flash('msg', 'Assessment updated successfully.');
        if ($req->expectsJson()) return response()->json(['saved' => true]);
        return redirect()->route('enviaspects.all');
    }

    //addaspect
    public function addaspect(Request $req)
    {
        $a = $req->val;
        Environment::where('Eid', $a)->where('status', '!=', 'Archived')->firstOrFail();
        $select_color = '#e6e6ff';
        $departments = Departments::active()->get();
        $data = Environment::where('Eid', $a)->get();
        $data2 = Enviaspect::where('Eid', $a)->get();
        $enviaspect_probabilities = EnviaspectProbability::all();
        $enviaspect_consequences = EnviaspectConsequence::all();
        $enviaspect_regulatory_requirements = EnviaspectRegulatoryRequirement::all();
        $enviaspect_quantities = EnviaspectQuantity::all();
        $enviaspect_control_measures = EnviaspectControlMeasure::all();
        $enviaspect_probabilities_text = $this->getText($enviaspect_probabilities);
        $enviaspect_consequences_text = $this->getText($enviaspect_consequences);
        $enviaspect_regulatory_requirements_text = $this->getText($enviaspect_regulatory_requirements);
        $enviaspect_quantities_text = $this->getText($enviaspect_quantities);
        $enviaspect_control_measures_text = $this->getText($enviaspect_control_measures);
        $environmental_impact_details = EnvironmentalImpactDetail::all();

        $models = DB::table('modenadisable')->first();

        return view('user.enviaspects.addaspect')->with([
            'departments' => $departments,
            'data' => $data,
            'data2' => $data2,
            'select_color' => $select_color,
            'enviaspect_probabilities' => $enviaspect_probabilities,
            'enviaspect_consequences' => $enviaspect_consequences,
            'enviaspect_regulatory_requirements' => $enviaspect_regulatory_requirements,
            'enviaspect_quantities' => $enviaspect_quantities,
            'enviaspect_control_measures' => $enviaspect_control_measures,
            'enviaspect_probabilities_text' => $enviaspect_probabilities_text,
            'enviaspect_consequences_text' => $enviaspect_consequences_text,
            'enviaspect_regulatory_requirements_text' => $enviaspect_regulatory_requirements_text,
            'enviaspect_quantities_text' => $enviaspect_quantities_text,
            'enviaspect_control_measures_text' => $enviaspect_control_measures_text,
            'environmental_impact_details' => $environmental_impact_details,
            'model' => $models,
        ]);

    }

    public function adddcrr(Request $req)
    {
        $this->validateNewAspectItems($req);
        $illustrations = app(\App\Services\AssessmentIllustrations::class)->forRows('aspect', $req->input('doc'));
        $m = count($req->doc);
        $id = $req->input('id');
        Environment::where('Eid', $id)->where('status', '!=', 'Archived')->firstOrFail();
        $department = $req->input('department');
        $location = $req->input('location');
        $a = DB::table('users')->get();
        $e = Auth::user()->email;
        $created_date = date('d-m-Y h:i:s A', time());
        foreach ($a as $b) {
            if ($e == $b->email) {
                $post = $b->id;
            }

            $status = 'Review Pending';
            DB::table('environment')
                ->where('Eid', $id)
                ->update(array('status' => $status));
        }
        $exist = Environment::where('department', $department)->first();
        if ($exist) {
            $c = Environment::where('department', $department)->pluck('count');
            foreach ($c as $count) {
                $count = $count + 1;
            }
        } else {
            $count = "1";
        }
        $d = Enviaspect::where('Eid', $id)->latest('aspect_id')->pluck('aspect_id')->first();
        $n = $m + $d;
        $supportsObligationReference = Schema::hasColumn('enviaspects', 'obligation_reference');
        foreach ($req->doc as $key => $value) {

            $total = ($value['A'] * $value['B'] * $value['C'] * $value['D'] * $value['E']);
            if ($total >= 200) {
                $HS = 'HS';
            } else if ($total < 200 && $total >= 100) {
                $HS = 'MS';
            } else {
                $HS = 'NS';
            }

            if ($d <= $n) {
                $d = $d + 1;
            }

            $data1 = array(
                'Eid' => $id, 'enviaspects' => $value['enviaspects'],
                'ER' => $value['ER'],
                'potential' => $value['potential'],
                'details' => $value['details'] ?? null,
                'A' => $value['A'],
                'B' => $value['B'],
                'C' => $value['C'],
                'D' => $value['D'],
                'E' => $value['E'],
                'total' => $total, 'HS' => $HS, 'department' => $department, 'posted_by' => $post, 'aspect_id' => $d, 'created_at' => $created_date,
            );
            $data1['control'] = $value['control'] ?? null;
            if ($supportsObligationReference) {
                $data1['obligation_reference'] = $value['obligation_reference'] ?? null;
            }
            Enviaspect::insert($data1 + ($illustrations[$key] ?? []));
        }
        //inserting values to activity table
        $activity = "New Environmental Aspect is Added with Aspect name as " . $value['enviaspects'] . "  where Activity ID is  " . $id;
        $date = Carbon::now()->toDateTimeString();
        $date = Carbon::parse($date);
        $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user');
        DB::table('viewactivity')->insert($datas);
        //end of superadmin code
        Session::flash('msg', "Aspect added successfully");
        $models = DB::table('modenadisable')->First();
        app(ModuleDraftController::class)->clearAssessmentDraft($req, 'enviaspects', 'add-'.(int) $id);
        return redirect()->back()->with('model', $models);
    }

    private function validateNewAspectItems(Request $request): void
    {
        $request->validate([
            'doc' => 'required|array|min:1|max:100',
            'doc.*.enviaspects' => 'required|string|max:255',
            'doc.*.ER' => 'required|in:Emergency,Non Emergency',
            'doc.*.potential' => 'required|string|max:255',
            'doc.*.details' => 'nullable|string',
            'doc.*.A' => 'required|numeric|min:0',
            'doc.*.B' => 'required|numeric|min:0',
            'doc.*.C' => 'required|numeric|min:0',
            'doc.*.D' => 'required|numeric|min:0',
            'doc.*.E' => 'required|numeric|min:0',
            'doc.*.control' => 'nullable|string|max:255',
            'doc.*.obligation_reference' => 'nullable|string|max:2000',
        ]);
    }

    public function action(int $id)
    {
        $data = DB::table('environment')
            ->join('enviaspects', 'environment.Eid', '=', 'enviaspects.Eid')
            ->where('enviaspects.slno', $id)->get();

        $models = ModenaDisable::first();

        return view('user.enviaspects.action')->with([
            'id' => $id,
            'model' => $models,
            'data' => $data,
        ]);
    }
    public function control_pro(Request $req)
    {
        $proc_no = $req->input('proc_no');
        $procedure = $req->input('procedure');
        $id = $req->input('id');

        $reviewed_at = date('Y-m-d H:i:s', time());

        $data = [
            'enviaspects.reviewed_at' => $reviewed_at,
            'enviaspects.proc_no' => $proc_no,
            'enviaspects.procedure' => $procedure,
        ];

        DB::table('environment')
            ->join('enviaspects', 'environment.Eid', '=', 'enviaspects.Eid')
            ->where('enviaspects.slno', $id)->update($data);

        //inserting values to activity table
        $Rid = DB::table('environment')
            ->join('enviaspects', 'environment.Eid', '=', 'enviaspects.Eid')
            ->where('enviaspects.slno', $id)->pluck('enviaspects.slno');
        $activity = "Control Procedure is Added to the Envirionment where id is " . $id . " and where Activity Id is " . $Rid;
        $date = Carbon::now()->toDateTimeString();
        $date = Carbon::parse($date);
        $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user');
        FacadesDB::table('viewactivity')->insert($datas);
        //end of superadmin code

        $models = Modenadisable::first();

        return redirect('/user/enviaspects/listofaspects/' . FacadesSession::get('envidept'))->with('model', $models);
    }

    public function regenviaspects($dept = null)
    {
        $department = Departments::where('departmentname', $dept)->firstOrFail();
        app(\App\Services\PageLoadCounter::class)->record('enviaspects');

        return app(AssessmentRegisterController::class)->show(request(), true, null,
            ['department' => $department->id], $dept, route('enviaspect.folder'), true);
    }

    public function regenviaspects1($location)
    {
        app(\App\Services\PageLoadCounter::class)->record('enviaspects');

        return app(AssessmentRegisterController::class)->show(request(), true, null,
            ['location' => $location], $location, route('enviaspect.folder'), true);
    }

    public function adds()
    {
        app(\App\Services\AssessmentDecisionAccess::class)->authorize(request(), true, 'initial');
        if (isset($_GET['val'])) {
            $Eid = $_GET['val'];
            $select_color = '#e6e6ff';
            $enviaspect_probabilities = EnviaspectProbability::all();
            $enviaspect_consequences = EnviaspectConsequence::all();
            $enviaspect_regulatory_requirements = EnviaspectRegulatoryRequirement::all();
            $enviaspect_quantities = EnviaspectQuantity::all();
            $enviaspect_control_measures = EnviaspectControlMeasure::all();
            $environmental_impact_details = EnvironmentalImpactDetail::all();
            $enviaspect_probabilities_text = $this->getText($enviaspect_probabilities);
            $enviaspect_consequences_text = $this->getText($enviaspect_consequences);
            $enviaspect_regulatory_requirements_text = $this->getText($enviaspect_regulatory_requirements);
            $enviaspect_quantities_text = $this->getText($enviaspect_quantities);
            $enviaspect_control_measures_text = $this->getText($enviaspect_control_measures);

            $data = Environment::where('environment.Eid', $Eid)->get();
            $data1 = Enviaspect::where('enviaspects.Eid', $Eid)->get();
            $first_row_HS_value = Enviaspect::where('Eid', $Eid)->orderBy('slno', 'ASC')->first();
            $first_row_HS_value = $first_row_HS_value ? $first_row_HS_value->HS : null;

            $mn = DB::table('departments')->get();
            $departments = Departments::all();
            $users = User::all();

            $models = DB::table('modenadisable')->first();

            return view('user/enviaspects/review')->with([
                'model' => $models,
                'select_color' => $select_color,
                'departments' => $departments,
                'users' => $users,
                'data' => $data,
                'mn' => $mn,
                'Eid' => $Eid,
                'data1' => $data1,
                'enviaspect_probabilities' => $enviaspect_probabilities,
                'enviaspect_consequences' => $enviaspect_consequences,
                'enviaspect_regulatory_requirements' => $enviaspect_regulatory_requirements,
                'enviaspect_quantities' => $enviaspect_quantities,
                'enviaspect_control_measures' => $enviaspect_control_measures,
                'environmental_impact_details' => $environmental_impact_details,
                'enviaspect_probabilities_text' => $enviaspect_probabilities_text,
                'enviaspect_consequences_text' => $enviaspect_consequences_text,
                'enviaspect_regulatory_requirements_text' => $enviaspect_regulatory_requirements_text,
                'enviaspect_quantities_text' => $enviaspect_quantities_text,
                'enviaspect_control_measures_text' => $enviaspect_control_measures_text,
                'first_row_HS_value' => $first_row_HS_value,
            ]);
        }
    }

    public function updateaspects(Request $req)
    {
        return $this->saveAspectDecision($req, 'initial');
    }

    //Approve Aspect
    public function approve(int $id)
    {
        app(\App\Services\AssessmentDecisionAccess::class)->authorize(request(), true, 'approval');
        $Eid = $id;
        $select_color = '#e6e6ff';
        $enviaspect_probabilities = EnviaspectProbability::all();
        $enviaspect_consequences = EnviaspectConsequence::all();
        $enviaspect_regulatory_requirements = EnviaspectRegulatoryRequirement::all();
        $enviaspect_quantities = EnviaspectQuantity::all();
        $enviaspect_control_measures = EnviaspectControlMeasure::all();
        $environmental_impact_details = EnvironmentalImpactDetail::all();
        $enviaspect_probabilities_text = $this->getText($enviaspect_probabilities);
        $enviaspect_consequences_text = $this->getText($enviaspect_consequences);
        $enviaspect_regulatory_requirements_text = $this->getText($enviaspect_regulatory_requirements);
        $enviaspect_quantities_text = $this->getText($enviaspect_quantities);
        $enviaspect_control_measures_text = $this->getText($enviaspect_control_measures);

        $data = Environment::where('environment.Eid', $Eid)->get();
        $data1 = Enviaspect::where('enviaspects.Eid', $Eid)->get();
        $first_row_HS_value = Enviaspect::where('Eid', $Eid)->orderBy('slno', 'ASC')->first();
        $first_row_HS_value = $first_row_HS_value ? $first_row_HS_value->HS : null;

        $mn = DB::table('departments')->get();
        $departments = Departments::all();
        $users = User::all();

        $models = DB::table('modenadisable')->first();

        return view('user.enviaspects.approve')->with([
            'model' => $models,
            'select_color' => $select_color,
            'departments' => $departments,
            'users' => $users,
            'data' => $data,
            'mn' => $mn,
            'Eid' => $Eid,
            'data1' => $data1,
            'enviaspect_probabilities' => $enviaspect_probabilities,
            'enviaspect_consequences' => $enviaspect_consequences,
            'enviaspect_regulatory_requirements' => $enviaspect_regulatory_requirements,
            'enviaspect_quantities' => $enviaspect_quantities,
            'enviaspect_control_measures' => $enviaspect_control_measures,
            'environmental_impact_details' => $environmental_impact_details,
            'enviaspect_probabilities_text' => $enviaspect_probabilities_text,
            'enviaspect_consequences_text' => $enviaspect_consequences_text,
            'enviaspect_regulatory_requirements_text' => $enviaspect_regulatory_requirements_text,
            'enviaspect_quantities_text' => $enviaspect_quantities_text,
            'enviaspect_control_measures_text' => $enviaspect_control_measures_text,
            'first_row_HS_value' => $first_row_HS_value,
        ]);

    }

    public function doApprove(Request $req)
    {
        return $this->saveAspectDecision($req, 'approval');
    }

    private function saveAspectDecision(Request $req, string $stage)
    {
        $rules = [
            'posted' => 'required|integer|min:1', 'question' => 'required|in:1,2',
            'proposal' => 'required_if:question,1|nullable|string|max:2000',
            'slno' => 'required|array|min:1', 'slno.*' => 'required|integer|distinct|min:1',
        ];
        $fields = [
            'aspects' => 'required|string', 'er' => 'nullable|string', 'potential' => 'nullable|string',
            'details' => 'nullable|string', 'control' => 'nullable|string',
            'A' => 'required|numeric|min:0', 'B' => 'required|numeric|min:0', 'C' => 'required|numeric|min:0',
            'D' => 'required|numeric|min:0', 'E' => 'required|numeric|min:0',
        ];
        foreach ($fields as $field => $rule) {
            $rules[$field] = 'required|array';
            $rules[$field.'.*'] = $rule;
        }
        $input = $req->validate($rules);
        $ids = array_values($input['slno']);
        $rows = [];
        $indices = array_keys($input['aspects']);
        foreach (array_keys($fields) as $field) {
            if (array_keys($input[$field]) !== $indices) {
                throw ValidationException::withMessages([$field => 'Complete the fields for each aspect.']);
            }
        }
        foreach ($indices as $index) {
            $row = [];
            foreach (array_keys($fields) as $field) {
                $row[$field] = $input[$field][$index];
            }
            $rows[] = $row;
        }
        $id = (int) $input['posted'];
        $status = (int) $input['question'] === 1 ? 'Rejected' : ($stage === 'approval' ? 'Approved Aspect' : 'Reviewed');
        DB::transaction(function () use ($req, $stage, $input, $id, $status, $ids, $rows) {
            $parent = Environment::where('Eid', $id)->lockForUpdate()->firstOrFail();
            app(\App\Services\AssessmentDecisionAccess::class)->authorize($req, true, $stage);
            $items = Enviaspect::where('Eid', $id);
            $existing = (clone $items)->lockForUpdate()->pluck('slno')->all();
            if (count($ids) > count($rows) || array_diff($existing, $ids) || array_diff($ids, $existing)) {
                throw ValidationException::withMessages(['slno' => 'The aspect list changed. Reopen the assessment.']);
            }
            $review = $stage === 'initial' ? ['reviewed_at' => now(), 'reviewed_by' => $req->user()->employeeid] : [];
            $reference = (int) (clone $items)->max('aspect_id');
            foreach ($rows as $index => $row) {
                $factors = array_intersect_key($row, array_flip(['A', 'B', 'C', 'D', 'E']));
                $total = array_product($factors);
                $values = $factors + $review + [
                    'enviaspects' => $row['aspects'], 'ER' => $row['er'], 'potential' => $row['potential'],
                    'details' => $row['details'], 'control' => $row['control'], 'total' => $total,
                    'HS' => $total >= 200 ? 'HS' : ($total >= 100 ? 'MS' : 'NS'), 'status' => $status,
                ];
                if (isset($ids[$index])) {
                    (clone $items)->where('slno', $ids[$index])->update($values);
                } else {
                    Enviaspect::insert($values + [
                        'Eid' => $id, 'department' => $parent->department, 'aspect_id' => ++$reference,
                        'posted_by' => $req->user()->employeeid, 'created_at' => now(),
                    ]);
                }
            }
            Environment::where('Eid', $id)->update($review + [
                'status' => $status, 'proposechanges' => $status === 'Rejected' ? $input['proposal'] : null,
            ]);
            AssessmentSubmission::event($req, 'aspects', $id, $stage, $status, $input['proposal'] ?? null);
            AssessmentSubmission::log($req, "Environmental assessment {$id} completed {$stage} with status {$status}.");
        });

        return redirect()->route('enviaspects.assessment', ['assessmentId' => $id])
            ->with('assessment_decision_saved', $status === 'Rejected' ? 'Assessment returned for changes.' : 'Decision saved.');
    }

    public function addsecondary()
    {
        app(\App\Services\AssessmentDecisionAccess::class)->authorize(request(), true, 'periodic');
        if (isset($_GET['val'])) {
            $Eid = $_GET['val'];

            $data = Environment::where('environment.Eid', $Eid)->get();
            $data1 = Enviaspect::where('enviaspects.Eid', $Eid)->get();
            $mn = DB::table('departments')->get();
            $models = DB::table('modenadisable')->First();
            return view('user/enviaspects/secondaryreview')->with('model', $models)->withData($data)->withMn($mn)->with('Eid', $Eid)->withData1($data1);
        }
    }

    public function updatesecondary(Request $req)
    {
        $decision = app(\App\Services\AssessmentDecisionAccess::class);
        $decision->authorize($req, true, 'periodic');
        $input = $req->validate([
            'slno' => 'required|array|min:1',
            'slno.*' => 'required|integer|distinct',
            'aspects' => 'required|array',
            'aspects.*' => 'required|string',
            'potential' => 'required|array',
            'control' => 'required|array',
            'er' => 'required|array',
            'A.*' => 'required|numeric',
            'B.*' => 'required|numeric',
            'C.*' => 'required|numeric',
            'D.*' => 'required|numeric',
            'E.*' => 'required|numeric',
            'proposal' => 'nullable|string',
        ]);
        $assessment = (int) $req->input('posted');
        $status = (int) $req->input('question') === 2 ? 'Reviewed' : 'Rejected';
        $user = $req->user();

        DB::transaction(function () use ($assessment, $status, $user, $input, $req, $decision) {
            $parent = Environment::where('Eid', $assessment)->lockForUpdate()->firstOrFail();
            $decision->authorize($req, true, 'periodic');
            $items = Enviaspect::where('Eid', $assessment)->lockForUpdate()->pluck('slno')->map(function ($id) {
                return (int) $id;
            })->all();
            $submitted = array_map('intval', $input['slno']);
            if (array_diff($items, $submitted) || array_diff($submitted, $items)) {
                throw ValidationException::withMessages(['slno' => 'The aspect list changed. Reopen the assessment before reviewing it.']);
            }

            $fields = ['A', 'B', 'C', 'D', 'E', 'aspects', 'potential', 'control', 'er'];
            $date = now();
            foreach ($submitted as $index => $id) {
                foreach ($fields as $field) {
                    if (!array_key_exists($index, $input[$field] ?? [])) {
                        throw ValidationException::withMessages([$field => 'Complete the fields for each aspect before submitting.']);
                    }
                }
                $factors = [];
                foreach (['A', 'B', 'C', 'D', 'E'] as $field) {
                    $factors[$field] = $input[$field][$index];
                }
                $total = array_product($factors);
                Enviaspect::where('Eid', $assessment)->where('slno', $id)->update($factors + [
                    'enviaspects' => $input['aspects'][$index],
                    'control' => $input['control'][$index],
                    'potential' => $input['potential'][$index],
                    'ER' => $input['er'][$index],
                    'total' => $total,
                    'HS' => $total >= 200 ? 'HS' : ($total >= 100 ? 'MS' : 'NS'),
                    'status' => $status,
                    'reviewed_at' => $date,
                    'reviewed_by' => $user->employeeid,
                ]);
            }

            AssessmentSubmission::event($req, 'aspects', $assessment, 'periodic', $status, $input['proposal'] ?? null);
            Environment::where('Eid', $assessment)->update([
                'status' => $status,
                'reviewed_at' => $date,
                'reviewed_by' => $user->employeeid,
                'proposechanges' => $input['proposal'] ?? null,
            ]);
            DB::table('viewactivity')->insert([
                'name' => $user->name, 'email' => $user->email, 'date' => $date->format('Y-m-d'),
                'time' => $date->format('H:i:s'), 'type' => 'user',
                'activity' => "Environmental assessment {$assessment} completed periodic review with status {$status}.",
            ]);
        });

        return redirect()->route('enviaspects.assessment', ['assessmentId' => $assessment])
            ->with('assessment_decision_saved', $status === 'Reviewed' ? 'Periodic review completed.' : 'Assessment returned for changes.');
    }

    //edit mr

    public function editenvi(Request $req)
    {
        $mr = DB::table('representatives')->pluck('email');
        $md = DB::table('managements')->pluck('email');
        $slno = $req->input('slno');

        $department = DB::table('departments')->get();
        if (isset($_GET['val'])) {
            $id = $_GET['val'];
            $id = explode(',', $_GET['val']);

            $m = count($id);

            $n = 0;
            foreach ($id as $d) {

                //$count=Enviaspect::where('E',$id)->count();
                //$x=0;
                if ($n < $m) {

                    //  if($x<$count)

                    // {

                    $data[] = Enviaspect::where('slno', $d)->first();
                }

                ///  $x=$x+1;

            }

            $n = $n + 1;
        }

        $models = DB::table('modenadisable')->First();
        $significanceOptions = [];
        foreach ([
            'A' => EnviaspectProbability::class,
            'B' => EnviaspectConsequence::class,
            'C' => EnviaspectRegulatoryRequirement::class,
            'D' => EnviaspectQuantity::class,
            'E' => EnviaspectControlMeasure::class,
        ] as $factor => $model) {
            $significanceOptions[$factor] = $model::all()->mapWithKeys(function ($option) {
                return [(string) $option->weightage => showDescriptions($option->description).' ['.$option->weightage.']'];
            })->all();
        }
        return view('user/enviaspects/editenvi')->withData($data)->with('significanceOptions', $significanceOptions)
            ->with('id', $id)
            ->with('mr', $mr)
            ->with('md', $md)
            ->with('department', $department)
        // ->withPurpose($purpose)
            ->with('model', $models);
    }

    public function editrequest_envi(Request $req)
    {
        $m = count($req->aspects);

        $aspects = $req->input('aspects');
        $er = $req->input('er');
        // $agreedaction = $req->input('purpose');
        $potential = $req->input('potential');
        $A = $req->input('A');
        $B = $req->input('B');
        $C = $req->input('C');
        $D = $req->input('D');
        $E = $req->input('E');
        $HS = $req->input('HS');
        $control = $req->input('control');

        $sno = $req->input('slno');
        $m = count($sno);
        $n = 0;
        foreach ($sno as $d) {
            if ($n < $m) {
                $data2[] = DB::table('enviaspects')
                    ->where('slno', $d)->first();
            }
        }

        foreach ($data2 as $dat) {
            foreach ($sno as $s) {
                if ($dat->slno == $s && $n < $m) {
                    $total = ($req->A[$n] * $req->B[$n] * $req->C[$n] * $req->D[$n] * $req->E[$n]);
                    if ($total >= 200) {
                        $HS = 'HS';
                    } else if ($total < 200 && $total >= 100) {
                        $HS = 'MS';
                    } else {
                        $HS = 'NS';
                    }

                    if ($d <= $n) {
                        $d = $d + 1;
                    }

                    Enviaspect::where('slno', $s)
                        ->update(array(
                            'enviaspects' => $req->aspects[$n],
                            'ER' => $req->er[$n],
                            'potential' => $req->potential[$n],
                            'A' => $req->A[$n],
                            'B' => $req->B[$n],
                            'C' => $req->C[$n],
                            'D' => $req->D[$n],
                            'E' => $req->E[$n],
                            'control' => $req->control[$n],
                            'total' => $total,
                            'HS' => $HS,

                        ));
                    if (Schema::hasTable('assessment_workflow_events')) {
                        AssessmentSubmission::event($req, 'aspects', (int) $dat->Eid, 'item', 'Edited', "Item #{$s}.");
                    }
                    //    //insert data to activity table superadmin code
                    //    $activity="Context Issue is  Edited and Updated with new Details  where  ID ".$s;
                    //    $date=Carbon::now()->toDateTimeString();
                    //    $date=Carbon::parse($date);
                    //    $datas=array('name'=>Auth::user()->name,'email'=>Auth::user()->email,'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'),'activity'=>$activity,'type'=>'user');
                    //    DB::table('viewactivity')->insert($datas);
                    //    //end of superadmin code

                }
            }
            $n = $n + 1;
        }
        $models = DB::table('modenadisable')->First();
        return redirect('/user/enviaspects/folder')->with('model', $models);
    }

    //dissaprove and propose change
    public function propose(Request $req)
    {
        if (isset($_GET['val'])) {
            $id = $_GET['val'];

            $models = DB::table('modenadisable')->First();
            return view('user.enviaspects.propose')->withId($id)->with('model', $models);
        }
    }

    public function propose_change(Request $req)
    {
        $id = $req->input('id');
        $change = $req->input('change');
        //$reviewed_date = date('d-m-Y h:i:s A', time());
        $reviewed_date = date('Y-m-d H:i:s', time());
        $reviewed_by = Auth::user()->employeeid;
        $data1 = array('status' => 'Rejected', 'reviewed_at' => $reviewed_date, 'reviewed_by' => $reviewed_by);

        Environment::where('Eid', $id)
            ->update($data1);
        $data = array('proposechanges' => $change, 'reviewed_at' => $reviewed_date, 'reviewed_by' => $reviewed_by);
        DB::table('environment')
            ->where('Eid', $id)
            ->update($data);
        //inserting values to activity table
        $act = Environment::where('Eid', $id)->pluck('activity');
        $activity = "Environmental Aspects under Actvity " . $act . " is Disapproved with reviewer praposal as " . $change . " where Activity Id is " . $id;
        $date = Carbon::now()->toDateTimeString();
        $date = Carbon::parse($date);
        $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user');
        DB::table('viewactivity')->insert($datas);
        //end of superadmin code
        $models = DB::table('modenadisable')->First();
        return redirect('/user/enviaspects/folder')->with('model', $models);
    }

    //issue deleting non-required aspects
    public function deleteaspect(Request $req)
    {

        $a = $req->val;
        $departments = Departments::all();
        $data = Environment::where('Eid', $a)->get();
        $data2 = Enviaspect::where('Eid', $a)->get();
        $models = DB::table('modenadisable')->First();
        return view('user.enviaspects.deleteaspect')->withDepartments($departments)->withData($data)->withData2($data2)->with('model', $models);
    }

    //deleting confirm
    public function deleteaspectconf(Request $request)
    {
        $input = $request->validate(['Envid' => 'required|integer|min:1', 'slno' => 'required|integer|min:1']);
        $this->deleteAssessmentItem($request, (int) $input['slno'], (int) $input['Envid']);

        return redirect()->back()->with('msg', 'Aspect deleted.');
    }

    public function deleteactivity(Request $request)
    {
        $input = $request->validate(['val' => 'required|integer|min:1', 'reason' => 'required|string|max:1000']);
        $id = (int) $input['val'];
        DB::transaction(function () use ($request, $input, $id) {
            $record = Environment::where('Eid', $id)->lockForUpdate()->firstOrFail();
            $owner = $record->useremail && $record->useremail === $request->user()->email;
            $privileged = Gate::allows('delete-enviaspect')
                || Gate::allows('delete-all');
            abort_unless($privileged || ($owner && in_array($record->status, ['Review Pending', 'Rejected'], true)), 403);
            abort_if($record->status === 'Archived', 409);
            Environment::where('Eid', $id)->update(['status' => 'Archived']);
            AssessmentSubmission::event($request, 'aspects', $id, 'archive', 'Archived', $input['reason']);
        });

        return redirect()->route('enviaspects.all')->with('assessment_decision_saved', 'Assessment archived.');
    }

    public function resubmit()
    {
        if (isset($_GET['val'])) {
            $Eid = $_GET['val'];

            $record = Environment::where('Eid', $Eid)->firstOrFail();
            abort_unless($record->useremail && $record->useremail === Auth::user()->email, 403);
            abort_unless($record->status === 'Rejected', 409);
            $data = Environment::where('environment.Eid', $Eid)->get();
            $data1 = Enviaspect::where('enviaspects.Eid', $Eid)->get();
            $mn = DB::table('departments')->get();
            $departments = Departments::all();
            $users = User::all();
            foreach ($data as $dat) {
                $dep = $dat->department;

                $team = $dat->team;
            }
            $models = DB::table('modenadisable')->First();
            return view('user/enviaspects/resubmit')->with('model', $models)->withDep($dep)->withTeam($team)->withDepartments($departments)->withUsers($users)->withData($data)->withMn($mn)->with('Eid', $Eid)->withData1($data1);
        }
    }

    public function folder()
    {
        $summary = Environment::query()->whereIn('status', [
            'Review Pending', 'Reviewed', 'Approved', 'Rejected', 'Approved Aspect',
        ])->groupBy('department')
            ->selectRaw('department, COUNT(*) as assessment_count, MAX(reviewed_at) as last_review')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending_count', ['Review Pending'])
            ->get()->keyBy('department');

        $significant = DB::table('enviaspects')->join('environment', 'environment.Eid', '=', 'enviaspects.Eid')
            ->whereIn('environment.status', ['Review Pending', 'Reviewed', 'Approved', 'Rejected', 'Approved Aspect'])
            ->where('enviaspects.HS', 'HS')
            ->groupBy('environment.department')
            ->selectRaw('environment.department, COUNT(*) as high_count')
            ->pluck('high_count', 'environment.department');

        $entries = DB::table('departments')->get()->map(function ($department) use ($summary, $significant) {
            $metrics = $summary->get($department->id);
            $review = strtotime($metrics->last_review ?? '');
            return [
                'name' => $department->departmentname,
                'url' => route('enviaspects.dep', ['department' => $department->departmentname]),
                'count' => (int) ($metrics->assessment_count ?? 0),
                'high' => (int) ($significant[$department->id] ?? 0),
                'pending' => (int) ($metrics->pending_count ?? 0),
                'review' => $review ? date('Y-m-d', $review) : null,
            ];
        });

        return view('user.assessment.directory', [
            'entries' => $entries, 'title' => 'Departments', 'context' => null, 'back' => null,
            'directoryModule' => 'Environmental Aspects', 'directoryRegister' => route('enviaspects.all'),
            'directoryCreate' => url('user/enviaspects/add'), 'model' => DB::table('modenadisable')->first(),
        ]);
    }

    public function createfolder(Request $req)
    {
        $models = DB::table('modenadisable')->First();
        $foldername = $req->input('foldername');

        $data = array('foldername' => $foldername);
        // dd($data);
        DB::table('envifolder')->insert($data);

        return redirect('/user/enviaspects/folder')->with('model', $models);
    }
    public function updateresubmit(Request $req)
    {
        $rows = AssessmentSubmission::items($req, 'slno', [
            'aspects' => 'required|string', 'er' => 'required|string', 'potential' => 'nullable|string',
            'control' => 'nullable|string', 'A' => 'required|numeric|min:0', 'B' => 'required|numeric|min:0',
            'C' => 'required|numeric|min:0', 'D' => 'required|numeric|min:0', 'E' => 'required|numeric|min:0',
        ]);
        $fields = $req->validate([
            'activity' => 'required|string', 'department' => 'required|integer|exists:departments,id',
            'date' => 'nullable|date_format:Y-m-d', 'team' => 'required|array', 'team.*' => 'required|string',
            'division' => 'nullable|integer', 'area' => 'nullable|integer', 'location' => 'nullable',
        ]);
        $id = (int) $req->input('posted');

        DB::transaction(function () use ($id, $rows, $fields, $req) {
            $assessment = Environment::where('Eid', $id)->lockForUpdate()->firstOrFail();
            abort_unless($req->user()->email && $assessment->useremail === $req->user()->email, 403);
            abort_unless($assessment->status === 'Rejected', 409, 'This assessment is no longer awaiting resubmission.');
            $items = Enviaspect::where('Eid', $id);
            AssessmentSubmission::verifyItems($rows, (clone $items)->lockForUpdate()->pluck('slno'), 'slno');

            foreach ($rows as $itemId => $row) {
                $factors = array_intersect_key($row, array_flip(['A', 'B', 'C', 'D', 'E']));
                $total = array_product($factors);
                (clone $items)->where('slno', $itemId)->update($factors + [
                    'enviaspects' => $row['aspects'], 'ER' => $row['er'], 'potential' => $row['potential'],
                    'control' => $row['control'], 'total' => $total,
                    'HS' => $total >= 200 ? 'HS' : ($total >= 100 ? 'MS' : 'NS'),
                    'status' => 'Review Pending', 'department' => $fields['department'],
                ]);
            }
            Environment::where('Eid', $id)->update([
                'status' => 'Review Pending', 'activity' => $fields['activity'], 'department' => $fields['department'],
                'division_id' => $fields['division'] ?? 0, 'area_id' => $fields['area'] ?? 0,
                'date' => $fields['date'] ?? $assessment->date, 'team' => implode(',', $fields['team']), 'location' => $fields['location'] ?? null,
            ]);
            AssessmentSubmission::event($req, 'aspects', $id, 'resubmit', 'Review Pending');
            AssessmentSubmission::log($req, "Environmental assessment {$id} resubmitted for review.");
        });

        return redirect()->route('enviaspects.all')->with('msg', 'Assessment resubmitted for review.');
    }

    //delete request
    public function delete(Request $request)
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
        $item = Enviaspect::where('slno', $itemId)->firstOrFail();
        $id = (int) $item->Eid;
        abort_if($assessmentId !== null && $assessmentId !== $id, 404);
        DB::transaction(function () use ($request, $id, $itemId) {
            $record = Environment::where('Eid', $id)->lockForUpdate()->firstOrFail();
            $owner = $record->useremail && $record->useremail === $request->user()->email;
            abort_unless($owner || Gate::allows('delete-enviaspect')
                || Gate::allows('delete-all'), 403);
            abort_unless(in_array($record->status, ['Review Pending', 'Rejected'], true), 409,
                'Archive the reviewed assessment to retain its items and history.');
            if (Schema::hasTable('assessment_followups')) {
                abort_if(DB::table('assessment_followups')->where('module', 'aspects')
                    ->where('assessment_id', $id)->where('item_id', $itemId)->exists(), 409,
                    'Archive the assessment to preserve its follow-up evidence.');
            }
            $items = Enviaspect::where('Eid', $id);
            abort_if((clone $items)->count() <= 1, 409, 'Archive the assessment to remove its last item.');
            abort_unless($items->where('slno', $itemId)->delete(), 404);
            AssessmentSubmission::log($request, "Item {$itemId} deleted from aspects assessment {$id}.");
            if (Schema::hasTable('assessment_workflow_events')) {
                AssessmentSubmission::event($request, 'aspects', $id, 'item', 'Deleted', "Item #{$itemId}.");
            }
        });
    }

    public function analysisshow(Request $request)
    {
        return app(AssessmentRegisterController::class)->overview($request, true);
    }

}
