<?php
namespace App\Http\Controllers;

use App\Services\ComplianceWorkspace;
use App\Services\AuditDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ComplianceWorkspaceController extends Controller
{
    public function __construct() { $this->middleware(['auth:web,admin','mfa']); }

    public function document(Request $request, string $kind, string $format)
    {
        abort_unless(in_array($kind, ['legal','licenses'], true) && in_array($format, ['pdf','word','csv'], true), 404);
        $data = $request->validate(['ids'=>'nullable|array|max:5000','ids.*'=>'integer|min:1','selection'=>'required|in:1','detail'=>'nullable|boolean']);
        $workspace = app(ComplianceWorkspace::class);
        $records = $kind === 'legal' ? $workspace->legalRecords(Auth::user()) : $workspace->licenses();
        // Client IDs can narrow the authorised set, never widen it.
        $records = $records->whereIn($kind === 'legal' ? 'Cid' : 'id', $data['ids'] ?? [])->values();
        return app(AuditDocument::class)->download($workspace->report($records, $kind, !empty($data['detail'])), $format);
    }
    public function analysisDocument(Request $request, string $format)
    {
        abort_unless(in_array($format, ['pdf','word','csv'], true), 404);
        abort_unless(\Illuminate\Support\Facades\Gate::allows('compliance-analysis-page') || \Illuminate\Support\Facades\Gate::allows('enable-all'), 403);
        $data = app(ComplianceController::class)->analysis()->getData();
        $sections = [
            ['title'=>'Legal status distribution','headings'=>['Status','Records'],'rows'=>collect($data['analysisStatuses'])->map(function ($count,$status) { return [$status ?: 'Not recorded',$count]; })->values()->all()],
            ['title'=>'Licence renewal horizon · '.$data['licenceRenewals']['as_of'],'headings'=>['Expiry horizon','Records'],'rows'=>collect($data['licenceRenewals']['buckets'])->map(function($count,$label){return [$label,$count];})->values()->all()],
            ['title'=>'Licence validity','headings'=>['Status','Records'],'rows'=>collect($data['analysisLicenseStatuses'])->map(function ($count,$status) { return [$status ?: 'Not recorded',$count]; })->values()->all()],
        ];
        foreach (['due_collect'=>'Legal requirements by department (excluding entries under review)','complied_collect'=>'Complied','not_complied_collect'=>'Not complied','partially_complied_collect'=>'Partially complied','under_review_collect'=>'Entry under review','awaiting_compliance_collect'=>'Awaiting evaluation','allLicensePermits_collect'=>'Licences by department','activeStatus_collect'=>'Active licences','nearExpiryStatus_collect'=>'Near to expiry licences','expiredStatus_collect'=>'Expired licences'] as $key=>$title) {
            $rows=[];foreach ($data['depcode']->values() as $i=>$department) $rows[]=[$department,collect($data[$key])->values()->get($i)??0];
            $sections[]=['title'=>$title,'headings'=>['Department','Records'],'rows'=>$rows];
        }
        $comparison=[];foreach ($data['dept_codes_with_at_least_one_requirement'] as $i=>$department) $comparison[]=[$department,$data['complied_ones']->values()->get($i)??0,$data['not_complied_ones']->values()->get($i)??0,$data['partially_complied_ones']->values()->get($i)??0];
        $sections[]=['title'=>'Evaluation outcomes by department','headings'=>['Department','Complied','Not complied','Partially complied'],'rows'=>$comparison];
        $sections[]=['title'=>'Requirements by responsible person','headings'=>['Person','Records'],'rows'=>$data['responsibilities']->map(function ($person) use ($data) { return [$data['responsibleNames'][$person->responsibility]??$person->responsibility,$person->CNT]; })->all()];
        return app(AuditDocument::class)->download(['title'=>'Compliance analysis','subtitle'=>'Current register snapshot. Recorded statuses do not establish control effectiveness.','facts'=>['HOD agreement recorded'=>$data['percent'].'%'],'sections'=>$sections],$format);
    }

}
