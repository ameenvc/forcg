<?php

use App\Objective;
use App\Services\ModuleRegisterIndex;
use App\Services\ObjectiveDecision;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RepairSinglePendingObjectiveReview extends Migration
{
    public function up()
    {
        if (!Schema::hasColumns('objectives', ['Oid', 'status', 'reviewers', 'reviewed_at', 'reviewed_by', 'new_reviewedby'])
            || !Schema::hasColumns('users', ['id', 'name', 'email', 'employeeid', 'deleted_at'])
            || !Schema::hasTable('module_workflow_events')) {
            return;
        }

        $decision = app(ObjectiveDecision::class);
        Objective::where('status', 'Review Pending')->whereNotNull('new_reviewedby')->whereNotNull('reviewed_at')
            ->chunkById(200, function ($records) use ($decision) {
                foreach ($records as $candidate) {
                    DB::transaction(function () use ($candidate, $decision) {
                        $this->repair($candidate->Oid, $decision);
                    });
                }
            }, 'Oid');
    }

    private function repair(int $id, ObjectiveDecision $decision): void
    {
        $record = Objective::where('Oid', $id)->lockForUpdate()->first();
        if (!$record || $record->status !== 'Review Pending' || ($record->closetype ?? '') === 'Closed'
            || ($record->objective_lifecycle ?? '') === 'archived' || !trim((string) $record->reviewed_at)) {
            return;
        }

        $event = DB::table('module_workflow_events')->where('module', 'objectives')->where('record_id', $id)
            ->whereIn('action', ['updateobjectives', 'ajaxReview', 'objective_review_on_behalf'])
            ->orderByDesc('id')->first();
        if (!$event || $event->actor_type !== 'admin' || $event->action === 'objective_review_on_behalf') {
            return;
        }

        $changes = json_decode($event->changes, true) ?: [];
        if (($changes['status']['after'] ?? 'Review Pending') !== 'Review Pending'
            || ($changes['reviewed_at']['after'] ?? null) !== $record->reviewed_at
            || ($changes['new_reviewedby']['after'] ?? null) !== $record->new_reviewedby) {
            return;
        }

        $completed = array_filter(array_map('trim', explode(',', (string) $record->new_reviewedby)), 'strlen');
        $prior = array_map('trim', explode(',', (string) ($changes['new_reviewedby']['before'] ?? '')));
        $actor = (string) $event->actor_id;
        if (array_values(array_diff($completed, $prior)) !== [$actor]) {
            return;
        }

        $laterEvents = DB::table('module_workflow_events')->where('module', 'objectives')
            ->where('record_id', $id)->where('id', '>', $event->id)->pluck('changes');
        foreach ($laterEvents as $payload) {
            $later = json_decode($payload, true) ?: [];
            if (array_intersect(['reviewers', 'status', 'reviewed_at', 'reviewed_by', 'new_reviewedby'], array_keys($later))) {
                return;
            }
        }

        $reviewer = $decision->solePendingReviewer($record);
        if (!$reviewer) {
            return;
        }

        // Keep the original review timestamp in the same position and retain the actual actor in history.
        $credited = array_map(fn ($value) => $value === $actor ? (string) $reviewer->id : $value, $completed);
        if ($decision->pendingReviewers($record, null, $credited)) {
            return;
        }
        DB::table('objectives')->where('Oid', $id)->update([
            'status' => 'Reviewed',
            'new_reviewedby' => implode(',', $credited),
        ]);
        app(ModuleRegisterIndex::class)->refresh('objectives', [$id]);
        DB::table('module_workflow_events')->insert([
            'module' => 'objectives',
            'record_id' => $id,
            'action' => 'objective_review_on_behalf',
            'actor_type' => $event->actor_type,
            'actor_id' => $event->actor_id,
            'changes' => json_encode([
                'Assigned reviewer' => ['before' => null, 'after' => $reviewer->name ?: $reviewer->email],
                'Decision' => ['before' => null, 'after' => 'Accepted'],
                'Original review event' => ['before' => null, 'after' => (string) $event->id],
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down()
    {
        // The original review and the audit record remain valid on rollback.
    }
}
