<?php

namespace App\Services;

use App\Corrective;
use Illuminate\Database\Eloquent\Builder;

class CorrectiveWorkQueue
{
    private const REVIEW_STEPS = [
        'Entry Under Review' => ['Review entry', 'approve', 'Confirm the issue, its scope, and who will own the correction.'],
        'Actions Proposed- Review Awaiting' => ['Review action plan', 'reviewstatus', 'Check that the correction and proposed actions address the root cause.'],
        'Actions Completed' => ['Verify and close', 'closure', 'Review implementation evidence and verify effectiveness before closing.'],
    ];

    private const ASSIGNED_STAGES = [
        'Awaiting actions', 'Correction Proposed- RC Awaiting', 'Actions Proposed- Review Awaiting',
        'RC Updated- Correction Awaiting', 'Action Reviewed, OK', 'Action Reviewed, Not OK',
        'Need More Action', 'Actions Completed',
    ];

    public function records($user, bool $reviewer): Builder
    {
        return Corrective::query()
            ->where(function ($query) {
                $query->whereIn('status', ['open', 'NULL'])->orWhereNull('status');
            })
            ->where(function ($queue) use ($user, $reviewer) {
                $queue->where(function ($assigned) use ($user) {
                    $assigned->whereIn('processstage', self::ASSIGNED_STAGES)
                        ->where(function ($owners) use ($user) {
                            $owners->whereRaw("FIND_IN_SET(?, responsibility) > 0", [$user->email])
                                ->orWhereRaw("FIND_IN_SET(?, correction_responsibility) > 0", [$user->email]);
                        });
                });

                if ($reviewer) {
                    $queue->orWhereIn('processstage', array_keys(self::REVIEW_STEPS));
                }
                if ($user->employeeid) {
                    $queue->orWhere(function ($returned) use ($user) {
                        $returned->where('postedby', $user->employeeid)->where('processstage', 'rejected');
                    });
                }
            });
    }

    public const OVERVIEW_GROUPS = ['overdue', 'review', 'closure'];

    public function overviewCounts($user, bool $reviewer, string $today, int $openedYear = 0): array
    {
        $counts = ['total' => 0] + array_fill_keys(self::OVERVIEW_GROUPS, 0);
        $this->records($user, $reviewer)
            ->when($openedYear, fn ($query) => $query->whereYear('created_at', $openedYear))
            ->select(['id', 'processstage', 'correction_target_date'])
            ->chunkById(500, function ($records) use (&$counts, $today) {
                $counts['total'] += $records->count();
                foreach ($records as $record) {
                    foreach ($this->overviewGroups($record, $today) as $group) {
                        $counts[$group]++;
                    }
                }
            });

        return $counts;
    }

    public function overviewGroups(Corrective $record, string $today): array
    {
        $groups = [];
        $date = substr(trim((string) $record->correction_target_date), 0, 10);
        if (preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/', $date)) {
            [$year, $month, $day] = array_map('intval', explode('-', $date));
            if (checkdate($month, $day, $year) && $date < $today) {
                $groups[] = 'overdue';
            }
        }
        if (in_array($record->processstage, RecordWorkflowAnalysis::REVIEW_STAGES, true)) {
            $groups[] = 'review';
        }
        if ($record->processstage === 'Actions Completed') {
            $groups[] = 'closure';
        }

        return $groups;
    }

    public function nextStep(Corrective $record, $user, bool $reviewer): ?array
    {
        $stage = $record->processstage;
        if (!$this->isOpen($record)) {
            return null;
        }
        if ($reviewer && isset(self::REVIEW_STEPS[$stage])) {
            return $this->step($record, self::REVIEW_STEPS[$stage]);
        }
        if ($stage === 'rejected' && $user->employeeid && (string) $record->postedby === (string) $user->employeeid) {
            return $this->step($record, ['Revise and resubmit', 'resubmit', 'Address the entry review feedback before resubmitting.']);
        }

        $correctionOwner = in_array($user->email, explode(',', (string) $record->correction_responsibility), true);
        $actionOwner = in_array($user->email, explode(',', (string) $record->responsibility), true);
        if ($correctionOwner && in_array($stage, ['Awaiting actions', 'RC Updated- Correction Awaiting'], true)) {
            return $this->step($record, ['Propose action', 'proposeaction', 'Record the correction and any action needed to prevent recurrence.']);
        }
        if (!$correctionOwner && !$actionOwner) return null;

        if ($stage === 'Action Reviewed, OK') {
            return $this->step($record, ['Update progress', 'update_percentage/'.$record->id, 'Record implementation progress and attach supporting evidence.'], false);
        }
        if ($stage === 'Correction Proposed- RC Awaiting') {
            return $this->step($record, ['Complete root cause', 'editrespondedissue', 'Record the root cause and the actions that address it.']);
        }
        if (in_array($stage, ['Action Reviewed, Not OK', 'Need More Action'], true)) {
            return $this->step($record, ['Revise actions', 'editrespondedissue', 'Address the review feedback and update the action plan.']);
        }

        return null;
    }

    public function workflowActions(Corrective $record, $user, bool $reviewer): array
    {
        $next = $this->nextStep($record, $user, $reviewer);
        $actions = $next ? [$next] : [];

        if ($this->canEditResponse($record, $user)) {
            $edit = $this->step($record, ['Edit response', 'editrespondedissue', 'Update the correction or action plan.']);
            if (($next['href'] ?? null) !== $edit['href']) {
                $actions[] = $edit;
            }
        }

        return $actions;
    }

    public function canManage(Corrective $record, string $action): bool
    {
        $user = auth()->user();
        if (!$user || !$this->isOpen($record) || in_array($record->processstage, ['Entry Under Review', 'rejected'], true)) {
            return false;
        }

        if ($action !== 'attachment' && $record->processstage === 'Actions Completed') return false;
        if ($action === 'team' && $record->is_req_rc_analysis_management_review !== 'yes') return false;

        $permissions = ['attachment' => 'corrective-add-attachment', 'team' => 'corrective-change-investigation-team',
            'responsibility' => 'corrective-responsibility-change'];
        return isset($permissions[$action]) && app(ModuleWorkflowAccess::class)->permission($permissions[$action]);
    }

    private function isOpen(Corrective $record): bool
    {
        return in_array(strtolower((string) $record->status), ['', 'null', 'open'], true)
            && $record->processstage !== 'Accomplished';
    }

    public function editStep(Corrective $record, $user, bool $canEdit): ?array
    {
        $stage = $record->processstage;
        if (!$this->isOpen($record)) {
            return null;
        }
        if ($canEdit && !in_array($stage, ['Entry Under Review', 'Actions Completed', 'rejected'], true)) {
            $route = $stage === 'Awaiting actions' ? 'user.corrective.edit' : 'user.corrective.edit_proposed';

            return ['label' => 'Edit in Corrective Actions', 'href' => route($route, $record->id)];
        }

        return $this->nextStep($record, $user, false);
    }

    public function canEditResponse(Corrective $record, $user): bool
    {
        return $this->isOpen($record) && in_array($record->processstage, [
            'Action Reviewed, OK', 'Action Reviewed, Not OK', 'Need More Action',
            'Actions Completed', 'Actions Proposed- Review Awaiting', 'Correction Proposed- RC Awaiting',
        ], true) && in_array($user->email, array_merge(
            explode(',', (string) $record->correction_responsibility),
            explode(',', (string) $record->responsibility)
        ), true);
    }

    private function step(Corrective $record, array $step, bool $queryId = true): array
    {
        [$label, $path, $description] = $step;
        return [
            'label' => $label,
            'description' => $description,
            'href' => url('user/corrective/'.$path).($queryId ? '?val='.$record->id : ''),
        ];
    }
}
