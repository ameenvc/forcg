<?php

namespace App\Http\Controllers;

use App\Admin;
use App\Country;

// use Validator;
use App\EmailNotification;
use App\EmailNotificationsUserDetails;
use App\Http\Controllers\BaseController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\AjaxEvalProcRequest;
use App\Http\Requests\Vendor\ApproveRequest;

// use App\Notifications;
use App\Http\Requests\Vendor\EditRequest;
use App\Http\Requests\Vendor\InsertRequest;
use App\Http\Requests\Vendor\RequestEvaluationRequest;
use App\Http\Requests\Vendor\ReviewRequest;
use App\Mail\RequestEvaluation;
use App\Mail\VendorReview;
use App\Services\VendorRegister;
use App\Services\VendorWorkflow;
//use App\Type;
use App\ModenaDisable;
use App\Standards;
use App\Supplierapprovers;
use App\User;
use App\Vendor;
use App\Vendordetails;
use App\VendorHistory;
use App\Vendorresult;
use App\VendorStandard;
use App\ViewActivity;
use Carbon\Carbon;
//use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

class VendorController extends Controller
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
        return view('user.vendor.home');
    }

    //add vendor
    public function addvendor()
    {
        \Illuminate\Support\Facades\Gate::authorize('vendor-create-records');
        return view('user.vendor.addvendor', [
            'model' => DB::table('modenadisable')->first(),
            'certificateStandard' => Standards::where('name', '!=', 'Not certified')->orderBy('name')->get(),
            'countries' => Country::orderBy('country_name')->get(),
            'canSetIdentity' => auth('admin')->check() && \Illuminate\Support\Facades\Schema::hasColumn('vendor', 'vendor_account_number'),
        ]);
    }

    public function insertvendor(InsertRequest $request)
    {
        \Illuminate\Support\Facades\Gate::authorize('vendor-create-records');
        $data = $request->validated();
        return DB::transaction(function () use ($data) {
            $new = $data['vendorgroup'] === 'New';
            $trial = $new && $data['vendor_trial'] === 'yes';
            $workflow = app(\App\Services\VendorWorkflow::class);
            $vendor = new Vendor([
                'vendor_name' => $data['vendorname'], 'vendor_group' => $data['vendorgroup'],
                'scope' => $data['vendorscope'], 'country_id' => $data['vendoradd'],
                'location' => $data['vendorloc'], 'contact' => $data['vendorcontact'], 'email' => $data['vendoremail'],
                'Yoe' => (int) ($data['vendor_yoe'] ?? 0) ?: null,
                'comments' => $data['vendorcomments'] ?? null, 'comments_of_added_person' => $data['vendorcomments'] ?? null,
                'trial_order' => $new ? $data['vendor_trial'] : null,
                'outcome' => $trial ? $data['vendoroutcome'] : null,
                'approved_date' => $new ? null : $data['vendorappr'],
                'basis_approval' => $new ? null : implode(',', $data['vendorbasis_appr']),
                'Basis_addition' => $new ? implode(',', $data['vendorbasis_add']) : null,
                'vendor_type' => $data['vendortype'], 'eval' => $data['vendor_eval'], 'status' => $new ? 'under_review' : 'approved',
                'created_at' => now(), 'due_date' => null,
                'added_by' => $workflow->actorReference(),
            ] + \Illuminate\Support\Arr::only($data, ['vendor_account_number', 'vendor_legal_entity']));
            $vendor->forceFill([
                'contact_name' => $data['contact_name'] ?? null,
                'prior_approval_reference' => $new ? null : $data['prior_approval_reference'],
                'trial_order_reference' => $trial ? ($data['trial_order_reference'] ?? null) : null,
            ])->save();

            if ($data['has_certificate'] === 'yes') $vendor->standards()->sync($data['vendor_iso']);

            ViewActivity::insert([
                'name' => Auth::user()->name, 'email' => Auth::user()->email,
                'date' => now()->toDateString(), 'time' => now()->format('H:i:s'),
                'activity' => $new
                    ? 'Submitted vendor VEN'.$vendor->id.' for review · '.$vendor->vendor_name
                    : 'Registered existing vendor VEN'.$vendor->id.' using prior approval · '.$vendor->vendor_name,
                'type' => auth('admin')->check() ? 'admin' : 'user',
            ]);

            return redirect()->route('vendor.index')->with('msg', $new
                ? 'Vendor submitted for review.'
                : 'Existing vendor registered and ready for evaluation.');
        });
    }

    public function approvalQueue(Request $request, VendorRegister $register, VendorWorkflow $workflow)
    {
        $admin = Auth::guard('admin')->check();
        $canReview = $admin || Gate::allows('review-vendor');
        $canApprove = $admin || Gate::allows('approve-vendor');
        abort_unless($canReview || $canApprove, 403);

        $filters = $request->validate([
            'q' => 'nullable|string|max:200',
            'approval' => 'nullable|in:under_review,awaiting_approval',
        ]);
        $stages = array_filter([
            'under_review' => $canReview ? 'Under review' : null,
            'awaiting_approval' => $canApprove ? 'Awaiting approval' : null,
        ]);
        $vendors = $register->approvalsQuery($filters, $canReview, $canApprove, $workflow->actorReference())
            ->paginate(25)->appends($filters);

        return view('user.vendor.approval-queue', compact('vendors', 'workflow', 'stages', 'filters') + [
            'model' => ModenaDisable::first(),
        ]);
    }

    public function reviewvendor(int $id)
    {
        $vendor = Vendor::where('is_deleted', false)->findOrFail($id);
        abort_unless(app(\App\Services\VendorWorkflow::class)->allows($vendor, 'review'), 403);
        return $this->vendorForm($vendor, false, true);
    }

    public function review(ReviewRequest $request)
    {
        return DB::transaction(function () use ($request) {
            $data = $request->validated();
            $name = $request->input('vendorname');
            $id = $request->input('vendor_id');
            $iso = $request->input('vendor_iso');
            $vendor = Vendor::where('is_deleted', false)->lockForUpdate()->findOrFail($id);
            abort_unless(app(\App\Services\VendorWorkflow::class)->allows($vendor, 'review'), 403);
            $supporting = \Illuminate\Support\Arr::only($data, ['contact_name', 'prior_approval_reference', 'trial_order_reference']);
            if (auth('admin')->check() && \Illuminate\Support\Facades\Schema::hasColumn('vendor', 'vendor_account_number')) {
                $identity = \Illuminate\Support\Arr::only($data, ['vendor_account_number', 'vendor_legal_entity']);
                if (count($identity) === 2 && filled($identity['vendor_account_number'])) {
                    abort_if(Vendor::where('id', '!=', $vendor->id)->where($identity)->exists(), 409, 'Another vendor already uses that identity.');
                }
                $supporting += $identity;
            }
            Vendor::where('is_deleted', false)->where('id', $data['vendor_id'])->update($supporting + [
                'vendor_name' => $data['vendorname'],
                'scope' => $data['vendorscope'],
                'country_id' => $data['vendoradd'],
                'location' => $data['vendorloc'],
                'email' => $data['vendoremail'],
                'contact' => $data['vendorcontact'],
                'Yoe' => ($data['vendor_yoe'] ?? null)!='0' ? ($data['vendor_yoe'] ?? null) : null,
                'comments' => isset($data['vendorcomments']) ? $data['vendorcomments'] : null,
                'comments_of_reviewed_person' => isset($data['vendorcomments']) ? $data['vendorcomments'] : null,
                'vendor_type' => $data['vendortype'],
                'eval' => $data['vendor_eval'],
                'trial_order' => isset($data['vendor_trial']) ? $data['vendor_trial'] : null,
                'outcome' => isset($data['vendoroutcome']) && $data['vendor_trial'] == 'yes' ? $data['vendoroutcome'] : null,
                'reviewed_at' => now(),
                'reviewed_by' => app(\App\Services\VendorWorkflow::class)->actorReference(),
                'status' => 'awaiting_approval',
                'approved_date' => $vendor->vendor_group == 'Existing' ? ($data['vendorappr'] ?? $vendor->approved_date) : date('Y-m-d'),
                'Basis_addition' => isset($data['vendorbasis_add']) ? implode(',', $data['vendorbasis_add']) : null,
                'basis_approval' => isset($data['vendorbasis_appr']) ? implode(',', $data['vendorbasis_appr']) : null,
            ]);
            $data_to_insert_vendor_standards = [];
            if ($iso) {
                foreach ($iso as $item) {
                    $data_to_insert_vendor_standards[] = $item;
                }
            }
            $vendor->standards()->sync($data_to_insert_vendor_standards);

            Session::flash('msg', "Vendor reviewed successfully");
            //inserting values to activity table
            $activity = "Vendor with Name  " . $name . " and with id as " . $id . " is reviewed.";
            $date = Carbon::now()->toDateTimeString();
            $date = Carbon::parse($date);
            $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user');
            ViewActivity::insert($datas);
            //superadmin code ends

            return redirect()->route('vendor.my-evaluations');
        });
    }

    public function approvevendor(int $id)
    {
        $vendor = Vendor::where('is_deleted', false)->with('standards')->findOrFail($id);
        abort_unless(app(VendorWorkflow::class)->allows($vendor, 'approve'), 403);

        return $this->vendorForm($vendor, true);
    }

    public function approve(ApproveRequest $request)
    {
        return DB::transaction(function () use ($request) {
            $data = $request->validated();
            $name = $request->input('vendorname');
            $id = $request->input('vendor_id');
            $vendor = Vendor::where('is_deleted', false)->lockForUpdate()->findOrFail($id);
            abort_unless(app(\App\Services\VendorWorkflow::class)->allows($vendor, 'approve'), 403);
            if ($vendor->vendor_group === 'Existing') {
                $request->validate([
                    'vendorappr' => 'required|date|before_or_equal:today',
                    'vendorbasis_appr' => 'required|array|min:1',
                ]);
            } elseif ($vendor->vendor_group === 'New') {
                $request->validate(['vendor_trial' => 'required|in:yes,no']);
            }
            $iso = $data['has_certificate'] === 'yes' ? $data['vendor_iso'] : [];
            Vendor::where('is_deleted', false)->where('id', $data['vendor_id'])->update(\Illuminate\Support\Arr::only($data, ['contact_name', 'prior_approval_reference', 'trial_order_reference']) + [
                'vendor_name' => $data['vendorname'],
                'scope' => $data['vendorscope'],
                'country_id' => $data['vendoradd'],
                'location' => $data['vendorloc'],
                'email' => $data['vendoremail'],
                'contact' => $data['vendorcontact'],
                'Yoe' => ($data['vendor_yoe'] ?? null)!=0 ? ($data['vendor_yoe'] ?? null) : null,
                'comments' => isset($data['vendorcomments']) ? $data['vendorcomments'] : null,
                'comments_of_approved_person' => isset($data['vendorcomments']) ? $data['vendorcomments'] : null,
                'vendor_type' => $data['vendortype'],
                'eval' => $data['vendor_eval'],
                'due_date' => null,
                'trial_order' => isset($data['vendor_trial']) ? $data['vendor_trial'] : null,
                'outcome' => isset($data['vendoroutcome']) && ($data['vendor_trial'] ?? null) === 'yes' ? $data['vendoroutcome'] : null,
                'approved_at' => now(),
                'approved_by' => app(\App\Services\VendorWorkflow::class)->actorReference(),
                'status' => 'approved',
                'approved_date' => $vendor->vendor_group == 'Existing' ? ($data['vendorappr'] ?? $vendor->approved_date) : date('Y-m-d'),
                'Basis_addition' => isset($data['vendorbasis_add']) ? implode(',', $data['vendorbasis_add']) : null,
                'basis_approval' => isset($data['vendorbasis_appr']) ? implode(',', $data['vendorbasis_appr']) : null,
            ]);
            $data_to_insert_vendor_standards = [];
            if ($iso) {
                foreach ($iso as $item) {
                    $data_to_insert_vendor_standards[] = $item;
                }
            }
            $vendor->standards()->sync($data_to_insert_vendor_standards);

            Session::flash('msg', "Vendor approved successfully");
            //inserting values to activity table
            $activity = "Vendor with Name  " . $name . " and with id as " . $id . " is approved.";
            $date = Carbon::now()->toDateTimeString();
            $date = Carbon::parse($date);
            $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user');
            ViewActivity::insert($datas);
            //superadmin code ends

            return redirect()->route('vendor.my-evaluations');
        });
    }

    public function returnForChanges(Request $request, int $id)
    {
        $input = $request->validate(['reason' => 'required|string|max:1000']);
        DB::transaction(function () use ($id, $input) {
            $vendor = Vendor::where('is_deleted', false)->lockForUpdate()->findOrFail($id);
            $workflow = app(\App\Services\VendorWorkflow::class);
            abort_unless($workflow->allows($vendor, 'review') || $workflow->allows($vendor, 'approve'), 403);
            $vendor->forceFill([
                'status' => 'changes_requested', 'reviewed_at' => null, 'reviewed_by' => null,
                'comments' => $input['reason'],
            ])->save();
            $now = now();
            ViewActivity::insert([
                'name' => Auth::user()->name, 'email' => Auth::user()->email,
                'date' => $now->toDateString(), 'time' => $now->format('H:i:s'),
                'activity' => 'Returned vendor VEN'.$id.' for changes · '.$input['reason'],
                'type' => Auth::guard('admin')->check() ? 'admin' : 'user',
                'created_at' => $now, 'updated_at' => $now,
            ]);
        });

        return redirect()->route('vendor.my-evaluations')->with('msg', 'Vendor returned for changes.');
    }

    //status
    // public static function evaluate($value)
    // {
    //     $frequency_days = null;
    //     $last_evaluation_date = date('Y-m-d', strtotime(max($value->histories->pluck('evaluation_date')->toArray())));
    //     $status = 'evaluated';

    //     switch ($value->eval) {
    //         case 'quarterly':
    //             $frequency_days = ' + 91 days';
    //             break;
    //         case 'half_year':
    //             $frequency_days = ' + 185 days';
    //             break;
    //         case 'one_half_year':
    //             $frequency_days = ' + 550 days';
    //             break;
    //         case 'one_year':
    //             $frequency_days = ' + 365 days';
    //             break;
    //         case 'two_year':
    //             $frequency_days = ' + 730 days';
    //             break;
    //         case 'three_year':
    //             $frequency_days = ' + 1095 days';
    //             break;
    //         case 'four_year':
    //             $frequency_days = ' + 1460 days';
    //             break;
    //         case 'five_year':
    //             $frequency_days = ' + 1825 days';
    //             break;
    //     }

    //     $due_date = date('Y-m-d', strtotime($last_evaluation_date . $frequency_days));
    //     Vendor::where('id', $value->id)->update([
    //         'due_date' => $due_date,
    //         'status' => $status,
    //     ]);

    // }

    //vendor register
    private function registerFilters(Request $request): array
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:120',
            'rows' => 'nullable|integer|in:25,50,75,100',
            'type' => 'nullable|string|max:50',
            'group' => 'nullable|in:New,Existing',
            'due_by' => 'nullable|date_format:Y-m-d',
            'due_date' => 'nullable|date_format:Y-m-d',
            'due_period' => ['nullable', 'regex:/^[1-9][0-9]{3}(?:-(?:0[1-9]|1[0-2]))?$/D'],
            'frequency' => 'nullable|in:'.implode(',', array_keys(\App\Services\VendorWorkflow::evaluationFrequencies())),
            'approval' => 'nullable|in:approved,pending,under_review,awaiting_approval,changes_requested,unknown',
            'evaluation' => 'nullable|in:overdue,due_today,due_soon,evaluated,scheduled,not_scheduled',
        ]);
        $options = app(\App\Services\VendorRegister::class)->evaluationFilters(($filters['approval'] ?? 'approved') !== 'approved');
        foreach ($options as $key => $choices) {
            $filters += $request->validate([$key => ['nullable', \Illuminate\Validation\Rule::in(array_keys($choices))]]);
        }
        $filters['approval'] = $filters['approval'] ?? 'approved';
        if ($filters['approval'] !== 'approved') {
            unset($filters['due_by'], $filters['due_date'], $filters['due_period'], $filters['frequency'], $filters['evaluation']);
        }

        return $filters;
    }

    public function register(Request $request)
    {
        $filters = $this->registerFilters($request);
        //below is superadmin related code
        app(\App\Services\PageLoadCounter::class)->record('vendormanagement');
        // superadmin code ends

        $departments = DB::table('departments')->get();
        $results = DB::table('vendorresult')->get();
        $per1 = $results->where('id', 1)->values();
        $per2 = $results->where('id', 2)->values();
        $per3 = $results->where('id', 3)->values();
        $resultComments = $results->groupBy(function ($result) { return mb_strtolower((string) $result->result); })
            ->map(function ($matches) { return $matches->first()->comment; });
        $register = app(\App\Services\VendorRegister::class);
        $typeCounts = $register->query(\Illuminate\Support\Arr::except($filters, ['type']))
            ->select('vendor_type')->selectRaw('COUNT(*) as total')->groupBy('vendor_type')->pluck('total', 'vendor_type');
        $page = $register->query($filters);
        if ($page->getConnection()->getDriverName() === 'mysql') {
            $page->orderByRaw("CASE WHEN SUBSTRING(created_at, 3, 1) = '-' THEN
                STR_TO_DATE(created_at, '%d-%m-%Y %h:%i:%s %p') ELSE created_at END DESC");
        } else {
            $page->orderByDesc('created_at');
        }
        $page = $page->orderByDesc('id')
            ->with(['standards', 'requestEvaluatedByUser', 'endUser', 'systemAndCompliance', 'supplyChainRepresentative'])
            ->paginate((int) ($filters['rows'] ?? 25))->appends($filters);
        $data = $page->getCollection();
        $vendor_ids = $data->pluck('id')->all();
        $latestEvaluations = app(\App\Services\VendorEvaluationSummary::class)->forVendors($vendor_ids);
        foreach ($data as $vendor) $vendor->latest_evaluation_date = $latestEvaluations[$vendor->id]->evaluation_date ?? null;
        $vendor_ids = implode(',', $vendor_ids);
        $sa = DB::table('supplierapprovers')->pluck('email')->toArray();
        $hse = DB::table('hses')->get();
        $d = "Procurement";
        $procrole = DB::table('users')->where('deptid', $d)->get();
        $dep = DB::table('users')->where('deptid', '=', $d)->pluck('email');
        $mr = DB::table('representatives')->pluck('email');
        $md = DB::table('managements')->pluck('email');
        $hseeval = DB::table('vendorevaluation')->pluck('hse_name', 'id');
        $users = DB::table('users')->whereNull('deleted_at')->orderBy('name')->get(['id', 'name']);

        $addition_array_to_show = [];
        for ($i = 0; $i < count($data); $i++) {
            $basis_addition_array[$i] = explode(',', $data[$i]->Basis_addition);
            for ($j = 0; $j < count($basis_addition_array[$i]); $j++) {
                if (isset($basis_addition_array[$i][$j])) {
                    switch ($basis_addition_array[$i][$j]) {
                        case 'suggested_by_customer':
                            $basis_addition_array[$i][$j] = 'Suggested by customer';
                            break;
                        case 'single_source':
                            $basis_addition_array[$i][$j] = 'Single source';
                            break;
                        case 'economical_cost_effective':
                            $basis_addition_array[$i][$j] = 'Economical/cost effective';
                            break;
                        case 'reputed_company_brand_agency':
                            $basis_addition_array[$i][$j] = 'Reputed company/brand/agency';
                            break;
                        case 'suggested_by_management':
                            $basis_addition_array[$i][$j] = 'Suggested by management';
                            break;
                    }

                }
            }
            $addition_array_to_show[$i] = implode(',', array_filter($basis_addition_array[$i]));
        }

        $approval_array_to_show = [];

        for ($i = 0; $i < count($data); $i++) {
            $basis_approval_array[$i] = explode(',', $data[$i]->basis_approval);
            for ($j = 0; $j < count($basis_approval_array[$i]); $j++) {
                if (isset($basis_approval_array[$i][$j])) {
                    switch ($basis_approval_array[$i][$j]) {
                        case 'based_on_past_experience':
                            $basis_approval_array[$i][$j] = 'Based on past experience';
                            break;
                        case 'trial_order':
                            $basis_approval_array[$i][$j] = 'Trial order';
                            break;
                        case 'suggested_by_customer':
                            $basis_approval_array[$i][$j] = 'Suggested by customer';
                            break;
                        case 'sole_supplier':
                            $basis_approval_array[$i][$j] = 'Sole supplier';
                            break;
                        case 'cost_effective':
                            $basis_approval_array[$i][$j] = 'Cost effective';
                            break;
                        case 'reputed_company':
                            $basis_approval_array[$i][$j] = 'Reputed company';
                            break;
                    }

                }
            }
            $approval_array_to_show[$i] = implode(',', array_filter($basis_approval_array[$i]));
        }

        $last_evaluation_statuses = [];
        $last_evaluation_colors = [];
        $last_evaluation_comments = [];
        for ($i = 0; $i < count($data); $i++) {
            $evaluation = $latestEvaluations[$data[$i]->id] ?? null;
            if ($evaluation) {
                $last_evaluation_statuses[$i] = $evaluation->status;
                $last_evaluation_colors[$i] = null;
                switch ($last_evaluation_statuses[$i]) {
                    case 'poor':
                        $last_evaluation_statuses[$i] = 'Poor';
                        $last_evaluation_colors[$i] = 'badge-poor';
                        break;
                    case 'below_average':
                        $last_evaluation_statuses[$i] = 'Below Average';
                        $last_evaluation_colors[$i] = 'badge-below-average';
                        break;
                    case 'fair':
                        $last_evaluation_statuses[$i] = 'Fair';
                        $last_evaluation_colors[$i] = 'badge-fair';
                        break;
                    case 'good':
                        $last_evaluation_statuses[$i] = 'Good';
                        $last_evaluation_colors[$i] = 'badge-good';
                        break;
                    case 'excellent':
                        $last_evaluation_statuses[$i] = 'Excellent';
                        $last_evaluation_colors[$i] = 'badge-excellent';
                        break;
                }
                $last_evaluation_comments[$i] = ($resultComments[mb_strtolower((string) $last_evaluation_statuses[$i])] ?? null);
                $data[$i]->last_evaluation_status = $last_evaluation_statuses[$i];
                $data[$i]->last_evaluation_comment = $last_evaluation_comments[$i];
                $data[$i]->last_evaluation_color = $last_evaluation_colors[$i];
            } else {
                $data[$i]->last_evaluation_status = '-';
                $data[$i]->last_evaluation_comment = '-';
                $data[$i]->last_evaluation_color = null;
            }
        }

        // $frequency_days = [];
        // for ($i = 0; $i < count($data); $i++) {
        //     switch ($data[$i]->eval) {
        //         case 'quarterly':
        //             $frequency_days[$i] = ' + 91 days';
        //             break;
        //         case 'half_year':
        //             $frequency_days[$i] = ' + 185 days';
        //             break;
        //         case 'one_half_year':
        //             $frequency_days[$i] = ' + 550 days';
        //             break;
        //         case 'one_year':
        //             $frequency_days[$i] = ' + 365 days';
        //             break;
        //         case 'two_year':
        //             $frequency_days[$i] = ' + 730 days';
        //             break;
        //         case 'three_year':
        //             $frequency_days[$i] = ' + 1095 days';
        //             break;
        //         case 'four_year':
        //             $frequency_days[$i] = ' + 1460 days';
        //             break;
        //         case 'five_year':
        //             $frequency_days[$i] = ' + 1825 days';
        //             break;
        //     }

        // }

        $models = DB::table('modenadisable')->first();

        return view('user.vendor.reg')->with('model', $models)
            ->with('page', $page)->with('filters', $filters)->with('typeCounts', $typeCounts)
            ->with('dueDates', $filters['approval'] === 'approved' ? $register->dueDates($filters) : [])
            ->with('vendorTypes', Vendor::where('is_deleted', false)->whereNotNull('vendor_type')->distinct()->orderBy('vendor_type')->pluck('vendor_type'))
            ->with('data', $data)
            ->with('approvalCoverage', app(\App\Services\VendorWorkflow::class)->canRequestEvaluation()
                ? app(\App\Services\VendorEvaluationCycles::class)->approvalCoverage() : [])
            ->with('rubricReadiness', app(\App\Services\VendorWorkflow::class)->canRequestEvaluation()
                ? app(\App\Services\VendorEvaluationCycles::class)->rubricReadiness() : [])
            ->with('vendorProgress', $register->progress($data))
            /*->with('frequency_days', $frequency_days)*/->with('vendor_ids', $vendor_ids)
            ->with('hseeval', $hseeval)
            ->with('sa', $sa)
            ->with('hse', $hse)
            ->with('procrole', $procrole)
            ->with('dept', $dep)
            ->with('per1', $per1)
            ->with('per2', $per2)
            ->with('per3', $per3)
            ->with('addition_array_to_show', $addition_array_to_show)
            ->with('approval_array_to_show', $approval_array_to_show)
            ->withMr($mr)
            ->withMd($md)
            ->with('users', $users);
    }
    //edit vendor
    public function editvendor(Request $request)
    {
        $id = $request->validate(['val' => 'required|integer'])['val'];
        $vendor = Vendor::where('is_deleted', false)->with('standards')->findOrFail($id);
        abort_unless(app(VendorWorkflow::class)->allows($vendor, 'edit'), 403);

        return $this->vendorForm($vendor);
    }

    private function vendorForm(Vendor $vendor, bool $approving = false, bool $reviewing = false)
    {
        $standards = $vendor->standards->where('name', '!=', 'Not certified')->pluck('id')->all();
        $approvedDate = $vendor->approved_date ? strtotime($vendor->approved_date) : false;

        return view($approving ? 'user.vendor.approve' : 'user.vendor.editvendor', [
            'reviewing' => $reviewing,
            'showIdentity' => \Illuminate\Support\Facades\Schema::hasColumn('vendor', 'vendor_account_number'),
            'approving' => $approving,
            'editVendor' => $vendor,
            'model' => ModenaDisable::first(),
            'countries' => Country::orderBy('country_name')->get(),
            'certificateStandard' => Standards::where('name', '!=', 'Not certified')->orderBy('name')->get(),
            'canSetIdentity' => auth('admin')->check() && \Illuminate\Support\Facades\Schema::hasColumn('vendor', 'vendor_account_number'),
            'formValues' => [
                'vendorname' => $vendor->vendor_name,
                'vendorgroup' => $vendor->vendor_group,
                'vendorscope' => $vendor->scope,
                'vendoradd' => $vendor->country_id,
                'vendorloc' => $vendor->location,
                'vendoremail' => $vendor->email,
                'contact_name' => $vendor->contact_name,
                'vendorcontact' => $vendor->contact,
                'vendor_yoe' => $vendor->Yoe,
                'vendortype' => $vendor->vendor_type,
                'vendor_eval' => $vendor->eval,
                'has_certificate' => $standards ? 'yes' : 'no',
                'vendor_iso' => $standards,
                'vendorappr' => $approvedDate !== false ? date('Y-m-d', $approvedDate) : null,
                'prior_approval_reference' => $vendor->prior_approval_reference,
                'vendorbasis_appr' => explode(',', (string) $vendor->basis_approval),
                'vendor_trial' => $vendor->trial_order,
                'vendoroutcome' => $vendor->outcome,
                'trial_order_reference' => $vendor->trial_order_reference,
                'vendorbasis_add' => explode(',', (string) $vendor->Basis_addition),
                'vendor_account_number' => $vendor->vendor_account_number,
                'vendor_legal_entity' => $vendor->vendor_legal_entity,
                'vendorcomments' => $approving ? null : $vendor->comments_of_added_person,
            ],
        ]);
    }

    public function updatevendor(EditRequest $req)
    {
        return DB::transaction(function () use ($req) {
            $id = $req->input('vendor_id');
            $vendor = Vendor::where('is_deleted', false)->lockForUpdate()->findOrFail($id);
            abort_unless(app(\App\Services\VendorWorkflow::class)->allows($vendor, 'edit'), 403);
            $vendorname = $req->input('vendorname');
            $vendorgroup = $vendor->vendor_group;
            $scope = $req->input('vendorscope');
            $adress = $req->input('vendoradd');
            $location = $req->input('vendorloc');
            $email = $req->input('vendoremail');
            $contact = $req->input('vendorcontact');
            $iso = $req->input('has_certificate') === 'yes' ? $req->input('vendor_iso', []) : [];
            $yoe = $req->input('vendor_yoe')!='0' ? $req->input('vendor_yoe') : null;
            $type = $req->input('vendortype');
            $chkb = $vendorgroup === 'New' && $req->has('vendorbasis_add')
                ? implode(',', $req->input('vendorbasis_add') ?? []) : $vendor->Basis_addition;
            $trial = $vendorgroup === 'New' ? $req->input('vendor_trial', $vendor->trial_order) : $vendor->trial_order;
            $out = $vendorgroup === 'New'
                ? ($trial === 'yes' ? $req->input('vendoroutcome', $vendor->outcome) : null)
                : $vendor->outcome;
            $chkap = $vendorgroup === 'Existing' && $req->has('vendorbasis_appr')
                ? implode(',', $req->input('vendorbasis_appr') ?? []) : $vendor->basis_approval;
            $apprdate = $vendorgroup === 'Existing'
                ? $req->input('vendorappr', $vendor->approved_date) : $vendor->approved_date;
            $eval = $req->input('vendor_eval');
            $hasApprovedEvaluation = (bool) app(\App\Services\VendorEvaluationSummary::class)->firstApprovalDates([$vendor->id]);
            $dued = $hasApprovedEvaluation ? app(VendorWorkflow::class)->nextEvaluationDate($eval) : null;

            if ((int) $vendor->id === (int) $id) {
                Vendor::where('is_deleted', false)->where('id', $id)->update([
                    'comments_of_added_person' => $req->input('vendorcomments', $vendor->comments_of_added_person),
                    'contact_name' => $req->input('contact_name', $vendor->contact_name),
                    'prior_approval_reference' => $vendorgroup === 'Existing' ? $req->input('prior_approval_reference', $vendor->prior_approval_reference) : $vendor->prior_approval_reference,
                    'trial_order_reference' => $vendorgroup === 'New' && $trial === 'yes' ? $req->input('trial_order_reference', $vendor->trial_order_reference) : $vendor->trial_order_reference,
                    'vendor_name' => $vendorname,
                    'scope' => $scope,
                    'country_id' => $adress,
                    'location' => $location,
                    'email' => $email,
                    'contact' => $contact,
                    'Basis_addition' => $chkb,
                    'Yoe' => $yoe,
                    'trial_order' => $trial,
                    'approved_date' => $apprdate,
                    'basis_approval' => $chkap,
                    'vendor_type' => $type,
                    'outcome' => $out,
                    'eval' => $req->input('vendor_eval'),
                    'due_date' => $req->input('vendor_eval') !== $vendor->eval ? $dued : $vendor->due_date,
                    'status' => $vendor->status === 'changes_requested' ? 'under_review' : $vendor->status,
                ] + \Illuminate\Support\Arr::only($req->validated(), ['vendor_account_number', 'vendor_legal_entity']));
                $data_to_insert_vendor_standards = [];

                if ($iso) {
                    foreach ($iso as $item) {
                        $data_to_insert_vendor_standards[] = $item;
                    }
                }
                $vendor->standards()->sync($data_to_insert_vendor_standards);

                //return redirect('/user/vendormgmt');
            }
            // else {

            //     return redirect('/user/vendormgmt');
            // }
            return redirect()->route('vendor.index')->with('msg', 'Vendor changes saved.');
        });
    }

//for selecting proc by vendor evaluator
    public function procrole(Request $req)
    {
        $id = $req->input('id');
        abort_unless(app(\App\Services\VendorWorkflow::class)->canRequestEvaluation(), 403);
        Vendor::where('is_deleted', false)->findOrFail($id);
        $this->requireLegacyEvaluation((int) $id);
        $proc = $req->validate(['proc' => 'required|email|exists:users,email'])['proc'];
        $vendorid = DB::table('vendorevaluation')->where('vid', $id)->value('vid');
        $due_date = Vendor::where('is_deleted', false)->where('id', $id)->value('due_date');
        if ($vendorid == null) {

            $d = array('vid' => $id, 'proc_name' => $proc);
            DB::table('vendorevaluation')->insert($d);

            $data = array(
                'vid' => $id,
                'duedate' => $due_date,
            );

            \App\Services\ModuleMailer::sendAfterSave($proc, new VendorReview($data), 'vendor');
            return redirect('/user/vendormgmt');
        } else {
            DB::update('update vendorevaluation set proc_name=:p where vid = :id', ['p' => $proc, 'id' => $id]);
            $data = array(
                'vid' => $id,
                'duedate' => $due_date,
            );

            \App\Services\ModuleMailer::sendAfterSave($proc, new VendorReview($data), 'vendor');
            return redirect('/user/vendormgmt');
        }

    }

    //for product reevaluation
    public function peval(?int $history_id = null, ?string $reviewed = null)
    {
        if (isset($_GET['val'])) {
            $vid = $_GET['val'];
            $data = Vendor::where('is_deleted', false)->where('id', $vid)->with('histories')->get();
            $mn = DB::table('departments')->get();
            $t = "Product";
            $d = "Procurement";
            $eval_proc = DB::table('vendordetails')->where('filled_by', $d)->get();
            $h = "HSE";
            $eval_hse = DB::table('vendordetails')->where('filled_by', $h)->get();
            $u = "End User";
            $eval_end = DB::table('vendordetails')->where('filled_by', $u)->get();

            $hse = DB::table('hses')->get();
            //checking if user is mr
            $mr = DB::table('representatives')->pluck('email');
            $count = 0;
            foreach ($mr as $mrs) {
                if (Auth::user()->email == $mrs) {
                    $count = 1;
                }
            }

            $max_evaluation_date = null;
            for ($i = 0; $i < count($data); $i++) {
                if (count($data[$i]->histories) > 0) {
                    $max_evaluation_date = max($data[$i]->histories->pluck('evaluation_date')->toArray());
                } else {
                    $max_evaluation_date = null;
                }
            }

            $dep = DB::table('users')->where('deptid', '=', $d)->pluck('email');
            $hseeval = DB::table('vendorevaluation')->pluck('hse_name', 'id');
            //$user_hse=DB::table('users')->where('deptid',$h)->get();
            $user_hse = User::all();
            $enduser = DB::table('users')->get();

            $hsename = DB::table('vendorevaluation')->where('vid', $vid)->value('hse_name');
            $endusername = DB::table('vendorevaluation')->where('vid', $vid)->value('enduser_name');
            $models = DB::table('modenadisable')->First();
            $procname = DB::table('vendorevaluation')->where('vid', $vid)->value('proc_name');
            $vendor_supplier_approver = Supplierapprovers::where('email', Auth::user()->email)->first();
            //if (strcmp(Auth::user()->email, $procname) == 0 or $count == 1) {
            if($vendor_supplier_approver){
                $vendor_history = VendorHistory::where('id', $history_id)->first();
                $answers = $vendor_history ? $vendor_history->answers : [];
                $score = $vendor_history ? $vendor_history->overall_score : 0;
                return view('user/vendor/proc_reeval')->withData($data)->with('enduser', $enduser)->with('reviewed', $reviewed)->with('vendor_history', $vendor_history)->with('score', $score)->with('answers', $answers)->with('history_id', $history_id)->with('max_evaluation_date', $max_evaluation_date)->with('uh', $user_hse)->with('mn', $mn)->with('id', $vid)->with('model', $models)->with('eval_proc', $eval_proc)->with('eval_hse', $eval_hse)->with('eval_end', $eval_end)->with('t', $t);
            } elseif (strcmp(Auth::user()->email, $hsename) == 0) {
                return view('user/vendor/hse_reeval')->withData($data)->with('mn', $mn)->with('id', $vid)->with('model', $models)->with('eval', $eval_hse)->with('t', $t);
            } elseif (strcmp(Auth::user()->email, $endusername) == 0) {
                return view('user/vendor/enduser_reeval')->withData($data)->with('mn', $mn)->with('id', $vid)->with('model', $models)->with('eval', $eval_end)->with('t', $t);
            }

            return redirect()->back()->with('alert', 'Access Denied!');
        }
        //return redirect()->back();

    }

//for service provider reevaluation
    public function seval()
    {
        if (isset($_GET['val'])) {
            $vid = $_GET['val'];
            $data = Vendor::where('is_deleted', false)->where('id', $vid)->get();
            $mn = DB::table('departments')->get();
            $t = "Service Provider";
            $d = "Procurement";
            $eval_proc = DB::table('vendordetails')->where('type', $t)->where('filled_by', $d)->get();
            $h = "HSE";
            $eval_hse = DB::table('vendordetails')->where('type', $t)->where('filled_by', $h)->get();
            $u = "End User";
            $eval_end = DB::table('vendordetails')->where('type', $t)->where('filled_by', $u)->get();
            $hse = DB::table('hses')->get();
            // $dep = User::all()->where('id','=',$id);
            $dep = DB::table('users')->where('deptid', '=', $d)->pluck('email');
            $hseeval = DB::table('vendorevaluation')->pluck('hse_name', 'id');
            $user_hse = DB::table('users')->where('deptid', $h)->get();
            $enduser = DB::table('users')->get();
            $count = 0;
            $mr = DB::table('representatives')->pluck('email');
            foreach ($mr as $mrs) {
                if (Auth::user()->email == $mrs) {
                    $count = 1;
                }
            }
            $hsename = DB::table('vendorevaluation')->where('vid', $vid)->value('hse_name');
            $endusername = DB::table('vendorevaluation')->where('vid', $vid)->value('enduser_name');
            $models = DB::table('modenadisable')->First();
            $procname = DB::table('vendorevaluation')->where('vid', $vid)->value('proc_name');
            if (Auth::user()->email == $procname or $count == 1) {
                return view('user/vendor/proc_reeval')->withData($data)->with('uh', $user_hse)->with('mn', $mn)->with('id', $vid)->with('model', $models)->with('eval', $eval_proc)->with('t', $t)->with('enduser', $enduser);
            } elseif (strcmp(Auth::user()->email, $hsename) == 0) {
                return view('user/vendor/hse_reeval')->withData($data)->with('mn', $mn)->with('id', $vid)->with('model', $models)->with('eval', $eval_hse)->with('t', $t);
            } elseif (strcmp(Auth::user()->email, $endusername) == 0) {
                return view('user/vendor/enduser_reeval')->withData($data)->with('mn', $mn)->with('id', $vid)->with('model', $models)->with('eval', $eval_end)->with('t', $t);
            }
            //else {
            return redirect()->back()->with('alert', 'Access Denied!');

            //}
        }

        return redirect()->back();
    }

    public function getVendorDetailRecords($filled_by, $type = null)
    {

        switch ($type) {
            case 'product':
                $type = 'Product';
                break;
            case 'service_provider':
                $type = 'Service Provider';
                break;
            default:
                $type = 0;
                break;
        }

        $eval = DB::table('vendordetails')->where('filled_by', $filled_by)
            ->where(function ($query) use ($type) {
                if ($type) {
                    return $query->where('type', $type);
                }
            })
            ->get();

        return $eval->map(function ($item) {
            return [
                'id' => $item->id,
                'question' => $item->question,
                'filled_by' => $item->filled_by,
                'type' => $item->type,
                'score' => $item->score ? $item->score : 0,
            ];
        });

    }

    public function ajaxVendor(Request $request)
    {
        $type = $request->input('type');
        $id = $request->input('id');
        $reviewed = $request->input('reviewed');
        $vendor = Vendor::find($id);
        $eval_end = $eval_proc = $eval_hse = [];
        $currentUserId = $this->getCurrentUserId();
        $isSpecificationVendor = false;

        if ($vendor && $reviewed == 'evaluated') {
            if ($vendor->end_user_id == $currentUserId) {
                $eval_end = $this->getVendorDetailRecords('End User', $type);
                $isSpecificationVendor = true;
            }
            if ($vendor->supply_chain_representative_user_id == $currentUserId) {
                $eval_proc = $this->getVendorDetailRecords('Procurement', $type);
                $isSpecificationVendor = true;
            }
            if ($vendor->system_compliance_user_id == $currentUserId) {
                $eval_hse = $this->getVendorDetailRecords('HSE', $type);
                $isSpecificationVendor = true;
            }
        }

        if (!$isSpecificationVendor) {
            $eval_end = $this->getVendorDetailRecords('End User');
            $eval_proc = $this->getVendorDetailRecords('Procurement', $type);
            $eval_hse = $this->getVendorDetailRecords('HSE', $type);
        }

        $data['eval_end'] = $eval_end;
        $data['eval_proc'] = $eval_proc;
        $data['eval_hse'] = $eval_hse;

        return [
            "data" => $data,
            "error" => null,
        ];
    }

    public function ajaxChangeType(Request $request)
    {
        $eval_proc = DB::table('vendordetails')->where('type', $request->input('type'))->where('filled_by', 'Procurement')->get();
        $eval_hse = DB::table('vendordetails')->where('type', $request->input('type'))->where('filled_by', 'HSE')->get();
        $eval_end = DB::table('vendordetails')->where('type', $request->input('type'))->where('filled_by', 'End User')->get();

        $data['eval_proc'] = $eval_proc;
        $data['eval_hse'] = $eval_hse;
        $data['eval_end'] = $eval_end;

        return [
            "data" => $data,
            "error" => null,
        ];

    }

    //reevaluation on clicking submit button in proc_reeval page
    public function ajaxEvalProc(AjaxEvalProcRequest $request)
    {
        $data = [];
        $qstn = $request->input('qstn');
        $score = $request->input('score');
        $switch = $request->input('switch');
        $from_date_to = $request->input("from_date_to");
        $history_id = $request->input("history_id");
        $reviewed = $request->input("reviewed");

        [$score_of_all, $whole_score] = BaseController::calculateWholeScore($score, $qstn);

        $score_of_all = $whole_score ? $score_of_all / (0.4 * $whole_score) * 100 : 0;

        $score_of_all = round($score_of_all, 2);

        $data['score'] = $score_of_all;

        $id = $request->input('id');
        if (in_array($reviewed, ['under_review', 'reviewed'], true)) {
            $this->requireLegacyEvaluation((int) $id);
            $permission = $reviewed === 'reviewed' ? 'approve-vendor' : 'review-vendor';
            abort_unless($history_id && (auth('admin')->check() || \Illuminate\Support\Facades\Gate::allows($permission)), 403);
        } else {
            $this->authorizeLegacyEvaluation((int) $id, 'proc_name');
        }
        Vendor::where('is_deleted', false)->findOrFail($id);
        if ($history_id !== null && $history_id !== '') {
            VendorHistory::where('vendor_id', $id)->where('is_deleted', false)->findOrFail($history_id);
        }
        $type = $request->input('type');

        $vendor_details_count = DB::table('vendordetails')->count();
        $vid = DB::select('select * from vendorevaluation where vid = :id', ['id' => $id]);
        $eval_date = date('Y-m-d H:i:s', time()); //evaluation date
        $eval_id = Auth::user()->employeeid; //evaluated persons id
        $due_date = Vendor::where('is_deleted', false)->where('id', $id)->value('due_date');

        $sccc = $_POST['score']; //getting  each qstns total score
        $chk = 0;
        $chk2 = 0;
        $checkbox1 = 0;
        $sc = "";
        $s2 = 0;
        $to1 = 0;
        $q1 = 0;

        $to2 = 0;
        $q2 = 0;

        $to3 = 0;
        $q3 = 0;

        $res = 0;
        //adding user given checked score
        for ($i = 0; $i < $vendor_details_count; $i++) {

            if (isset($_POST['qstn' . $i])) {
                switch ($_POST['qstn' . $i]) {
                    case 10:
                        $to1 = $_POST['qstn' . $i];
                        $q1 = 0;
                        foreach ($to1 as $t1) {
                            $q1 = $q1 + $t1;
                        }
                        break;
                    case 5:
                        $to2 = $_POST['qstn' . $i];
                        foreach ($to2 as $t2) {
                            $q2 = $q2 + $t2;
                        }
                        break;
                    case 15:
                        $to3 = $_POST['qstn' . $i];
                        foreach ($to3 as $t3) {
                            $q3 = $q3 + $t3;
                        }
                        break;
                    case 0.4:
                    case 0.3:
                    case 0.2:
                    case 0.1:
                        $checkbox1 = $_POST['qstn' . $i];
                        foreach ($checkbox1 as $chk1) {
                            $chk .= $chk1 . "  ";
                            $chk2 = $chk2 + $chk1;

                        }
                        break;
                }

            }

        }

        //adding total maximum score
        foreach ($sccc as $s1) {

            $s2 = (int) $s2 + (int) $s1;
        }
        //substracting each  N/A frpm the total max  score
        $res = $s2 - $q1 - $q2 - $q3;

        $status = BaseController::calculateStatus($score_of_all);

        if ($switch) {
            $this->requireLegacyEvaluation((int) $id);

            $vendor = Vendor::where('is_deleted', false)->where('id', $id)->firstOrFail();
            $frequency_days = null;

            switch ($vendor->eval) {
                case 'quarterly':
                    $frequency_days = ' + 91 days';
                    break;
                case 'half_year':
                    $frequency_days = ' + 185 days';
                    break;
                case 'one_half_year':
                    $frequency_days = ' + 550 days';
                    break;
                case 'one_year':
                    $frequency_days = ' + 365 days';
                    break;
                case 'two_year':
                    $frequency_days = ' + 730 days';
                    break;
                case 'three_year':
                    $frequency_days = ' + 1095 days';
                    break;
                case 'four_year':
                    $frequency_days = ' + 1460 days';
                    break;
                case 'five_year':
                    $frequency_days = ' + 1825 days';
                    break;
            }

            $reviewed_by_id = null;
            $approved_by_id = null;
            $action_status = 'awaiting_review';
            $reviewed_at = null;
            $approved_at = null;
            $evaluation_date = null;

            $admin = Admin::where('email', Auth::user()->email)->first();
            $evaluated_by_id = $admin ? User::where('email', Auth::user()->email)->value('id') : Auth::user()->id;

            switch ($reviewed) {
                case 'under_review':
                    $reviewed_at = now();
                    $approved_at = null;
                    $reviewed_by_id = $admin ? User::where('email', Auth::user()->email)->value('id') : Auth::user()->id;
                    $approved_by_id = null;
                    $action_status = 'reviewed';
                    $evaluation_date = now();
                    break;
                case 'reviewed':
                    $reviewed_at = VendorHistory::where('is_deleted', false)->where('id', $history_id)->value('reviewed_at');
                    $reviewed_by_id = $admin ? VendorHistory::where('is_deleted', false)->where('id', $history_id)->value('evaluated_by') : VendorHistory::where('is_deleted', false)->where('id', $history_id)->value('evaluated_by');
                    $approved_by_id = $admin ? User::where('email', Auth::user()->email)->value('id') : Auth::user()->id;
                    $action_status = 'approved';
                    $evaluation_date = VendorHistory::where('is_deleted', false)->where('id', $history_id)->value('evaluation_date');
                    $approved_at = now();
                    break;
                case null:
                    $reviewed_at = null;
                    $reviewed_by_id = null;
                    $approved_by_id = null;
                    $approved_at = null;
                    $evaluation_date = now();
                    break;

            }

            $arrayToInsertOrUpdateVendorHistory = [
                'vendor_id' => $id,
                'evaluated_by' => $reviewed_by_id,
                'approved_by' => $approved_by_id,
                'reviewed_at' => $reviewed_at,
                'approved_at' => $approved_at,
                'evaluation_date' => $evaluation_date,
                'evaluation_period' => $from_date_to,
                'overall_score' => $score_of_all,
                'status' => $status,
                'action_status' => $action_status,
                'type' => $request->input('theType'),
                'answers' => $qstn,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if ($history_id != null) {
                Vendor::where('id', $id)->update([
                    'due_date' => date('Y-m-d', strtotime(now() . $frequency_days)),
                ]);
                VendorHistory::where('id', $history_id)->update($arrayToInsertOrUpdateVendorHistory);
            } else {
                Vendor::where('id', $id)->update([
                    'due_date' => date('Y-m-d', strtotime(now() . $frequency_days)),
                ]);
                $cycleId = app(\App\Services\VendorEvaluationCycles::class)->activeId((int) $id);
                if ($cycleId !== null) {
                    $arrayToInsertOrUpdateVendorHistory['evaluation_cycle_id'] = $cycleId;
                }
                VendorHistory::create($arrayToInsertOrUpdateVendorHistory);
            }

        }

        foreach ($vid as $row) {
            $v1id = (string) $row->vid;
            if ($v1id == $id or $vid == null) {
                DB::update('update vendorevaluation set type=:vtype,proc_score=:ps,proc_total =:pt,proc_evaluated_by=:pevalby,proc_evaluated_at=:pevalat where vid =:vd', ['vtype' => $type, 'ps' => $chk2, 'pt' => $res, 'pevalby' => $eval_id, 'pevalat' => $eval_date, 'vd' => $id]);

                return [
                    "data" => $data,
                    "error" => null,
                ];

            } else {
                return [
                    "data" => $data,
                    "error" => null,
                ];

            }

        }
        return [
            "data" => $data,
            "error" => null,
        ];

    }

    //reevaluation on clicking submit button in hse_reeval page
    public function evalhse(Request $request)
    {
        $id = $request->input('id');
        $this->authorizeLegacyEvaluation((int) $id, 'hse_name');
        $this->requireLegacyEvaluation((int) $id);
        $type = $request->input('type');
        $vid = DB::select('select * from vendorevaluation where vid = :id', ['id' => $id]);
        $due_date = Vendor::where('is_deleted', false)->where('id', $id)->value('due_date');
        $endusername = DB::table('vendorevaluation')->where('vid', $id)->value('enduser_name');
        date_default_timezone_set('Asia/Kuwait');
        $eval_date = date('d-m-Y h:i:s A', time()); //evaluation date
        $eval_id = Auth::user()->employeeid; //evaluated persons id
        $sccc = $_POST['score']; //getting  each qstns total score
        $chk = "";
        $chk2 = 0;
        $sc = "";
        $s2 = 0;
        //for every N/A checkbox
        if (isset($_POST['qstn1'])) {
            $to1 = $_POST['qstn1'];
            $q1 = 0;
            foreach ($to1 as $t1) {
                $q1 = $q1 + $t1;

            }
        } else {
            $to1 = 0;
            $q1 = 0;
        }
//for every N/A checkbox
        $q2 = 0;
        if (isset($_POST['qstn2'])) {
            $to2 = $_POST['qstn2'];
            foreach ($to2 as $t2) {
                $q2 = $q2 + $t2;

            }
        } else {
            $to2 = 0;
            $q2 = 0;
        }
        //for every N/A checkbox
        $q3 = 0;

        if (isset($_POST['qstn3'])) {
            $to3 = $_POST['qstn3'];
            foreach ($to3 as $t3) {
                $q3 = $q3 + $t3;

            }
        } else {
            $to3 = 0;
            $q3 = 0;
        }
        $res = 0;
//adding user given checked score
        if (isset($_POST['qstn'])) {
            $checkbox1 = $_POST['qstn'];
            foreach ($checkbox1 as $chk1) {
                $chk .= $chk1 . "  ";
                $chk2 = $chk2 + $chk1;

            }
        } else {
            $checkbox1 = 0;
            $chk = 0;
            $chk2 = 0;
        }
//adding total maximum score
        foreach ($sccc as $s1) {
// $sc.= $s1." ";
            $s2 = (int) $s2 + (int) $s1;
        }
//substracting each  N/A frpm the total max  score
        $res = $s2 - $q1 - $q2 - $q3;

// $dh  = array('vid' => $id,'score'=>$per,'evaluation_date'=>$eval_date,'evaluated_by'=>$eval_id);
        foreach ($vid as $row) {
            $v1id = (string) $row->vid;
            if ($v1id == $id or $vid == null) {
                DB::update('update vendorevaluation set hse_score=:vscore,hse_total=:vht,hse_evaluated_by=:veb,hse_evaluated_at =:vet where vid =:vd', ['vscore' => $chk2, 'vht' => $res, 'veb' => $eval_id, 'vet' => $eval_date, 'vd' => $id]);
                $data = array(
                    'vid' => $id,
                    'duedate' => $due_date,
                );

                \App\Services\ModuleMailer::sendAfterSave($endusername, new VendorReview($data), 'vendor');
                return redirect('/user/vendormgmt');

            } else {
                return redirect('/user/vendormgmt');

            }

        }

    }

//reevaluation on clicking submit button
    public function evalenduser(Request $request)
    {
        $id = $request->input('id');
        $this->authorizeLegacyEvaluation((int) $id, 'enduser_name');
        $this->requireLegacyEvaluation((int) $id);
        $vid = DB::select('select * from vendorevaluation where vid = :id', ['id' => $id]);
        $eval_date = date('Y-m-d H:i:s', time());
        $fdate = date("F Y", strtotime($eval_date));
        $eval_id = Auth::user()->employeeid; //evaluated persons id
        $proc_score = DB::table('vendorevaluation')->where('vid', $id)->value('proc_score');
        $hse_score = DB::table('vendorevaluation')->where('vid', $id)->value('hse_score');
        $proc_tot = DB::table('vendorevaluation')->where('vid', $id)->value('proc_total');
        $hse_tot = DB::table('vendorevaluation')->where('vid', $id)->value('hse_total');
        $proc_id = DB::table('vendorevaluation')->where('vid', $id)->value('proc_evaluated_by');
        $proc_date = DB::table('vendorevaluation')->where('vid', $id)->value('proc_evaluated_at');
        $hse_id = DB::table('vendorevaluation')->where('vid', $id)->value('hse_evaluated_by');
        $hse_date = DB::table('vendorevaluation')->where('vid', $id)->value('hse_evaluated_at');
        $type = DB::table('vendorevaluation')->where('vid', $id)->value('type');

        $sccc = $_POST['score']; //getting  each qstns total score
        $chk = "";
        $chk2 = 0;
        $sc = "";
        $s2 = 0;
        // $t=$request->input('tot');
        //for every N/A checkbox
        if (isset($_POST['qstn1'])) {
            $to1 = $_POST['qstn1'];
            $q1 = 0;
            foreach ($to1 as $t1) {
                $q1 = $q1 + $t1;

            }
        } else {
            $to1 = 0;
            $q1 = 0;
        }
        //for every N/A checkbox
        $q2 = 0;
        if (isset($_POST['qstn2'])) {
            $to2 = $_POST['qstn2'];
            foreach ($to2 as $t2) {
                $q2 = $q2 + $t2;

            }
        } else {
            $to2 = 0;
            $q2 = 0;
        }
        //for every N/A checkbox
        $q3 = 0;

        if (isset($_POST['qstn3'])) {
            $to3 = $_POST['qstn3'];
            foreach ($to3 as $t3) {
                $q3 = $q3 + $t3;

            }
        } else {
            $to3 = 0;
            $q3 = 0;
        }
        $res = 0;
        //adding user given checked score
        if (isset($_POST['qstn'])) {
            $checkbox1 = $_POST['qstn'];
            foreach ($checkbox1 as $chk1) {
                $chk .= $chk1 . "  ";
                $chk2 = $chk2 + $chk1; //end user score

            }
        } else {
            $checkbox1 = 0;
            $chk = 0;
            $chk2 = 0;
        }
        //adding proc,hse,enduser score
        $overall_score = $proc_score + $hse_score + $chk2;
//adding total maximum score
        foreach ($sccc as $s1) {
            // $sc.= $s1." ";
            $s2 = (int) $s2 + (int) $s1;
        }
//substracting each  N/A frpm the total max  score
        $res = $s2 - $q1 - $q2 - $q3;
        $result = $res + $proc_tot + $hse_tot;
//calculating percentage by dividing total max score with total given checked score.
        if ($overall_score == 0 || $result <= 0) {
            $per = 0;
        } else {
            $per = ($overall_score / $result) * 100;
        }
// $dh  = array('vid' => $id,'percentage'=>$per,'evaluation_date'=>$eval_date,'evaluated_by'=>$eval_id);
        $status = "Evaluated";
        $recommend = $request->input('recommend');

        foreach ($vid as $row) {
            $v1id = (string) $row->vid;
            if ($v1id == $id or $vid == null) {
                $vendorname = Vendor::where('is_deleted', false)->where('id', $id)->pluck('vendor_name');
                $activity = "Vendor " . $vendorname . " updated with status as " . $status;
                $date = Carbon::now()->toDateTimeString();
                $date = Carbon::parse($date);
                $datas = array('name' => Auth::user()->name, 'email' => Auth::user()->email, 'date' => $date->format('Y-m-d'), 'time' => $date->format('H:i:s'), 'activity' => $activity, 'type' => 'user');
                DB::table('viewactivity')->insert($datas);

                DB::update('update vendorevaluation set final_score=:fs,recommend=:vr,end_score=:vendscore,end_total=:vendtot,end_evaluated_by = :vevalby,end_evaluated_at=:vevalat,percentage=:vp,total_score=:vtotal where vid = :vid', ['fs' => $result, 'vr' => $recommend, 'vendscore' => $chk2, 'vendtot' => $res, 'vevalby' => $eval_id, 'vevalat' => $eval_date, 'vp' => $per, 'vtotal' => $overall_score, 'vid' => $id]);
                DB::update('update vendor set status=:vst,per=:vper,evaluated_at=:vevalat  where id = :vid', ['vst' => $status, 'vper' => $per, 'vevalat' => $eval_date, 'vid' => $id]);

                return redirect('/user/vendormgmt');

            } else {
                return redirect('/user/vendormgmt');
            }
        }
    }

    //vendor history
    public function history(Request $request)
    {
        $vendor = Vendor::where('is_deleted', false)->findOrFail((int) $request->query('val'));

        if (!$request->boolean('legacy')) {
            return view('user.vendor.completed-history', [
                'model' => ModenaDisable::first(),
                'vendor' => $vendor,
                'evaluations' => $this->completedEvaluations($vendor),
            ]);
        }

        return view('user.vendor.history', array_merge($this->evaluationRequestHistory($vendor->id), [
            'model' => ModenaDisable::first(),
            'data' => $vendor->histories()->where('is_deleted', false)
                ->when($request->filled('evaluation'), fn ($query) => $query->whereKey((int) $request->query('evaluation')))
                ->with(['evaluatedByUser', 'approvedByUser'])->orderByDesc('evaluation_date')->orderByDesc('id')->paginate(10),
            'vendor' => $vendor,
            'eval_end' => $this->getVendorDetailRecords('End User'),
            'eval_proc' => $this->getVendorDetailRecords('Procurement'),
            'eval_hse' => $this->getVendorDetailRecords('HSE'),
        ]));
    }

    private function evaluationRequestHistory(int $id, ?array $cycleNumbers = null): array
    {
        $cycles = \Illuminate\Support\Facades\Schema::hasTable('vendor_evaluation_cycles')
            ? DB::table('vendor_evaluation_cycles')->where('vendor_id', $id)->orderByDesc('id')->limit(20)->get()
            : collect();
        $cycleDecisionsReady = \Illuminate\Support\Facades\Schema::hasTable('vendor_cycle_decisions');
        $cycleDecisions = $cycleDecisionsReady ? DB::table('vendor_cycle_decisions')
            ->whereIn('cycle_id', $cycles->pluck('id'))->get()->keyBy('cycle_id') : collect();

        $cycleSubmissionCounts = $cycles->isNotEmpty() && \Illuminate\Support\Facades\Schema::hasTable('vendor_cycle_submissions')
            ? DB::table('vendor_cycle_submissions')->whereIn('cycle_id', $cycles->pluck('id'))
                ->groupBy('cycle_id')->select('cycle_id')->selectRaw('COUNT(DISTINCT role) AS total')
                ->pluck('total', 'cycle_id')
            : collect();

        $cycleNumbers = $cycleNumbers ?? ($cycles->isEmpty() ? [] : app(\App\Services\VendorEvaluationSummary::class)
            ->history(Vendor::findOrFail($id))['cycleNumbers']);

        return compact('cycles', 'cycleDecisionsReady', 'cycleDecisions', 'cycleSubmissionCounts', 'cycleNumbers');
    }

    private function completedEvaluations(Vendor $vendor, $history = null)
    {
        $history = $history ?? app(\App\Services\VendorEvaluationSummary::class)->history($vendor)['history'];
        $page = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage('evaluations_page');

        return new \Illuminate\Pagination\LengthAwarePaginator(
            $history->forPage($page, 10)->values(), $history->count(), 10, $page,
            ['path' => request()->url(), 'pageName' => 'evaluations_page', 'query' => request()->except('evaluations_page'), 'fragment' => 'evaluation-history']
        );
    }

    public function search(Request $request)
    {
        return redirect()->route('vendor.index', ['q' => $request->input('keyword')]);
    }

    public function filtr(Request $request)
    {
        return redirect()->route('vendor.index', ['group' => $request->input('purpose'), 'type' => $request->input('type')]);
    }

    public function exportRegister(Request $request)
    {
        $filters = $this->registerFilters($request);
        $register = app(\App\Services\VendorRegister::class);
        $query = $register->query($filters);

        $pendingList = $filters['approval'] !== 'approved';

        return response()->streamDownload(function () use ($query, $register, $pendingList) {
            $out = fopen('php://output', 'w');
            $headers = ['Vendor ID', 'Vendor name', 'Vendor type'];
            $headers = array_merge($headers, $pendingList ? ['Vendor group', 'Scope', 'Date added', 'Status'] :
                ['Scope', 'Evaluation frequency', 'Status', 'Evaluation type', 'Roles submitted', 'Cycle due date', 'Next re-evaluation due', 'Last evaluation date']);
            fputcsv($out, $headers);
            $query->chunkById(250, function ($vendors) use ($out, $register, $pendingList) {
                $latest = $pendingList ? [] : app(\App\Services\VendorEvaluationSummary::class)->forVendors($vendors->modelKeys());
                $progress = $register->progress($vendors);
                foreach ($vendors as $vendor) {
                    $vendor->latest_evaluation_date = $latest[$vendor->id]->evaluation_date ?? null;
                    $state = $progress[$vendor->id];
                    $summary = $state['request'];
                    $row = ['VEN'.$vendor->id, $vendor->vendor_name, $vendor->vendor_type];
                    $row = array_merge($row, $pendingList ? [
                        $vendor->vendor_group, $vendor->scope, \App\Helpers\SafetyDisplay::date($vendor->created_at), $state['status'],
                    ] : [
                        $vendor->scope, \App\Services\VendorWorkflow::evaluationFrequencyLabel($vendor->eval),
                        $state['status'], $state['evaluation_type'], $summary ? $summary['submitted'].'/'.$summary['required'] : '',
                        $summary['due'] ?? '', $state['next_due'], $vendor->latest_evaluation_date,
                    ]);
                    fputcsv($out, array_map(function ($value) {
                        $text = (string) $value;
                        return preg_match('/^[\s]*[=+@-]/', $text) ? "'".$text : $text;
                    }, $row));
                }
            });
            fclose($out);
        }, 'vendor-register.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    //delete request by mr
    public function saveExternalIdentity(Request $request, int $id)
    {
        abort_unless(Auth::guard('admin')->check(), 403);
        abort_unless(\Illuminate\Support\Facades\Schema::hasColumn('vendor', 'vendor_account_number'), 404);
        $input = $request->validate(['vendor_account_number' => 'required|string|max:80', 'vendor_legal_entity' => 'required|string|max:80']);
        $input = array_map(function ($value) { return strtoupper(trim($value)); }, $input);
        $vendor = Vendor::where('is_deleted', false)->findOrFail($id);
        abort_if(Vendor::where('id', '!=', $id)->where($input)->exists(), 409, 'Another vendor already uses that identity.');
        $vendor->update($input);
        return redirect()->route('vendor.detail', $id)->with('msg', 'Vendor identity saved.');
    }

    public function quickView(int $id)
    {
        $vendor = Vendor::where('is_deleted', false)->with(['endUser', 'systemAndCompliance', 'supplyChainRepresentative'])->findOrFail($id);
        $progress = app(\App\Services\VendorRegister::class)->progress($vendor->newCollection([$vendor]));

        return view('user.vendor.quick-view', [
            'vendor' => $vendor, 'workflow' => app(\App\Services\VendorWorkflow::class),
            'state' => $progress[$id],
        ]);
    }

    public function detail(int $id)
    {
        $workflow = app(\App\Services\VendorWorkflow::class);
        $vendor = Vendor::with([
            'country', 'standards', 'reviewedByUser', 'approvedByUser',
            'endUser', 'systemAndCompliance', 'supplyChainRepresentative',
        ])->findOrFail($id);
        abort_if($vendor->is_deleted && !$workflow->canArchive(), 404);

        $latest = app(\App\Services\VendorEvaluationSummary::class)->forVendors([$id]);
        $vendor->latest_evaluation_date = $latest[$id]->evaluation_date ?? null;
        $evaluationHistory = app(\App\Services\VendorEvaluationSummary::class)->history($vendor);
        $evaluations = $this->completedEvaluations($vendor, $evaluationHistory['history']);

        $activity = DB::table('viewactivity')
            ->where(function ($query) use ($id) {
                $query->where('activity', 'like', 'Archived vendor VEN'.$id.' · %')
                    ->orWhere('activity', 'like', 'Restored vendor VEN'.$id.' · %')
                    ->orWhere('activity', 'like', 'Returned vendor VEN'.$id.' for changes · %')
                    ->orWhere('activity', 'like', 'Reassigned evaluation for VEN'.$id.' · %')
                    ->orWhere('activity', 'like', 'Restarted evaluation for VEN'.$id.' · %');
            })
            ->orderByDesc('date')->orderByDesc('time')->limit(20)->get();

        return view('user.vendor.detail', array_merge($this->evaluationRequestHistory($id, $evaluationHistory['cycleNumbers']), [
            'model' => ModenaDisable::first(),
            'vendor' => $vendor,
            'workflow' => $workflow,
            'evaluationActions' => $vendor->is_deleted ? [] : app(\App\Services\VendorEvaluationCycles::class)->assignedActions([$id], $this->getCurrentUserId()),
            'evaluations' => $evaluations,
            'activity' => $activity,
            'state' => app(VendorRegister::class)->progress($vendor->newCollection([$vendor]))[$id],
            'vendorCorrectives' => app(\App\Services\VendorEvaluationCycles::class)->openCorrectives($vendor->id),
        ]));
    }

    public function archived()
    {
        abort_unless(app(\App\Services\VendorWorkflow::class)->canArchive(), 403);

        return view('user.vendor.archived', [
            'model' => ModenaDisable::first(),
            'vendors' => Vendor::where('is_deleted', true)->orderBy('vendor_name')->orderBy('id')->paginate(25),
        ]);
    }

    public function manageArchive(Request $request, int $id)
    {
        abort_unless(app(\App\Services\VendorWorkflow::class)->canArchive(), 403);
        $input = $request->validate([
            'operation' => 'required|in:archive,restore',
            'reason' => 'required|string|max:180',
        ]);
        $archive = $input['operation'] === 'archive';

        DB::transaction(function () use ($id, $archive, $input) {
            $vendor = Vendor::query()->lockForUpdate()->findOrFail($id);
            abort_if((bool) $vendor->is_deleted === $archive, 409, 'This vendor status has already changed.');
            $vendor->is_deleted = $archive;
            $vendor->save();

            $actor = Auth::user();
            $now = now();
            DB::table('viewactivity')->insert([
                'name' => $actor->name,
                'email' => $actor->email,
                'date' => $now->toDateString(),
                'time' => $now->format('H:i:s'),
                'activity' => ($archive ? 'Archived' : 'Restored').' vendor VEN'.$vendor->id.' · '.$input['reason'],
                'type' => Auth::guard('admin')->check() ? 'admin' : 'user',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        return redirect()->route($archive ? 'vendor.index' : 'vendor.archived')
            ->with('msg', $archive ? 'Vendor archived.' : 'Vendor restored.');
    }

    //edit vendor by mr
    public function editv(Request $request)
    {
        abort_unless(auth('admin')->check() || \Illuminate\Support\Facades\Gate::any(['edit-vendor', 'edit-all']), 403);
        $ids = explode(',', (string) $request->query('val'));
        abort_unless(count($ids) <= 100 && count($ids) === count(array_filter($ids, function ($id) {
            return ctype_digit($id) && (int) $id > 0;
        })), 422, 'Select up to 100 valid vendors.');
        $ids = array_unique(array_map('intval', $ids));
        $data = Vendor::where('is_deleted', false)->whereIn('id', $ids)->with('standards')->orderBy('id')->get();
        abort_unless($data->count() === count($ids), 404);

        return view('user.vendor.editven', [
            'data' => $data, 'standards' => app(\App\Services\StandardsRegister::class)->all(),
            'countries' => Country::all(), 'model' => DB::table('modenadisable')->first(),
        ]);
    }

    public function editven(Request $request)
    {
        abort_unless(auth('admin')->check() || \Illuminate\Support\Facades\Gate::any(['edit-vendor', 'edit-all']), 403);
        $input = $request->validate([
            'batch_complete' => 'required|in:1',
            'vendors' => 'required|array|min:1|max:100',
            'vendors.*.id' => 'required|integer|min:1|distinct',
            'vendors.*.name' => 'required|string|max:255',
            'vendors.*.year' => 'nullable|integer|min:0|max:'.now()->year,
            'vendors.*.type' => 'required|in:critical,semi_critical,non_critical',
            'vendors.*.frequency' => 'required|in:'.implode(',', array_keys(\App\Services\VendorWorkflow::EVALUATION_MONTHS)),
            'vendors.*.scope' => 'nullable|string|max:255',
            'vendors.*.country' => 'nullable|integer|exists:countries,id',
            'vendors.*.email' => 'nullable|email|max:320',
            'vendors.*.contact' => 'nullable|string|max:255',
            'vendors.*.standards' => 'nullable|array',
            'vendors.*.standards.*' => 'integer|exists:standards,id',
        ], ['batch_complete.required' => 'The full batch did not arrive. Select fewer vendors and try again.']);
        $rows = collect($input['vendors'])->keyBy('id');
        DB::transaction(function () use ($rows) {
            $vendors = Vendor::where('is_deleted', false)->whereIn('id', $rows->keys())
                ->orderBy('id')->lockForUpdate()->get();
            abort_unless($vendors->count() === $rows->count(), 409, 'A selected vendor is no longer available.');
            $workflow = app(\App\Services\VendorWorkflow::class);
            foreach ($vendors as $vendor) {
                $row = $rows->get($vendor->id);
                $due = $row['frequency'] === $vendor->eval
                    ? $vendor->due_date : $workflow->nextEvaluationDate($row['frequency']);
                $vendor->forceFill([
                    'vendor_name' => $row['name'], 'Yoe' => (int) ($row['year'] ?? 0) ?: null,
                    'vendor_type' => $row['type'], 'email' => $row['email'] ?? null,
                    'eval' => $row['frequency'], 'due_date' => $due, 'scope' => $row['scope'] ?? null,
                    'contact' => $row['contact'] ?? null, 'country_id' => $row['country'] ?? null,
                ])->save();
                $vendor->standards()->sync($row['standards'] ?? []);
                ViewActivity::insert([
                    'name' => Auth::user()->name, 'email' => Auth::user()->email,
                    'date' => now()->toDateString(), 'time' => now()->format('H:i:s'),
                    'activity' => 'Updated vendor VEN'.$vendor->id.' in bulk edit', 'type' => auth('admin')->check() ? 'admin' : 'user',
                ]);
            }
        });

        return redirect()->route('vendor.index')->with('msg', 'Vendor changes saved.');
    }

    //report
    public function report()
    {
        //below is superadmin related code
        app(\App\Services\PageLoadCounter::class)->record('vendormanagement');
        // superadmin code ends

        $departments = DB::table('departments')->get();
        //    $per1=DB::table('vendorresult')->where('id',1)->get();
        //    $per2=DB::table('vendorresult')->where('id',2)->get();
        //    $per3=DB::table('vendorresult')->where('id',3)->get();
        $e = "Evaluated";
        $data = Vendor::where('is_deleted', false)->where('status', $e)->get();
        $sa = DB::table('supplierapprovers')->pluck('email');
        //    $hse=DB::table('hses')->get();
        // $dep = User::all()->where('id','=',$id);
        //    $d="Procurement";
        //    $dep=DB::table('users')->where('deptid','=',$d)->pluck('email');
        //    $mr = DB::table('representatives')->pluck('email');
        //    $md = DB::table('managements')->pluck('email');
        //    $hseeval = DB::table('vendorevaluation')->pluck('hse_name','id');

        $models = DB::table('modenadisable')->First();
        return view('user.vendor.report')->with('model', $models)->with('data', $data)->with('sa', $sa);

    }

    //view report
    public function viewreport()
    {
        //----------------Analysis-------------
        // if (isset($_GET['val'])) {
        //     $id = $_GET['val'];
        //     $chart = new VendorAnalysis;
        //     $chart->title("Performance Of Vendor");
        //     $processes = DB::select("select date from vendorhistory where vid=$id");
        //     $process = [];
        //     foreach ($processes as $key) {array_push($process, $key->date);}
        //     $chart->labels($process);
        //     $phigh = DB::select("select percentage AS number
        //            FROM  vendorhistory where vid=$id");

        //     $highp = [];
        //     foreach ($phigh as $key) {array_push($highp, $key->number);}
        //     $chart->dataset('Percentage', 'bar', $highp)->color('#FFD700')->backgroundcolor('#FFD700');

        //     $models = DB::table('modenadisable')->First();
        //     return view('user.vendor.analysis', compact('chart'))->with('model', $models);
        // }
    }

    // analysis
    public function analysis()
    {
        abort_unless(Auth::guard('admin')->check() || \Illuminate\Support\Facades\Gate::any(['vendor-analysis-page', 'enable-all']), 403);
        $workflow = app(\App\Services\VendorWorkflow::class);
        $approval = [];
        $evaluation = [];
        $types = [];
        Vendor::where('is_deleted', false)->chunkById(250, function ($vendors) use ($workflow, &$approval, &$evaluation, &$types) {
            $latest = app(\App\Services\VendorEvaluationSummary::class)->forVendors($vendors->modelKeys());
            foreach ($vendors as $vendor) {
                $vendor->latest_evaluation_date = $latest[$vendor->id]->evaluation_date ?? null;
                $stage = ucfirst(str_replace('_', ' ', $workflow->approvalStatus($vendor)));
                $status = $workflow->evaluationStatus($vendor);
                $type = $vendor->vendor_type ? ucfirst(str_replace('_', ' ', $vendor->vendor_type)) : 'Unclassified';
                $approval[$stage] = ($approval[$stage] ?? 0) + 1;
                $evaluation[$status] = ($evaluation[$status] ?? 0) + 1;
                $types[$type] = ($types[$type] ?? 0) + 1;
            }
        });

        return view('user.vendor.analysis', [
            'model' => ModenaDisable::first(),
            'approval' => $approval,
            'evaluation' => $evaluation,
            'types' => $types,
        ]);
    }

    private function authorizeLegacyEvaluation(int $vendorId, string $assignment): void
    {
        Vendor::where('is_deleted', false)->findOrFail($vendorId);
        $this->requireLegacyEvaluation($vendorId);
        $email = DB::table('vendorevaluation')->where('vid', $vendorId)->value($assignment);
        abort_unless(auth('admin')->check() || ($email && strcasecmp(trim($email), Auth::user()->email) === 0), 403);
    }

    private function requireLegacyEvaluation(int $vendorId): void
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('vendor_cycle_submissions')) {
            abort_if(app(\App\Services\VendorEvaluationCycles::class)->activeId($vendorId), 409,
                'Use My evaluations to submit for the current request.');
        }
    }

    public function evaluationQueue(Request $request)
    {
        $id = $this->getCurrentUserId();
        $cycleService = app(\App\Services\VendorEvaluationCycles::class);
        $cyclesReady = \Illuminate\Support\Facades\Schema::hasTable('vendor_evaluation_cycles')
            && \Illuminate\Support\Facades\Schema::hasTable('vendor_cycle_submissions');

        $vendors = Vendor::where('is_deleted', false)->where(function ($query) use ($id, $cycleService, $cyclesReady) {
            if (!$id) {
                $query->whereRaw('1 = 0');
                return;
            }
            if ($cyclesReady) {
                $query->whereExists(function ($active) use ($id, $cycleService) {
                    $cycleService->assignedActiveQuery($id, $active)
                        ->selectRaw('1')->whereColumn('active_cycle.vendor_id', 'vendor.id');
                });
            }
            $query->orWhere(function ($legacy) use ($id, $cyclesReady) {
                $legacy->whereNotNull('evaluation_requested_time')->where(function ($assigned) use ($id) {
                    $assigned->where('end_user_id', $id)->orWhere('system_compliance_user_id', $id)
                        ->orWhere('supply_chain_representative_user_id', $id);
                });
                if ($cyclesReady) {
                    $legacy->whereNotExists(function ($active) {
                        $active->selectRaw('1')->from('vendor_evaluation_cycles')
                            ->whereColumn('vendor_id', 'vendor.id')->whereNull('superseded_at');
                    });
                }
            });
        })->orderByDesc('evaluation_requested_time')->orderByDesc('id')->paginate(25)->appends($request->query());

        $cycles = $submissions = $decisions = collect();
        if ($cyclesReady) {
            $cycles = DB::table('vendor_evaluation_cycles')->whereIn('vendor_id', $vendors->getCollection()->modelKeys())
                ->whereNull('superseded_at')->orderBy('id')->get()->keyBy('vendor_id');
            $submissions = DB::table('vendor_cycle_submissions')->whereIn('cycle_id', $cycles->pluck('id'))
                ->get()->groupBy('cycle_id');
            if (\Illuminate\Support\Facades\Schema::hasTable('vendor_cycle_decisions')) {
                $decisions = DB::table('vendor_cycle_decisions')->whereIn('cycle_id', $cycles->pluck('id'))->pluck('decision', 'cycle_id');
            }
        }

        $admin = Auth::guard('admin')->check();
        $canReviewVendors = $admin || Gate::allows('review-vendor');
        $canApprove = $admin || Gate::allows('approve-vendor');
        $workflow = app(VendorWorkflow::class);
        $vendorApprovals = $canReviewVendors || $canApprove
            ? app(VendorRegister::class)->approvalsQuery([], $canReviewVendors, $canApprove, $workflow->actorReference())
                ->paginate(25, ['*'], 'vendor_approval_page')->appends($request->query())
            : null;
        $evaluationApprovals = $canApprove && $cyclesReady && \Illuminate\Support\Facades\Schema::hasTable('vendor_cycle_decisions')
            ? $cycleService->approvalQueueQuery($id)
                ->paginate(25, ['cycle.id', 'cycle.vendor_id', 'cycle.requested_at', 'vendor.vendor_name'], 'evaluation_approval_page')
                ->appends($request->query())
            : null;

        return view('user.vendor.evaluation-queue', [
            'model' => ModenaDisable::first(), 'vendors' => $vendors, 'accountId' => $id,
            'cycles' => $cycles, 'submissions' => $submissions, 'decisions' => $decisions,
            'firstApprovals' => app(\App\Services\VendorEvaluationSummary::class)->firstApprovalDates($vendors->getCollection()->modelKeys()),
            'vendorApprovals' => $vendorApprovals, 'evaluationApprovals' => $evaluationApprovals, 'workflow' => $workflow,
        ]);
    }

    /**
     * Request Evaluation
     *
     * @param RequestEvaluationRequest $request
     *
     * @return array
     */
    public function requestEvaluation(RequestEvaluationRequest $request): array
    {
        abort_unless(\Illuminate\Support\Facades\Schema::hasColumn('vendor_evaluation_cycles', 'rubric_type')
            && \Illuminate\Support\Facades\Schema::hasTable('vendor_cycle_decisions'), 503, 'Evaluation workflow setup is pending.');
        $data = $request->validated();
        $assignments = array_intersect_key($data, array_flip([
            'end_user_id', 'system_compliance_user_id', 'supply_chain_representative_user_id',
        ]));
        $vendors = app(\App\Services\VendorEvaluationCycles::class)
            ->request($data['vendor_ids'], $assignments, $this->getCurrentUserId() ?: null,
                \Illuminate\Support\Arr::only($data, ['mode', 'reason', 'rubric_type', 'due_date']));

        try {
            $appUrl = BaseController::addSlashToEndOfURL();
            $emailData = [];

            $emailNotification = EmailNotification::where('module', 'vendormanagement')
                ->where('item', 'Request evaluation vendor')
                ->where('is_blocked', false)
                ->first();
            if (!$emailNotification) {
                return ['success' => true, 'message' => 'Evaluation requests saved. Email notifications are disabled.'];
            }
            $emailNotificationUsers = EmailNotificationsUserDetails::where('notification_id', $emailNotification->id)->get();
            $recipientIds = [];
            if (count($emailNotificationUsers) > 0) {
                $recipientIds = array_merge($recipientIds, $emailNotificationUsers->pluck('user_id')->toArray());
            }
            $emailData['app_url'] = $appUrl;
            $emailData['email_content'] = htmlspecialchars($emailNotification->email_content);
            $activeCycles = DB::table('vendor_evaluation_cycles')->whereIn('vendor_id', $vendors->modelKeys())
                ->whereNull('superseded_at')->orderBy('id')->get()->keyBy('vendor_id');
            $submitted = DB::table('vendor_cycle_submissions')->whereIn('cycle_id', $activeCycles->pluck('id'))
                ->get(['cycle_id', 'role'])->groupBy('cycle_id');
            $informationalRecipients = $data['mode'] === 'reassign' ? [] : $recipientIds;

            foreach ($vendors as $vendor) {
                $cycle = $activeCycles->get($vendor->id);
                if (!$cycle) {
                    continue;
                }
                $pending = [];
                foreach (VendorCycleController::ROLES as $role => [$field]) {
                    if ($cycle->$field && !$submitted->get($cycle->id, collect())->contains('role', $role)) {
                        $pending[(int) $cycle->$field][] = $role;
                    }
                }
                $recipients = User::whereIn('id', array_merge($informationalRecipients, array_keys($pending)))->get();
                $emailData['vendor_id'] = $vendor->id;
                $emailData['vendor_name'] = $vendor->vendor_name;
                $emailData['cycle_due_date'] = $cycle->due_date;
                foreach ($recipients as $recipient) {
                    $roles = $pending[$recipient->id] ?? [];
                    $emailData['name'] = $recipient->name;
                    $emailData['evaluation_links'] = \App\Services\VendorEvaluationReminder::roleLinks($cycle->id, $roles);
                    $emailData['action_url'] = route('vendor.detail', $vendor->id);
                    $emailData['action_label'] = 'Open vendor record';
                    \App\Services\ModuleMailer::sendAfterSave($recipient, new RequestEvaluation($emailData), 'vendor');
                }
            }

            return ['success' => true, 'message' => 'Evaluation requests saved.'];
        } catch (\Exception $exception) {
            Log::error($exception);
            return ['success' => true, 'message' => 'Evaluation requests saved. A notification could not be processed.'];
        }
    }

    /**
     * @return int
     */
    protected function getCurrentUserId(): int
    {
        $actor = Auth::user();

        return Auth::guard('admin')->check()
            ? (int) User::where('email', $actor->email)->value('id')
            : (int) $actor->id;
    }

}
