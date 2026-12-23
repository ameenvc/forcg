<?php

namespace App\Http\Controllers;

use App\Services\AssessmentSubmission;
use App\Environment;
use App\Ohs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AssessmentFollowupController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web,admin', 'mfa']);
    }

    public function save(Request $request, string $module, int $assessment, int $item)
    {
        $environmental = $module === 'aspects';
        abort_unless(Gate::allows($environmental ? 'envi-all-pages' : 'hsr-all-pages') || Gate::allows('enable-all'), 403);
        abort_unless((int) DB::table('modenadisable')->value($environmental ? 'enviaspects' : 'ohsrisk') === 1, 404);
        $canManage = Gate::allows($environmental ? 'edit-enviaspect' : 'edit-health') || Gate::allows('edit-all');
        $input = $request->validate([
            'operation' => 'required|in:assign,submit,verify',
            'followup' => 'required_unless:operation,assign|nullable|integer|min:1',
            'purpose' => 'required_if:operation,assign|nullable|in:control,review',
            'action' => 'required_if:operation,assign|nullable|string|max:255',
            'owner' => 'required_if:operation,assign|nullable|integer|exists:users,id,deleted_at,NULL',
            'due_on' => 'required_if:operation,assign|nullable|date_format:Y-m-d',
            'evidence' => 'required_if:operation,submit|nullable|string|max:4000',
        ]);

        DB::transaction(function () use ($request, $input, $module, $assessment, $item, $environmental, $canManage) {
            $parent = $environmental
                ? Environment::where('Eid', $assessment)->where('status', '!=', 'Archived')
                : Ohs::where('id', $assessment);
            $parent->lockForUpdate()->firstOrFail();
            $items = DB::table($environmental ? 'enviaspects' : 'ohsrisk')
                ->where($environmental ? 'Eid' : 'ohs_id', $assessment)
                ->where($environmental ? 'slno' : 'id', $item);
            abort_unless($items->exists(), 404);

            $actions = DB::table('assessment_followups');
            if ($input['operation'] === 'assign') {
                abort_unless($canManage, 403);
                $actions->insert([
                    'module' => $module, 'assessment_id' => $assessment, 'item_id' => $item,
                    'owner_id' => $input['owner'], 'due_on' => $input['due_on'], 'action' => $input['action'], 'purpose' => $input['purpose'],
                    'created_at' => now(), 'updated_at' => now(),
                ]);

                return;
            }
            $actions->where('module', $module)->where('assessment_id', $assessment)
                ->where('item_id', $item)->where('id', $input['followup']);
            $action = (clone $actions)->lockForUpdate()->first();
            abort_unless($action, 404);
            $isOwner = (int) $action->owner_id === (int) $request->user()->id;
            if ($input['operation'] === 'submit') {
                abort_unless($isOwner, 403);
                abort_if($action->verified_at, 409);
                $actions->update(['evidence' => $input['evidence'], 'submitted_at' => now(), 'updated_at' => now()]);

                return;
            }
            abort_unless($canManage && !$isOwner, 403);
            abort_unless($action->submitted_at && !$action->verified_at, 409);
            $actions->update(['verified_by' => $request->user()->id, 'verified_at' => now(), 'updated_at' => now()]);
        });

        return back()->with('assessment_decision_saved', 'Follow-up saved.');
    }
    public function saveObligation(Request $request, int $assessment, int $item)
    {
        abort_unless(Gate::allows('envi-all-pages') || Gate::allows('enable-all'), 403);
        abort_unless(Gate::allows('edit-enviaspect') || Gate::allows('edit-all'), 403);
        abort_unless((int) DB::table('modenadisable')->value('enviaspects') === 1, 404);
        $input = $request->validate(['obligation_reference' => 'nullable|string|max:2000']);
        DB::transaction(function () use ($request, $assessment, $item, $input) {
            Environment::where('Eid', $assessment)->where('status', '!=', 'Archived')->lockForUpdate()->firstOrFail();
            $aspect = DB::table('enviaspects')->where('Eid', $assessment)->where('slno', $item);
            abort_unless($aspect->exists(), 404);
            $aspect->update(['obligation_reference' => $input['obligation_reference'] ?? null]);
            AssessmentSubmission::log($request, "Obligation reference updated for aspect {$item} in assessment {$assessment}.");
        });

        return back()->with('assessment_decision_saved', 'Obligation reference saved.');
    }

}
