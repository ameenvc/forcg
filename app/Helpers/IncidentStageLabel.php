<?php

namespace App\Helpers;

class IncidentStageLabel
{
    public static function forRecord($incident): array
    {
        switch ($incident->reviewed) {
            case 'Rejected': return ['Rejected', 'red'];
            case 'Under review': return ['In review', 'blue'];
            case 'Under Secondary Review': return ['Investigation review', 'blue'];
            case 'Need Improvement': return ['Changes needed', 'red'];
            case 'Actions Open': return ['Actions open', 'blue'];
            case 'Reviewed':
            case 'Approved':
                if ($incident->investigation_status) {
                    return self::investigation($incident->investigation_status);
                }
        }

        return [$incident->reviewed ?: '—', 'secondary'];
    }

    public static function investigation($status): array
    {
        return [
            'Under Investigation' => ['Assigned', 'warning'],
            'Not Needed' => ['No investigation', 'secondary'],
            'Reviewed' => ['Reviewed', 'warning'],
            'Need Improvement' => ['Changes needed', 'red'],
            'Approved' => ['Approved', 'success'],
            'Rejected' => ['Changes needed', 'red'],
            'Investigation Completed' => ['Completed', 'success'],
        ][$status] ?? [$status ?: '—', 'secondary'];
    }
}
