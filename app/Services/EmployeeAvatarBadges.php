<?php

namespace App\Services;

use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EmployeeAvatarBadges
{
    private const LABELS = [
        'champion' => ['CG Champion', 'fa-award'],
    ];

    private $available;
    private $visible;
    private $awards;

    public function syncChampion(User $employee, ?array $champion): void
    {
        // The fifth newest distinct record determines when the 90-day minimum expires.
        $date = $champion['records'][ChampionEvidence::MIN_RECORDS - 1]['date'] ?? null;
        $validUntil = $date ? Carbon::parse($date, 'Asia/Riyadh')->addDays(ChampionEvidence::DAYS - 1)->toDateString() : null;
        $this->sync($employee, 'champion', $validUntil !== null, $validUntil);
    }

    public function forEmployee(int $id): array
    {
        if (!auth()->check() || $id < 1) return [];

        if ($this->awards === null) {
            $awardService = app(QuarterlyChampionAwards::class);
            $this->awards = $awardService->ready()
                ? DB::table('quarterly_champion_awards as awards')
                    ->join('users', 'users.id', '=', 'awards.user_id')
                    ->where('users.approved', true)->whereNull('users.deleted_at')
                    ->whereNotNull('confirmed_at')->orderByDesc('awards.confirmed_at')
                    ->get(['awards.user_id', 'awards.category', 'awards.period'])->groupBy('user_id')
                : collect();
        }
        if ($this->available() && $this->visible === null) {
            $this->visible = DB::table('employee_avatar_badges')
                ->join('users', 'users.id', '=', 'employee_avatar_badges.user_id')
                ->where('users.approved', true)->whereNull('users.deleted_at')
                ->whereIn('badge', array_keys(self::LABELS))
                ->where(fn ($query) => $query->whereNull('valid_until')
                    ->orWhere('valid_until', '>=', today('Asia/Riyadh')->toDateString()))
                ->get(['employee_avatar_badges.user_id', 'badge'])->groupBy('user_id');
        }

        $earned = isset($this->visible[$id]) ? $this->visible[$id]->pluck('badge')->all() : [];

        $result = array_intersect_key(self::LABELS, array_flip($earned));
        $awards = collect($this->awards[$id] ?? [])->filter(function ($award) {
            return isset(QuarterlyChampionAwards::TITLES[$award->category]);
        });
        $current = $awards->firstWhere('period', app(QuarterlyChampionAwards::class)->period());
        if (app(QuarterlyChampionAwards::class)->ready()) unset($result['champion']);
        $primary = $current ?? (isset($result['champion']) ? null : $awards->first());
        foreach (array_filter([$primary]) as $award) {
            $title = QuarterlyChampionAwards::TITLES[$award->category] ?? null;
            if ($title) {
                $icon = ['overall' => 'fa-award', 'safety' => 'fa-hard-hat', 'environment' => 'fa-leaf', 'quality' => 'fa-check-circle'][$award->category];
                $result[$award->category] = [$title.' · '.$award->period, $icon];
            }
        }

        return $result;
    }

    private function available(): bool
    {
        return $this->available ?? ($this->available = Schema::hasTable('employee_avatar_badges'));
    }

    private function sync(User $employee, string $badge, bool $earned, ?string $validUntil = null): void
    {
        if (!$employee->approved || !$this->available()) return;

        $key = ['user_id' => $employee->id, 'badge' => $badge];
        $table = DB::table('employee_avatar_badges');
        if ($earned) {
            $table->insertOrIgnore($key + ['valid_until' => $validUntil]);
            if ($validUntil !== null) {
                DB::table('employee_avatar_badges')->where($key)
                    ->where(fn ($query) => $query->whereNull('valid_until')->orWhere('valid_until', '<>', $validUntil))
                    ->update(['valid_until' => $validUntil]);
            }
        } else {
            $table->where($key)->delete();
        }
        $this->visible = null;
    }
}
