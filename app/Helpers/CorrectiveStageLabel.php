<?php

namespace App\Helpers;

class CorrectiveStageLabel
{
    public const LABELS = [
        'Actions Proposed- Review Awaiting' => 'In review',
        'Actions Proposed' => 'Actions proposed',
        'Correction Proposed- RC Awaiting' => 'Root cause due',
        'RC Updated- Correction Awaiting' => 'Correction due',
        'Actions Completed' => 'Actions complete',
        'Need More Action' => 'Action needed',
        'Entry Under Review' => 'Entry review',
    ];

    public static function for($stage)
    {
        return self::LABELS[$stage] ?? $stage;
    }

    public static function badge($stage, $status, $closedAt, $dueAt): array
    {
        $closure = self::closureFilter($status, $closedAt, $dueAt);
        if ($closure === 'closed after due') {
            return ['Closed after due date', 'warning'];
        }

        if ($closure === 'closed') {
            return ['Closed', 'success'];
        }

        $decisions = [
            'Action Reviewed, OK' => ['Action approved', 'success'],
            'Action Reviewed, Not OK' => ['Action rejected', 'danger'],
            'rejected' => ['Entry rejected', 'danger'],
        ];
        $attention = [
            'Actions Proposed- Review Awaiting', 'Actions Proposed', 'Correction Proposed- RC Awaiting',
            'RC Updated- Correction Awaiting', 'Need More Action', 'Entry Under Review',
        ];

        return $decisions[$stage] ?? [
            self::for($stage) ?: (ucfirst((string) $status) ?: 'Not recorded'),
            in_array($stage, $attention, true) ? 'warning' : ($stage && $stage !== 'Awaiting actions' ? 'active' : 'neutral'),
        ];
    }

    public static function closureFilter($status, $closedAt, $dueAt): string
    {
        $status = strtolower((string) $status);
        if ($status === 'closed' && $closedAt && $dueAt
            && substr((string) $closedAt, 0, 10) > substr((string) $dueAt, 0, 10)) {
            return 'closed after due';
        }

        return $status;
    }

    public static function registerFilter($stage)
    {
        $aliases = [
            'Action Reviewed, OK' => 'Action Approved',
            'Action Reviewed, Not OK' => 'Action Rejected',
            'rejected' => 'Entry Rejected',
        ];

        return $aliases[$stage] ?? $stage;
    }
}
