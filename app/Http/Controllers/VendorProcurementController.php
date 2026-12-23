<?php

namespace App\Http\Controllers;

use App\Services\RiskAiService;
use App\Services\VendorProcurementEvidence;
use App\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class VendorProcurementController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web,admin', 'mfa']);
    }

    public function index()
    {
        abort_unless(auth('admin')->check(), 403);
        return view('user.vendor.procurement-import', ['model' => \App\ModenaDisable::first()]);
    }

    public function template()
    {
        abort_unless(auth('admin')->check(), 403);
        return response(implode(',', VendorProcurementEvidence::COLUMNS)."\r\n", 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="vendor-procurement-evidence.csv"',
        ]);
    }

    public function import(Request $request, VendorProcurementEvidence $evidence)
    {
        abort_unless(auth('admin')->check(), 403);
        abort_unless(Schema::hasTable('vendor_procurement_evidence'), 503);
        $request->validate(['evidence' => 'required|file|mimes:csv,txt|max:4096', 'operation' => 'required|in:preview,save']);
        $path = $request->file('evidence')->getRealPath();
        $digest = hash_file('sha256', $path);
        $review = $evidence->review($evidence->csv($path));
        if ($request->input('operation') === 'save') {
            $preview = (string) $request->session()->get('vendor_procurement_preview', '');
            if (!hash_equals($preview, $digest)) {
                return back()->withErrors(['evidence' => 'Preview this exact file before saving it.']);
            }
            $count = $evidence->save($review);
            $request->session()->forget('vendor_procurement_preview');
            return redirect()->route('vendor.procurement.import')->with('msg', $count.' evidence records saved.');
        }
        $request->session()->put('vendor_procurement_preview', !$review['errors'] && $review['rows'] ? $digest : null);
        return view('user.vendor.procurement-import', [
            'model' => \App\ModenaDisable::first(), 'review' => $review,
        ]);
    }

    private function vendor(int $id): Vendor
    {
        abort_unless(isModuleEnabled('vendormanagement') && (auth('admin')->check() || Gate::any(['vendor-all-pages', 'enable-all'])), 403);
        abort_unless(Schema::hasTable('vendor_procurement_evidence'), 503);
        return Vendor::where('is_deleted', false)->findOrFail($id);
    }

    public function scorecard(Request $request, int $id, VendorProcurementEvidence $evidence)
    {
        $vendor = $this->vendor($id);
        $input = $request->validate([
            'from' => 'nullable|date_format:Y-m-d|before_or_equal:today',
            'to' => 'nullable|date_format:Y-m-d|before_or_equal:today',
        ]);
        $to = $input['to'] ?? today()->toDateString();
        $from = $input['from'] ?? \Carbon\Carbon::parse($to)->subMonthsNoOverflow(6)->toDateString();
        abort_if($from > $to, 422, 'The start date must be on or before the end date.');
        $scorecard = $evidence->scorecard($id, $from, $to);
        return $this->renderScorecard($vendor, $scorecard);
    }

    public function review(Request $request, int $id, VendorProcurementEvidence $evidence, RiskAiService $ai)
    {
        $vendor = $this->vendor($id);
        abort_unless(config('risk_ai.enabled'), 404);
        $dates = $request->validate([
            'from' => 'required|date_format:Y-m-d|before_or_equal:to',
            'to' => 'required|date_format:Y-m-d|before_or_equal:today',
            'purpose' => 'nullable|in:improvement',
        ]);
        $scorecard = $evidence->scorecard($id, $dates['from'], $dates['to']);
        try {
            $result = $ai->supplierEvidenceReview($scorecard, ($dates['purpose'] ?? '') === 'improvement');
        } catch (\Exception $exception) {
            return back()->withErrors(['review' => 'Supplier evidence review is currently unavailable.']);
        }
        return $this->renderScorecard($vendor, $scorecard, $result);
    }
    public function linkRisk(Request $request, int $id)
    {
        $vendor = $this->vendor($id);
        abort_unless($this->canLinkRisk($vendor), 403);
        $data = $request->validate(['risk_id' => 'required|integer|min:1']);
        $risk = \App\Risk::where('Rid', $data['risk_id'])->firstOrFail();
        DB::table('vendor_supplier_risks')->insertOrIgnore(['vendor_id' => $id, 'risk_id' => $risk->Rid]);

        return back()->with('msg', 'Enterprise risk linked.');
    }

    private function canLinkRisk(Vendor $vendor): bool
    {
        return isModuleEnabled('riskmanagement')
            && (auth('admin')->check() || Gate::any(['risk-all-pages', 'enable-all']))
            && app(\App\Services\VendorWorkflow::class)->allows($vendor, 'edit');
    }

    private function renderScorecard(Vendor $vendor, array $scorecard, ?array $review = null)
    {
        $risks = $ncrs = collect();
        if (isModuleEnabled('riskmanagement') && (auth('admin')->check() || Gate::any(['risk-all-pages', 'enable-all']))) {
            $riskIds = DB::table('vendor_supplier_risks')->where('vendor_id', $vendor->id)->pluck('risk_id');
            $risks = \App\Risk::whereIn('Rid', $riskIds)->get(['Rid', 'riskname', 'grp_id']);
        }
        if (isModuleEnabled('correctiveaction') && (auth('admin')->check() || Gate::any(['corrective-all-pages', 'enable-all']))
            && Schema::hasTable('vendor_ncr_field_values')) {
            $ncrIds = \App\VendorNcrFieldValue::where('field_name', 'vendor_name')
                ->where('value', (string) $vendor->id)->distinct()->pluck('corrective_id');
            $ncrs = \App\Corrective::whereIn('id', $ncrIds)->where(function ($query) {
                $query->whereNull('status')->orWhere('status', '!=', 'removed');
            })->orderByDesc('id')->limit(20)->get(['id', 'title', 'processstage']);
        }
        $draft = DB::table('vendor_evaluation_evidence_drafts')->where('vendor_id', $vendor->id)
            ->whereNull('cycle_id')->orderByDesc('due_date')->first(['due_date']);

        $qualificationReady = Schema::hasTable('vendor_qualification_expiry');
        $qualificationTypes = $qualificationReady ? VendorAutomationController::QUALIFICATIONS : [];
        $qualifications = $qualificationReady
            ? DB::table('vendor_qualification_expiry')->where('vendor_id', $vendor->id)->get()->keyBy('kind')
            : collect();
        $canEditQualification = $qualificationReady && app(\App\Services\VendorWorkflow::class)->allows($vendor, 'edit');
        $canOpenCorrective = isModuleEnabled('correctiveaction') && (auth('admin')->check() || Gate::any(['corrective-all-pages', 'enable-all']));
        return view('user.vendor.procurement-scorecard', [
            'model' => \App\ModenaDisable::first(), 'vendor' => $vendor, 'scorecard' => $scorecard,
            'review' => $review, 'risks' => $risks, 'ncrs' => $ncrs, 'draft' => $draft,
            'canLinkRisk' => $this->canLinkRisk($vendor),
            'qualificationTypes' => $qualificationTypes, 'qualifications' => $qualifications,
            'canEditQualification' => $canEditQualification, 'canOpenCorrective' => $canOpenCorrective,
        ]);
    }
}
