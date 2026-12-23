<?php

namespace App\Services;

use App\Objective;
use App\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ObjectiveDecision
{
    public function save(int $id, string $action, bool $accepted, array $changes = [], ?int $onBehalfOf = null): string
    {
        return DB::transaction(function () use ($id, $action, $accepted, $changes, $onBehalfOf) {
            $record = Objective::where('Oid', $id)->lockForUpdate()->firstOrFail();
            $access = app(ModuleWorkflowAccess::class);
            $stage = ($record->closetype ?? '') === 'Closed' ? 'Closed' : trim((string) $record->status);
            $review = $action === 'review';
            abort_unless(in_array($stage, $review ? ['Review Pending', 'Resubmit'] : ['Reviewed'], true), 409,
                'This objective has already moved to another stage. Refresh the register.');
            abort_unless($access->objective($record, $action), 403, 'You are not assigned to make this decision.');

            $actor = (string) Auth::id();
            $timestamp = now()->format('d-m-Y h:i:s A');
            if ($review) {
                $creditedReviewer = $actor;
                if ($onBehalfOf !== null) {
                    abort_unless($access->objectiveReviewOnBehalf(), 403, 'You cannot review on behalf of another reviewer.');
                    $reviewer = $this->delegatableReviewers($record)->get($onBehalfOf);
                    if (!$reviewer) {
                        throw ValidationException::withMessages(['review_on_behalf_of' => 'Select an assigned reviewer whose review is still pending.']);
                    }
                    $creditedReviewer = (string) $reviewer->id;
                } elseif (!$access->objectiveDirectReview($record)) {
                    throw ValidationException::withMessages(['review_on_behalf_of' => 'Open Review objective to record a decision for an assigned reviewer.']);
                }

                $completed = array_unique(array_merge($this->tokens($record->new_reviewedby), [$creditedReviewer]));
                $status = $accepted ? ($this->pendingReviewers($record, null, $completed) ? 'Review Pending' : 'Reviewed') : 'Rejected';
                $decision = ['status' => $status, 'new_reviewedby' => implode(',', $completed),
                    'reviewed_at' => implode(',', array_filter([trim((string) $record->reviewed_at, ' ,'), $timestamp]))];
            } else {
                $status = $accepted ? 'Approved' : 'Rejected';
                $decision = ['status' => $status, 'new_approvedby' => $actor, 'approved_at' => $timestamp];
            }

            DB::table('objectives')->where('Oid', $id)->update(array_replace($changes, $decision));
            if ($review && $onBehalfOf !== null) {
                DB::table('module_workflow_events')->insert([
                    'module' => 'objectives',
                    'record_id' => $id,
                    'action' => 'objective_review_on_behalf',
                    'actor_type' => Auth::getDefaultDriver() === 'admin' ? 'admin' : 'user',
                    'actor_id' => $actor,
                    'changes' => json_encode([
                        'Assigned reviewer' => ['before' => null, 'after' => $reviewer->name ?: $reviewer->email],
                        'Decision' => ['before' => null, 'after' => $accepted ? 'Accepted' : 'Changes requested'],
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            if ($status === 'Approved') {
                $frequency = $changes['frequency'] ?? $record->frequency;
                $states = ['Quarterly' => 'First Quarter', 'Half yearly' => 'First Half', 'Yearly' => 'Yearly'];
                if (isset($states[$frequency]) && !DB::table('objreport')->where('Oid', $id)->exists()) {
                    DB::table('objreport')->insert(['Oid' => $id, 'target' => null, 'achieved' => null,
                        'state' => $states[$frequency], 'frequency' => $frequency]);
                }
            }
            return $status;
        });
    }

    public function pendingReviewers(Objective $record, ?array $assignments = null, ?array $completed = null): array
    {
        $assignments = $assignments === null ? $this->tokens($record->reviewers) : $this->tokens(implode(',', $assignments));
        $completed = $completed ?? $this->tokens($record->new_reviewedby);
        $legacyReviewer = trim((string) $record->reviewed_by);
        if (!$completed && $legacyReviewer === '') {
            return $assignments;
        }
        $completedAliases = array_merge($completed, $this->tokens($legacyReviewer));
        $people = User::withTrashed()->where(function ($query) use ($completed, $legacyReviewer) {
            $query->whereIntegerInRaw('id', array_filter($completed, 'ctype_digit'))
                ->orWhereIn(DB::raw('LOWER(TRIM(email))'), array_filter($completed, fn ($token) => filter_var($token, FILTER_VALIDATE_EMAIL)));
            $query->orWhereIn(DB::raw('LOWER(TRIM(employeeid))'), $this->tokens($legacyReviewer));
        })->get(['id', 'email', 'employeeid', 'name']);
        foreach ($people as $person) {
            $completedAliases = array_merge($completedAliases, $this->tokens(implode(',', [
                $person->id, $person->email, $person->employeeid,
            ])));
            if ($person->name && User::withTrashed()->where('name', $person->name)->count() === 1) {
                $completedAliases[] = strtolower(trim($person->name));
            }
        }
        return array_values(array_diff($assignments, $completedAliases));
    }

    public function solePendingReviewer(Objective $record): ?User
    {
        if (count($this->pendingReviewers($record)) !== 1) {
            return null;
        }

        return $this->delegatableReviewers($record)->first();
    }

    public function delegatableReviewers(Objective $record)
    {
        $tokens = $this->pendingReviewers($record);
        if (!$tokens) {
            return collect();
        }

        $users = User::withTrashed()->where(function ($query) use ($tokens) {
            $query->whereIntegerInRaw('id', array_filter($tokens, 'ctype_digit'))
                ->orWhereIn(DB::raw('LOWER(TRIM(email))'), $tokens)
                ->orWhereIn(DB::raw('LOWER(TRIM(employeeid))'), $tokens)
                ->orWhereIn(DB::raw('LOWER(TRIM(name))'), $tokens);
        })->get(['id', 'email', 'employeeid', 'name']);

        $choices = collect();
        foreach ($tokens as $token) {
            foreach (['id', 'email', 'employeeid', 'name'] as $field) {
                $matches = $users->filter(fn ($user) => strtolower(trim((string) $user->$field)) === $token);
                if ($matches->isNotEmpty()) {
                    if ($matches->count() === 1) {
                        $reviewer = $matches->first();
                        $choices->put($reviewer->id, $reviewer);
                    }
                    break;
                }
            }
        }

        return $choices;
    }

    public function reviewProgress(Objective $record): ?array
    {
        if (!in_array($record->status, ['Review Pending', 'Resubmit'], true)
            || (!$record->new_reviewedby && !$record->reviewed_by)) {
            return null;
        }

        $total = count($this->tokens($record->reviewers));
        $remaining = count($this->pendingReviewers($record));
        return $total > $remaining ? ['completed' => $total - $remaining, 'total' => $total] : null;
    }

    private function tokens($values): array
    {
        $tokens = array_map(fn ($value) => strtolower(trim($value)), explode(',', (string) $values));
        return array_values(array_unique(array_diff($tokens, ['', '0', 'null'])));
    }
}
