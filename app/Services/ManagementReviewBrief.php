<?php

namespace App\Services;

use App\Corrective;
use App\ManagementAgendaReview;
use App\ManagementReviewScheduleNote;
use App\ManagementAgendaPointList;
use App\ManagementReviewSchedule;
use App\ManagementReviewDecision;
use App\ManagementReviewIsoConclusion;
use Illuminate\Support\Facades\Schema;

class ManagementReviewBrief
{
    public function decisionQueues(array &$inputs, $reviews, bool $evidenceReady, bool $canReview, int $actorId): array
    {
        $decisions = [];
        $followUp = [];
        $priorityOrder = array_flip(ManagementReviewInputs::AUTOMATIC_DECISIONS);
        foreach ($inputs as &$input) {
            $entries = $reviews->get($input['source'], collect())->filter(function ($entry) use ($input, $evidenceReady) {
                $scope = $evidenceReady ? ($entry->input_evidence['scope_key'] ?? null) : null;
                return $scope === null || $scope === $input['scope_key'];
            });
            $latestReview = $entries->first(fn ($entry) => $entry->reviewed_at !== null);
            $baseline = $evidenceReady ? ($latestReview->input_evidence ?? null) : null;
            $input['review_baseline'] = ($baseline['scope_key'] ?? null) === $input['scope_key'] ? $baseline : null;
            $input['review_changed'] = $input['review_baseline'] && !$this->sameInput($baseline, $input);
            $escalation = $evidenceReady ? $entries->first(fn ($entry) => $entry->escalated !== null) : null;
            $input['escalated'] = (bool) ($escalation->escalated ?? false);
            $resolved = ($escalation->escalated ?? null) === false && $this->sameInput($escalation->input_evidence, $input);
            $assignment = $entries->first(fn ($entry) => $entry->action && !$entry->completed_at);
            if ($assignment && ($canReview || (int) $assignment->owner_id === $actorId)) {
                $followUp[] = $assignment;
            }

            $latestAssignment = $entries->first(fn ($entry) => (bool) $entry->action);
            $assignedEvidence = $evidenceReady ? ($latestAssignment->input_evidence ?? null) : null;
            $assignmentCoversInput = $latestAssignment && (!$assignedEvidence || $this->sameInput($assignedEvidence, $input));
            $newEscalation = $input['escalated'] && (!$latestAssignment || $escalation->id > $latestAssignment->id);
            if ($input['count'] > 0 && ($newEscalation || (!$assignmentCoversInput
                && !$resolved && ($input['escalated'] || isset($priorityOrder[$input['source']]))))) {
                $input['decision_status'] = $input['review_changed'] || ($latestAssignment && !$assignmentCoversInput) ? 'Evidence changed'
                    : ($input['review_baseline'] ? 'Decision pending' : 'Needs review');
                $decisions[] = $input;
            }
        }
        unset($input);
        usort($decisions, fn ($a, $b) => ($b['escalated'] <=> $a['escalated'])
            ?: (($priorityOrder[$a['source']] ?? PHP_INT_MAX) <=> ($priorityOrder[$b['source']] ?? PHP_INT_MAX))
            ?: strcmp($a['source'], $b['source']));
        usort($followUp, fn ($a, $b) => strcmp((string) $a->due_date, (string) $b->due_date));

        return [$decisions, $followUp];
    }

    private function sameInput(?array $evidence, array $input): bool
    {
        return $evidence && ($evidence['scope_key'] ?? null) === $input['scope_key']
            && ($evidence['fingerprint'] ?? null) === $input['fingerprint']
            && ($evidence['url'] ?? null) === $input['url'];
    }

    public function agendaTopics(ManagementReviewSchedule $meeting)
    {
        $snapshot = $meeting->brief_snapshot['agenda_topics'] ?? $meeting->agenda_snapshot;
        return $snapshot !== null
            ? collect($snapshot)->map(fn ($topic) => (object) $topic)
            : ManagementAgendaPointList::where('agenda_point_detail_type', $meeting->agenda_point_detail_type)->orderBy('id')->get(['id', 'points']);
    }

    public function closeoutGaps(ManagementReviewSchedule $meeting, array $standards): array
    {
        $gaps = [];
        $noted = ManagementReviewScheduleNote::where('schedule_id', $meeting->id)
            ->get(['agenda_list_id', 'minute_notes'])->filter(fn ($note) => filled($note->minute_notes))
            ->keyBy(fn ($note) => (int) $note->agenda_list_id);
        $missing = $this->agendaTopics($meeting)->reject(fn ($topic) => $noted->has((int) $topic->id))->count();
        if ($missing) {
            $gaps[] = trans_choice(':count standing topic needs a note.|:count standing topics need notes.', $missing);
        }
        $undecided = $this->decisions($meeting)->filter(fn ($decision) => blank($decision->decision))->count();
        if ($undecided) {
            $gaps[] = trans_choice(':count agenda item needs a decision or documented deferral.|:count agenda items need a decision or documented deferral.', $undecided);
        }
        if (Schema::hasTable('management_agenda_reviews')) {
            $pending = ManagementAgendaReview::where('schedule_id', $meeting->id)->whereNull('reviewed_at')->count();
            if ($pending) {
                $gaps[] = trans_choice(':count requested review is pending.|:count requested reviews are pending.', $pending);
            }
        }
        if ($standards) {
            $recorded = Schema::hasTable('management_review_iso_conclusions')
                ? ManagementReviewIsoConclusion::where('schedule_id', $meeting->id)->pluck('standard')->all() : [];
            foreach (array_diff($standards, $recorded) as $standard) {
                $gaps[] = 'Record a conclusion for '.$standard.'.';
            }
        }

        return $gaps;
    }

    public function decisionsAvailable(): bool
    {
        return Schema::hasTable('management_review_decisions');
    }

    public function decisions(ManagementReviewSchedule $meeting)
    {
        return $this->decisionsAvailable()
            ? ManagementReviewDecision::where('schedule_id', $meeting->getKey())->with('owner')->orderBy('id')->get()
            : collect();
    }

    private const CORRECTIVE_CLOSED = "LOWER(TRIM(COALESCE(status, ''))) IN ('closed', 'closed after due')";

    private function correctiveOverdue(): string
    {
        return 'NOT ('.self::CORRECTIVE_CLOSED.") AND correction_target_date >= '1901-01-01' AND correction_target_date < ?";
    }

    private function correctiveActions($meetingIds)
    {
        return Corrective::query()->whereIn('management_review_schedule_id', $meetingIds)
            ->where(function ($query) {
                $query->whereNull('status')->orWhereRaw("LOWER(TRIM(status)) <> 'removed'");
            });
    }

    public function recordedDecisions($meetingIds)
    {
        return ManagementReviewDecision::whereIn('schedule_id', $meetingIds)
            ->whereNotNull('decision')->whereRaw("TRIM(decision) <> ''");
    }

    public function yearlyAnalysis(array $years, string $today, bool $decisionsAvailable): array
    {
        $meetings = ManagementReviewSchedule::whereBetween('date', [min($years).'-01-01', max($years).'-12-31'])
            ->get(['id', 'date', 'status'])->toBase()->groupBy(function ($meeting) {
                return (int) substr($meeting->date, 0, 4);
            })->only($years);
        $ids = $meetings->flatten(1)->where('status', '!=', 'Cancelled')->pluck('id')->all();
        $overdueCorrective = $this->correctiveActions($ids)->whereRaw($this->correctiveOverdue(), [$today])
            ->groupBy('management_review_schedule_id')->selectRaw('management_review_schedule_id, COUNT(*) AS total')
            ->pluck('total', 'management_review_schedule_id');
        $recorded = $overdueDecisions = collect();
        if ($decisionsAvailable) {
            $decisions = $this->recordedDecisions($ids)->groupBy('schedule_id');
            $recorded = (clone $decisions)->selectRaw('schedule_id, COUNT(*) AS total')->pluck('total', 'schedule_id');
            $overdueDecisions = $decisions->whereNotNull('owner_id')->whereNull('completed_at')
                ->where('due_date', '<', $today)->selectRaw('schedule_id, COUNT(*) AS total')->pluck('total', 'schedule_id');
        }

        $rows = [];
        foreach ($years as $year) {
            $meetingsForYear = $meetings->get($year, collect());
            $statuses = $meetingsForYear->countBy('status');
            $row = [
                'completed' => $statuses->get('Completed', 0),
                'scheduled' => $statuses->get('Scheduled', 0),
                'cancelled' => $statuses->get('Cancelled', 0),
                'decisions' => 0,
                'overdue' => 0,
            ];
            foreach ($meetingsForYear as $meeting) {
                $row['decisions'] += (int) $recorded->get($meeting->id, 0);
                $row['overdue'] += (int) $overdueCorrective->get($meeting->id, 0) + (int) $overdueDecisions->get($meeting->id, 0);
            }
            $rows[$year] = $row;
        }

        return $rows;
    }

    public function actions($meetingIds, $limit = 12, ?string $carryBefore = null, bool $onlyOverdue = false)
    {
        $closed = self::CORRECTIVE_CLOSED;
        $query = $this->correctiveActions($meetingIds);
        if ($carryBefore) {
            $earlierMeetings = ManagementReviewSchedule::select('id')->where('date', '<', $carryBefore)->where('status', 'Completed');
            $earlierActions = $this->correctiveActions($earlierMeetings)->whereRaw('NOT ('.$closed.')')->select('id');
            $query = Corrective::query()->where(fn ($scope) => $scope->whereIn('id', $query->select('id'))->orWhereIn('id', $earlierActions));
        }
        $today = now('Asia/Riyadh')->toDateString();
        $overdue = $this->correctiveOverdue();
        if ($onlyOverdue) {
            $query->whereRaw($overdue, [$today]);
        }
        $totals = (clone $query)->selectRaw("COUNT(*) AS total, SUM(CASE WHEN $closed THEN 1 ELSE 0 END) AS completed")
            ->selectRaw("SUM(CASE WHEN $overdue THEN 1 ELSE 0 END) AS overdue", [$today])->first();
        $rows = $query->orderByRaw("CASE WHEN $overdue THEN 0 WHEN $closed THEN 2 ELSE 1 END", [$today])
            ->orderBy('correction_target_date')->orderBy('id');
        if ($limit !== null) {
            $rows->limit($limit);
        }

        $actions = [
            'open' => (int) $totals->total - (int) $totals->completed,
            'completed' => (int) $totals->completed,
            'overdue' => (int) $totals->overdue,
            'rows' => $rows->get(['id', 'issueid', 'title', 'correction_responsibility', 'correction_target_date',
                'management_review_schedule_id', 'status'])->toArray(),
        ];
        if (!$this->decisionsAvailable()) {
            return $actions;
        }

        $checksReady = Schema::hasColumn('management_review_decisions', 'effectiveness_due');
        $decisions = ManagementReviewDecision::whereNotNull('owner_id')->whereNotNull('due_date')
            ->where(function ($query) use ($meetingIds, $carryBefore, $checksReady) {
                $query->whereIn('schedule_id', $meetingIds);
                if ($carryBefore) {
                    $query->orWhere(function ($pending) use ($carryBefore, $checksReady) {
                        $pending->where(function ($action) use ($checksReady) {
                            $action->whereNull('completed_at');
                            if ($checksReady) {
                                $action->orWhere(fn ($check) => $check->whereNotNull('effectiveness_due')->whereNull('effectiveness_checked_at'));
                            }
                        })->whereIn('schedule_id',
                            ManagementReviewSchedule::select('id')->where('date', '<', $carryBefore)
                                ->where('status', '!=', 'Cancelled'));
                    });
                }
            });
        if ($onlyOverdue) {
            $decisions->whereNull('completed_at')->where('due_date', '<', $today)
                ->whereNotNull('decision')->whereRaw("TRIM(decision) <> ''");
        }
        $decisionTotals = (clone $decisions)->selectRaw('COUNT(*) AS total, COUNT(completed_at) AS completed')
            ->selectRaw('SUM(CASE WHEN completed_at IS NULL AND due_date < ? THEN 1 ELSE 0 END) AS overdue', [$today])->first();
        $actions['open'] += (int) $decisionTotals->total - (int) $decisionTotals->completed;
        $actions['completed'] += (int) $decisionTotals->completed;
        $actions['overdue'] += (int) $decisionTotals->overdue;
        $decisions->orderByRaw('CASE WHEN completed_at IS NOT NULL THEN 2 WHEN due_date < ? THEN 0 ELSE 1 END', [$today])
            ->orderBy('due_date')->orderBy('id');
        if ($limit !== null) {
            $decisions->limit($limit);
        }
        $decisionRows = $decisions->with('owner')->get()->map(function ($item) {
            return [
                'id' => $item->id,
                'issueid' => '',
                'title' => $item->decision,
                'correction_responsibility' => optional($item->owner)->name,
                'correction_target_date' => $item->due_date,
                'management_review_schedule_id' => $item->schedule_id,
                'status' => $item->completed_at ? 'Closed' : 'Open',
                'decision_id' => $item->id,
            ];
        });
        $combined = collect($actions['rows'])->concat($decisionRows)->sortBy(function ($row) use ($today) {
            $closed = in_array(strtolower(trim((string) $row['status'])), ['closed', 'closed after due'], true);
            $due = substr((string) $row['correction_target_date'], 0, 10);
            $priority = $closed ? '2' : ($due >= '1901-01-01' && $due < $today ? '0' : '1');
            return $priority.'|'.$due;
        })->values();
        $actions['rows'] = ($limit === null ? $combined : $combined->take($limit))->all();

        return $actions;
    }

    public function snapshot(ManagementReviewSchedule $meeting): array
    {
        $decisions = $this->decisions($meeting);

        return [
            'captured_at' => now('Asia/Riyadh')->toIso8601String(),
            'agenda' => $this->agendaTopics($meeting)->pluck('points')->concat($decisions->pluck('title'))->all(),
            'agenda_topics' => $this->agendaTopics($meeting)->map(fn ($topic) => ['id' => $topic->id, 'points' => $topic->points])->all(),
            'minutes' => ManagementReviewScheduleNote::where('schedule_id', $meeting->id)->get(['agenda_list_id', 'minute_notes'])->toArray(),
            'review_acknowledgments' => Schema::hasTable('management_agenda_reviews')
                ? ManagementAgendaReview::where('schedule_id', $meeting->id)->get()->toArray() : [],
            'decisions' => $decisions->map->only(['title', 'decision', 'disposition', 'original_due_date', 'due_date', 'effectiveness_due', 'expected_evidence'])->all(),
            'iso_conclusions' => Schema::hasTable('management_review_iso_conclusions')
                ? ManagementReviewIsoConclusion::where('schedule_id', $meeting->id)->orderBy('standard')->get()->toArray() : [],
            'actions' => $this->actions([$meeting->getKey()], null),
        ];
    }
}
