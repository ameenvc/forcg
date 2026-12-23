<?php

use App\Objective;
use App\Services\ModuleRegisterIndex;
use App\Services\ObjectiveDecision;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReconcileCompletedObjectiveReviews extends Migration
{
    public function up()
    {
        if (!Schema::hasColumns('objectives', ['Oid', 'status', 'reviewers', 'reviewed_at', 'reviewed_by', 'new_reviewedby'])
            || !Schema::hasColumns('users', ['id', 'email', 'employeeid', 'name', 'deleted_at'])) {
            return;
        }

        $decision = app(ObjectiveDecision::class);
        Objective::where('status', 'Review Pending')
            ->whereNotNull('reviewed_at')
            ->where(function ($records) {
                $records->whereNotNull('reviewed_by')->orWhereNotNull('new_reviewedby');
            })
            ->chunkById(200, function ($records) use ($decision) {
                foreach ($records as $candidate) {
                    DB::transaction(function () use ($candidate, $decision) {
                        $record = Objective::where('Oid', $candidate->Oid)->lockForUpdate()->first();
                        if (!$record || $record->status !== 'Review Pending'
                            || ($record->closetype ?? '') === 'Closed'
                            || ($record->objective_lifecycle ?? '') === 'archived'
                            || trim((string) $record->reviewed_at) === '') {
                            return;
                        }

                        // A review timestamp alone does not establish who accepted the objective.
                        $progress = $decision->reviewProgress($record);
                        if ($progress && $progress['completed'] === $progress['total']) {
                            DB::table('objectives')->where('Oid', $record->Oid)->update(['status' => 'Reviewed']);
                            app(ModuleRegisterIndex::class)->refresh('objectives', [(int) $record->Oid]);
                            if (Schema::hasTable('module_workflow_events')) {
                                DB::table('module_workflow_events')->insert([
                                    'module' => 'objectives',
                                    'record_id' => $record->Oid,
                                    'action' => 'objective_review_status_reconciled',
                                    'actor_type' => 'system',
                                    'actor_id' => 0,
                                    'changes' => json_encode(['status' => ['before' => 'Review Pending', 'after' => 'Reviewed']]),
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                            }
                        }
                    });
                }
            }, 'Oid');
    }

    public function down()
    {
        // Existing reviews remain valid when this repair is rolled back.
    }
}
