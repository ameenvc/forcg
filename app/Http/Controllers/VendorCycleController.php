<?php

namespace App\Http\Controllers;

use App\ModenaDisable;
use App\Services\VendorEvaluationCycles;
use App\Services\VendorWorkflow;
use App\User;
use App\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class VendorCycleController extends Controller
{
    public const ROLES = [
        'end_user' => ['end_user_id', 'End User'],
        'compliance' => ['system_compliance_user_id', 'HSE'],
        'supply_chain' => ['supply_chain_representative_user_id', 'Procurement'],
    ];

    public function __construct()
    {
        $this->middleware(['auth:web,admin', 'mfa']);
    }

    public function approvalQueue()
    {
        $this->requireApprover();
        $cycles = app(VendorEvaluationCycles::class)->approvalQueueQuery($this->actorId())
            ->paginate(25, ['cycle.id', 'cycle.vendor_id', 'cycle.requested_at', 'vendor.vendor_name']);

        return view('user.vendor.cycle-approval-queue', ['model' => ModenaDisable::first(), 'cycles' => $cycles]);
    }

    public function downloadEvidence(int $evidenceId)
    {
        abort_unless(Schema::hasTable('vendor_cycle_evidence'), 404);
        $evidence = DB::table('vendor_cycle_evidence as evidence')
            ->join('vendor_cycle_submissions as submission', 'submission.id', '=', 'evidence.submission_id')
            ->join('vendor_evaluation_cycles as cycle', 'cycle.id', '=', 'submission.cycle_id')
            ->join('vendor', 'vendor.id', '=', 'cycle.vendor_id')->where('vendor.is_deleted', false)
            ->where('evidence.id', $evidenceId)->first(['evidence.*', 'submission.submitted_by']);
        abort_unless($evidence, 404);
        abort_unless((int) $this->actorId() === (int) $evidence->submitted_by
            || auth('admin')->check() || \Illuminate\Support\Facades\Gate::allows('approve-vendor'), 403);

        return Storage::disk('local')->download($evidence->path, $evidence->original_name, ['X-Content-Type-Options' => 'nosniff']);
    }

    private function actorId(): ?int
    {
        $actor = auth()->user();
        $id = auth('admin')->check() ? User::where('email', $actor->email)->value('id') : $actor->id;

        return $id ? (int) $id : null;
    }

    private function requireApprover(): void
    {
        abort_unless(auth('admin')->check() || \Illuminate\Support\Facades\Gate::allows('approve-vendor'), 403);
        abort_unless(Schema::hasTable('vendor_cycle_decisions'), 404);
    }

    public function show(int $cycleId, string $role)
    {
        [$vendor, $cycle, $criteria, $version, $accountId] = $this->load($cycleId, $role);
        $draftReady = Schema::hasTable('vendor_cycle_drafts');
        $draft = $draftReady ? DB::table('vendor_cycle_drafts')->where([
            'cycle_id' => $cycleId, 'role' => $role, 'owner_id' => $accountId, 'rubric_version' => $version,
        ])->first() : null;
        $previous = null;
        if (!empty($cycle->workflow_reason) && Schema::hasTable('vendor_cycle_decisions')) {
            $previousCycleId = DB::table('vendor_evaluation_cycles')->where('vendor_id', $vendor->id)
                ->where('id', '<', $cycleId)->max('id');
            $previous = DB::table('vendor_cycle_submissions as submission')
                ->join('vendor_evaluation_cycles as previous_cycle', 'previous_cycle.id', '=', 'submission.cycle_id')
                ->join('vendor_cycle_decisions as decision', 'decision.cycle_id', '=', 'previous_cycle.id')
                ->where('previous_cycle.id', $previousCycleId)
                ->where('submission.role', $role)->where('submission.submitted_by', $accountId)
                ->where('decision.decision', 'changes_requested')
                ->first(['submission.answers', 'submission.notes', 'decision.reason']);
        }

        $submitted = DB::table('vendor_cycle_submissions')->where(['cycle_id' => $cycleId, 'role' => $role])->first();
        $submittedEvidence = $submitted && (int) $submitted->submitted_by === $accountId && Schema::hasTable('vendor_cycle_evidence')
            ? DB::table('vendor_cycle_evidence')->where('submission_id', $submitted->id)->orderBy('id')->get()
            : collect();

        return view('user.vendor.cycle-form', [
            'model' => ModenaDisable::first(),
            'vendor' => $vendor,
            'cycle' => $cycle,
            'criteria' => $criteria,
            'version' => $version,
            'draftReady' => $draftReady,
            'vendorCorrectives' => app(\App\Services\VendorEvaluationCycles::class)->openCorrectives($vendor->id),
            'draft' => $draft,
            'previous' => $previous,
            'role' => $role,
            'roleLabel' => self::ROLES[$role][1],
            'procurementEvidence' => app(\App\Services\VendorEvaluationCycles::class)->procurementEvidence($cycle),
            'submitted' => $submitted,
            'submittedEvidence' => $submittedEvidence,
        ]);
    }

    public function save(Request $request, int $cycleId, string $role)
    {
        if ($request->input('operation') === 'draft') {
            return $this->saveDraft($request, $cycleId, $role);
        }

        $input = $request->validate([
            'version' => 'required|string|size:64',
            'answers' => 'required|array',
            'answers.*' => 'required|in:0,1,2,3,4,na',
            'notes' => 'nullable|string|max:2000',
            'evidence' => 'nullable|array|max:5',
            'evidence.*' => 'file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $stored = [];
        try {
            DB::transaction(function () use ($cycleId, $role, $input, &$stored) {
                [, , $criteria, $version, $userId] = $this->load($cycleId, $role, true);
                abort_unless(hash_equals($version, $input['version']), 409, 'The scoring criteria changed. Reload the form.');
                abort_if(DB::table('vendor_cycle_submissions')->where(['cycle_id' => $cycleId, 'role' => $role])->exists(), 409, 'This role has already submitted its evaluation.');

                $possible = $earned = $skipped = 0;
                if (count($input['answers']) !== $criteria->count()) {
                    throw ValidationException::withMessages(['answers' => 'Answer every criterion.']);
                }
                foreach ($criteria as $criterion) {
                    $answer = $input['answers'][$criterion->id] ?? null;
                    if ($answer === null) {
                        throw ValidationException::withMessages(['answers' => 'Answer every criterion.']);
                    }
                    if ($answer === 'na') {
                        $skipped++;
                        continue;
                    }
                    $possible += $criterion->score;
                    $earned += $criterion->score * ((int) $answer / 4);
                }
                if ($possible <= 0 || $skipped * 2 > $criteria->count()) {
                    throw ValidationException::withMessages(['answers' => 'Score at least half of the applicable criteria.']);
                }
                $submissionId = DB::table('vendor_cycle_submissions')->insertGetId([
                    'cycle_id' => $cycleId,
                    'role' => $role,
                    'submitted_by' => $userId,
                    'rubric_version' => $version,
                    'criteria' => $criteria->toJson(),
                    'answers' => json_encode($input['answers']),
                    'score' => round($earned * 100 / $possible, 2),
                    'notes' => $input['notes'] ?? null,
                    'submitted_at' => now(),
                ]);
                if (Schema::hasTable('vendor_cycle_drafts')) {
                    DB::table('vendor_cycle_drafts')->where(['cycle_id' => $cycleId, 'role' => $role])->delete();
                }
                foreach ($input['evidence'] ?? [] as $file) {
                    abort_unless(Schema::hasTable('vendor_cycle_evidence'), 503, 'Evidence storage is not ready.');
                    $path = $file->store('vendor-evaluation-evidence', 'local');
                    abort_unless($path, 500, 'The evidence file could not be saved.');
                    $stored[] = $path;
                    DB::table('vendor_cycle_evidence')->insert([
                        'submission_id' => $submissionId, 'path' => $path,
                        'original_name' => mb_substr(basename($file->getClientOriginalName()), 0, 200),
                    ]);
                }
            });
        } catch (\Throwable $error) {
            if ($stored) Storage::disk('local')->delete($stored);
            throw $error;
        }

        return redirect()->route('vendor.my-evaluations')->with('msg', 'Evaluation submitted.');
    }

    public function review(int $cycleId)
    {
        [$vendor, $cycle, $submissions, $decision, $actorId] = $this->reviewContext($cycleId);

        return view('user.vendor.cycle-review', [
            'model' => ModenaDisable::first(), 'vendor' => $vendor, 'cycle' => $cycle,
            'cycleNumber' => app(\App\Services\VendorEvaluationSummary::class)->history($vendor)['cycleNumbers'][$cycleId] ?? null,
            'vendorCorrectives' => app(\App\Services\VendorEvaluationCycles::class)->openCorrectives($vendor->id),
            'canStartVendorCorrective' => (auth('admin')->check() || \Illuminate\Support\Facades\Gate::allows('approve-vendor')) && (bool) app(\App\Services\VendorEvaluationCycles::class)->followUpCategory(),
            'submissions' => $submissions, 'decision' => $decision,
            'submittedByViewer' => $actorId && $submissions->contains(function ($submission) use ($actorId) {
                return (int) $submission->submitted_by === (int) $actorId;
            }),
            'procurementEvidence' => app(\App\Services\VendorEvaluationCycles::class)->procurementEvidence($cycle),
            'assignees' => \App\User::whereIn('id', array_map(function ($role) use ($cycle) {
                return $cycle->{$role[0]};
            }, self::ROLES))->pluck('name', 'id'),
            'evidence' => Schema::hasTable('vendor_cycle_evidence')
                ? DB::table('vendor_cycle_evidence')->whereIn('submission_id', $submissions->pluck('id'))->get()->groupBy('submission_id')
                : collect(),
        ]);
    }

    public function decide(Request $request, int $cycleId)
    {
        $input = $request->validate([
            'decision' => 'required|in:approved,changes_requested',
            'reason' => 'required|string|max:2000',
            'rework_roles' => 'required_if:decision,changes_requested|array|min:1|max:3',
            'rework_roles.*' => 'distinct|in:'.implode(',', array_keys(self::ROLES)),
        ]);

        DB::transaction(function () use ($cycleId, $input) {
            [$vendor, $cycle, $submissions, $decision, $actorId] = $this->reviewContext($cycleId, true);
            abort_if($decision || $cycle->superseded_at || $submissions->count() !== count(self::ROLES), 409, 'This cycle is no longer ready for a decision.');
            $approved = $input['decision'] === 'approved';
            $score = $approved ? round($submissions->avg('score'), 2) : null;

            DB::table('vendor_cycle_decisions')->insert([
                'decision' => $input['decision'], 'reason' => $input['reason'],
                'cycle_id' => $cycleId, 'score' => $score, 'actor_email' => auth()->user()->email, 'decided_at' => now(),
            ]);
            if (!$approved) {
                $assignments = [];
                foreach (self::ROLES as [$column]) $assignments[$column] = $cycle->$column;
                $cycles = app(\App\Services\VendorEvaluationCycles::class);
                $cycles->request([$vendor->id], $assignments, $actorId, [
                    'mode' => 'return', 'reason' => $input['reason'], 'due_date' => $cycle->due_date ?? $vendor->due_date,
                ]);
                $newCycleId = $cycles->activeId((int) $vendor->id);
                abort_unless($newCycleId, 409, 'The replacement cycle could not be created.');
                foreach ($submissions as $submission) {
                    if (in_array($submission->role, $input['rework_roles'], true)) continue;
                    $saved = (array) $submission;
                    unset($saved['id']);
                    $saved['cycle_id'] = $newCycleId;
                    $newSubmission = DB::table('vendor_cycle_submissions')->insertGetId($saved);
                    if (Schema::hasTable('vendor_cycle_evidence')) {
                        $files = DB::table('vendor_cycle_evidence')->where('submission_id', $submission->id)->get();
                        foreach ($files as $file) {
                            DB::table('vendor_cycle_evidence')->insert([
                                'submission_id' => $newSubmission, 'path' => $file->path, 'original_name' => $file->original_name,
                            ]);
                        }
                    }
                }
                return;
            }

            $nextDueDate = app(VendorWorkflow::class)->nextEvaluationDate($vendor->eval);
            $vendor->forceFill(['per' => $score, 'evaluated_at' => now(), 'evaluated_by' => $actorId, 'due_date' => $nextDueDate])->save();
        });

        return redirect()->route('vendor.cycle.review', $cycleId)->with('msg', 'Evaluation decision saved.');
    }

    private function reviewContext(int $cycleId, bool $lock = false): array
    {
        $cycle = DB::table('vendor_evaluation_cycles')->where('id', $cycleId)->first();
        abort_unless($cycle, 404);
        $readApproved = !$lock && \Illuminate\Support\Facades\Gate::any(['vendor-all-pages', 'enable-all'])
            && DB::table('vendor_cycle_decisions')->where('cycle_id', $cycleId)->where('decision', 'approved')->exists();
        if (!$readApproved) $this->requireApprover();
        $vendors = Vendor::where('is_deleted', false);
        $vendor = ($lock ? $vendors->lockForUpdate() : $vendors)->findOrFail($cycle->vendor_id);
        if ($lock) $cycle = DB::table('vendor_evaluation_cycles')->where('id', $cycleId)->lockForUpdate()->first();

        $actorId = $this->actorId();
        $submissions = DB::table('vendor_cycle_submissions')->where('cycle_id', $cycleId)->orderBy('id')->get();
        abort_if($lock && $submissions->contains(function ($submission) use ($actorId) {
            return $actorId && (int) $submission->submitted_by === (int) $actorId;
        }), 403, 'An independent approver must decide this cycle.');

        return [$vendor, $cycle, $submissions, DB::table('vendor_cycle_decisions')->where('cycle_id', $cycleId)->first(), $actorId];
    }

    private function saveDraft(Request $request, int $cycleId, string $role)
    {
        abort_unless(Schema::hasTable('vendor_cycle_drafts'), 503, 'Draft storage is not ready.');
        $data = $request->validate([
            'version' => 'required|string|size:64',
            'answers' => 'nullable|array',
            'answers.*' => 'nullable|in:0,1,2,3,4,na',
            'notes' => 'nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($cycleId, $role, $data) {
            [, , $criteria, $version, $ownerId] = $this->load($cycleId, $role, true);
            abort_unless(hash_equals($version, $data['version']), 409, 'The scoring criteria changed. Reload the form.');
            abort_if(DB::table('vendor_cycle_submissions')->where(['cycle_id' => $cycleId, 'role' => $role])->exists(), 409,
                'This role has already submitted its evaluation.');
            $answers = array_intersect_key(array_filter($data['answers'] ?? [], function ($answer) {
                return $answer !== null && $answer !== '';
            }), array_flip($criteria->pluck('id')->all()));
            DB::table('vendor_cycle_drafts')->updateOrInsert(['cycle_id' => $cycleId, 'role' => $role], [
                'owner_id' => $ownerId, 'rubric_version' => $version, 'answers' => json_encode($answers),
                'notes' => $data['notes'] ?? null, 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return redirect()->route('vendor.cycle.show', ['cycleId' => $cycleId, 'role' => $role, 'rubric_type' => $request->input('rubric_type')])
            ->with('msg', 'Evaluation draft saved.');
    }

    private function load(int $cycleId, string $role, bool $lock = false): array
    {
        abort_unless(isset(self::ROLES[$role]) && Schema::hasTable('vendor_cycle_submissions'), 404);
        $cycle = DB::table('vendor_evaluation_cycles')->where('id', $cycleId)->first();
        abort_unless($cycle, 404);
        $vendorQuery = Vendor::where('is_deleted', false);
        $vendor = ($lock ? $vendorQuery->lockForUpdate() : $vendorQuery)->findOrFail($cycle->vendor_id);
        if ($lock) {
            $cycle = DB::table('vendor_evaluation_cycles')->where('id', $cycleId)->lockForUpdate()->first();
        }
        abort_if($cycle->superseded_at, 409, 'This evaluation request was replaced. Reopen it from My evaluations.');

        $userId = $this->actorId();
        [$assignment, $category] = self::ROLES[$role];
        abort_unless($userId && (int) $userId === (int) $cycle->$assignment, 403);

        if ($lock && Schema::hasTable('vendor_cycle_decisions')) {
            abort_if(DB::table('vendor_cycle_decisions')->where('cycle_id', $cycleId)->exists(),
                409, 'This evaluation already has a decision.');
        }

        $rubric = ($cycle->rubric_type ?? request()->input('rubric_type')) === 'service' ? 'service' : 'product';
        $type = $rubric === 'service' ? 'Service Provider' : 'Product';
        $snapshot = json_decode($cycle->rubric_snapshot ?? 'null');
        $criteria = $snapshot
            ? collect($snapshot->$role ?? [])
            : app(\App\Services\VendorEvaluationCycles::class)->criteria($category, $rubric);
        if ($lock) abort_if($criteria->isEmpty(), 422, 'No scoring criteria are configured for this role and evaluation type.');

        return [$vendor, $cycle, $criteria, hash('sha256', $type.$criteria->toJson()), $userId];
    }
}
