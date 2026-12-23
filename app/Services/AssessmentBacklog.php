<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AssessmentBacklog
{
    public static function forUser($parents, bool $environmental, array $workflow, int $userId): void
    {
        $table = $environmental ? 'environment' : 'ohs';
        $parentKey = $environmental ? 'Eid' : 'id';
        $status = $environmental ? 'status' : 'risk_status';
        $ownerColumn = $environmental ? 'useremail' : 'postedby';
        $parents->where(function ($query) use ($workflow, $table, $status, $ownerColumn, $environmental, $parentKey, $userId) {
            $query->whereRaw('1 = 0');
            if ($workflow['owner']) {
                $query->orWhere(function ($returned) use ($workflow, $table, $status, $ownerColumn) {
                    $returned->where("$table.$status", 'Rejected')->where("$table.$ownerColumn", $workflow['owner']);
                });
            }
            if (Schema::hasTable('assessment_followups')) {
                $query->orWhereExists(function ($tasks) use ($userId, $workflow, $table, $parentKey, $environmental) {
                    $tasks->selectRaw('1')->from('assessment_followups as tasks')
                        ->whereColumn('tasks.assessment_id', "$table.$parentKey")
                        ->where('tasks.module', $environmental ? 'aspects' : 'ohs')->whereNull('tasks.verified_at')
                        ->where(function ($assigned) use ($userId, $workflow) {
                            $assigned->where('tasks.owner_id', $userId);
                            if ($workflow['edit']) {
                                $assigned->orWhere(function ($verification) use ($userId) {
                                    $verification->where('tasks.owner_id', '!=', $userId)->whereNotNull('tasks.submitted_at');
                                });
                            }
                        });
                });
            }
            if ($workflow['review']) {
                $query->orWhereIn("$table.$status", $environmental ? ['Review Pending', 'Reviewed'] : ['Review Pending']);
            }
        });
    }

    public static function filter($parents, bool $environmental, string $queue, ?array $workflow = null, ?int $userId = null): void
    {
        $table = $environmental ? 'environment' : 'ohs';
        $parentKey = $environmental ? 'Eid' : 'id';
        $status = $environmental ? 'status' : 'risk_status';
        if ($queue === 'review') {
            if ($workflow !== null && !$workflow['review']) {
                $parents->whereRaw('1 = 0');
                return;
            }
            $parents->whereIn("$table.$status", $environmental ? ['Review Pending', 'Reviewed'] : ['Review Pending']);
            return;
        }

        if (!Schema::hasTable('assessment_followups') || ($queue === 'verification' && $workflow !== null && !$workflow['edit'])) {
            $parents->whereRaw('1 = 0');
            return;
        }

        $tasks = self::tasks($environmental)->selectRaw('1')->whereColumn('tasks.assessment_id', "$table.$parentKey");
        if ($queue === 'overdue') {
            $tasks->where('tasks.due_on', '<', today()->toDateString());
            if ($userId !== null) {
                $tasks->where('tasks.owner_id', $userId);
            }
        } elseif ($queue === 'unsubmitted') {
            $tasks->whereNull('tasks.submitted_at');
            if ($userId !== null) {
                $tasks->where('tasks.owner_id', $userId);
            }
        } else {
            $tasks->whereNotNull('tasks.submitted_at');
            if ($userId !== null) {
                $tasks->where('tasks.owner_id', '!=', $userId);
            }
        }
        $parents->addWhereExistsQuery($tasks);
    }

    public static function summary($parents, bool $environmental, ?array $workflow, ?int $userId): array
    {
        $table = $environmental ? 'environment' : 'ohs';
        $key = $environmental ? 'Eid' : 'id';
        $owner = $environmental ? 'useremail' : 'postedby';
        $counts = ['open' => $parents->count()];
        $mine = clone $parents;
        if ($workflow !== null && $userId !== null) {
            self::forUser($mine, $environmental, $workflow, $userId);
        } else {
            $mine->whereRaw('1 = 0');
        }
        $myWork = ['open' => $mine->count()];
        foreach (['overdue', 'review', 'verification'] as $queue) {
            $query = clone $parents;
            self::filter($query, $environmental, $queue);
            $counts[$queue] = $query->count();
            $query = clone $mine;
            self::filter($query, $environmental, $queue, $workflow, $userId);
            $myWork[$queue] = $query->count();
        }

        $attention = collect();
        $overdueActions = 0;
        $followupCounts = ['overdue' => 0, 'unsubmitted' => 0, 'verification' => 0];
        if (Schema::hasTable('assessment_followups')) {
            $followups = self::tasks($environmental)
                ->joinSub((clone $parents)->select("$table.$key as id", "$table.activity"), 'assessments', 'assessments.id', '=', 'tasks.assessment_id');
            $today = today()->toDateString();
            $totals = (clone $followups)->selectRaw(
                'SUM(CASE WHEN tasks.due_on < ? THEN 1 ELSE 0 END) AS overdue,
                 SUM(CASE WHEN tasks.submitted_at IS NULL THEN 1 ELSE 0 END) AS unsubmitted,
                 COUNT(tasks.submitted_at) AS verification', [$today]
            )->first();
            $followupCounts = array_map('intval', (array) $totals);
            $overdueActions = $followupCounts['overdue'];
            $overdue = $followups->where('tasks.due_on', '<', $today);
            $attention = $overdue->leftJoin('users', 'users.id', '=', 'tasks.owner_id')
                ->select('assessments.id', 'assessments.activity', 'users.name as responsible', 'tasks.due_on as due', 'tasks.submitted_at', 'tasks.action')
                ->selectRaw('COALESCE(tasks.submitted_at, tasks.created_at) as stage_entered_at')
                ->orderBy('tasks.due_on')->orderBy('tasks.id')->limit(6)->get();
        }
        $unassigned = (clone $parents)->where(function ($query) use ($table, $owner) {
            $query->whereNull("$table.$owner")->orWhere("$table.$owner", '');
        })->count();

        return compact('counts', 'myWork', 'attention', 'overdueActions', 'followupCounts', 'unassigned');
    }

    private static function tasks(bool $environmental)
    {
        return DB::table('assessment_followups as tasks')
            ->where('tasks.module', $environmental ? 'aspects' : 'ohs')->whereNull('tasks.verified_at');
    }
}
