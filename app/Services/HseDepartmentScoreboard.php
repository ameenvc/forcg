<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HseDepartmentScoreboard
{
    public function forDepartments(array $departments): Collection
    {
        if (!$departments) {
            return collect();
        }

        $today = strtotime('today');
        $previousWeek = strtotime('-1 week +1 day', $today);
        $weekBounds = [
            date('Y-m-d', strtotime('last sunday midnight', $today)),
            date('Y-m-d', strtotime('next saturday +1 day', $today)),
            date('Y-m-d', strtotime('last sunday midnight', $previousWeek)),
            date('Y-m-d', strtotime('next saturday +1 day', $previousWeek)),
        ];

        return DB::table('hseissues')
            ->whereIn('department', $departments)
            ->groupBy('department')
            ->select('department')
            ->selectRaw('COUNT(*) AS total_records')
            ->selectRaw("SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) AS total_closed")
            ->selectRaw("SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) AS total_open")
            ->selectRaw("SUM(CASE WHEN status = 'open' AND duedate <= ? THEN 1 ELSE 0 END) AS total_due", [date('Y-m-d', $today)])
            ->selectRaw("SUM(CASE WHEN status = 'closed' AND closed <= duedate THEN 1 ELSE 0 END) AS closed_on_time")
            ->selectRaw("SUM(CASE WHEN status = 'closed' AND closed > duedate THEN 1 ELSE 0 END) AS closed_late")
            ->selectRaw("SUM(CASE WHEN status = 'closed' AND updated_at >= ? AND updated_at < ? THEN 1 ELSE 0 END) AS this_week", array_slice($weekBounds, 0, 2))
            ->selectRaw("SUM(CASE WHEN status = 'closed' AND updated_at >= ? AND updated_at < ? THEN 1 ELSE 0 END) AS last_week", array_slice($weekBounds, 2))
            ->selectRaw("SUM(CASE WHEN status = 'closed' AND year = ? AND SUBSTR(updated_at, 6, 2) = ? THEN 1 ELSE 0 END) AS this_month", [date('Y', $today), date('m', $today)])
            ->selectRaw("SUM(CASE WHEN status = 'closed' AND year = ? AND SUBSTR(updated_at, 6, 2) = ? THEN 1 ELSE 0 END) AS last_month", [date('Y', $today), date('m', strtotime('last month', $today))])
            ->get()
            ->keyBy('department');
    }
}
