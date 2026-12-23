<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ContextReview
{
    public const TABLES = ['issues' => 'context_issues', 'requirements' => 'context_partiesreqs'];
    public const OUTCOMES = ['Current' => 'Current', 'Follow-up required' => 'Follow-up required'];
    public const WINDOWS = ['overdue' => 'Overdue', 'due-soon' => 'Due within 30 days', 'unscheduled' => 'Unscheduled', 'scheduled' => 'Scheduled later'];

    public function ready(): bool
    {
        return Schema::hasTable('context_record_reviews');
    }

    public function history(string $kind, array $ids)
    {
        if (!$ids || !$this->ready()) {
            return collect();
        }

        return DB::table('context_record_reviews')->where('record_type', $kind)
            ->whereIn('record_id', $ids)->orderByDesc('id')->get()->groupBy('record_id');
    }

    public function filter($query, string $window, string $column): void
    {
        $today = Carbon::today('Asia/Riyadh');
        if ($window === 'overdue') {
            $query->where($column, '<', $today->toDateString());
        } elseif ($window === 'due-soon') {
            $query->whereBetween($column, [$today->toDateString(), $today->copy()->addDays(30)->toDateString()]);
        } elseif ($window === 'scheduled') {
            $query->where($column, '>', $today->copy()->addDays(30)->toDateString());
        } else {
            $query->whereNull($column);
        }
    }

    public function schedule($date): array
    {
        if (!$date) {
            return ['Unscheduled', 'neutral'];
        }
        $today = Carbon::today('Asia/Riyadh');
        if ($date < $today->toDateString()) {
            return ['Overdue', 'danger'];
        }
        if ($date <= $today->copy()->addDays(30)->toDateString()) {
            return ['Due within 30 days', 'warning'];
        }

        return ['Scheduled later', 'active'];
    }
}
