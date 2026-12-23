<?php

namespace App\Services;

use Carbon\Carbon;

class OverviewPeriods
{
    public static function labels(Carbon $from, Carbon $to, Carbon $today): array
    {
        $dates = $from->format('d M Y').' – '.$to->format('d M Y');
        $partialMonth = !$to->isSameDay($to->copy()->endOfMonth());
        $partialYear = !$to->isSameDay($to->copy()->endOfYear());
        $year = $to->year;
        $annual = ($year - 4).'–'.($year - 1).' full years · '.$year;

        return [
            'activity' => ($partialYear && $from->isSameDay($to->copy()->startOfYear()) ? $year.' YTD · ' : '').$dates,
            'monthly' => $dates.($partialMonth ? ' · '.$to->format('F').' partial' : ''),
            'yearly' => $annual.($partialYear ? ' YTD through '.$to->format('d M Y') : ' full year'),
            'backlog' => 'As of '.$today->format('d M Y'),
            'rolling' => 'Rolling 12 months · Includes older open records',
        ];
    }
}
