<?php

namespace App\Services;

class ComplianceEvaluationDeadline
{
    public static function for($requirement): ?string
    {
        $months = ['Quarterly' => 3, 'Half Yearly' => 6, 'Yearly' => 12][$requirement->frequency] ?? null;
        $anchor = strtotime((string) ($requirement->review_evaluation_date ?: $requirement->created_at));
        if (!$months || $anchor === false) return null;

        return date('Y-m-d', strtotime('+'.$months.' months', strtotime(date('Y-m-d', $anchor))));
    }
}
