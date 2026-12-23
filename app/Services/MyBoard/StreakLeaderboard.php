<?php

namespace App\Services\MyBoard;

use App\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class StreakLeaderboard
{
    public function refresh(MyBoardService $board): void
    {
        $flags = DB::table('modenadisable')->first();
        $modules = array_keys(array_filter(config('my_board.modules', []), function ($module, $key) use ($flags) {
            if (in_array($key, ['energyperformance', 'change_log'], true)) {
                return (int) ($flags->$key ?? 0) === 1;
            }
            return !isset($flags->$key) || (bool) $flags->$key;
        }, ARRAY_FILTER_USE_BOTH));

        $leaders = [];
        User::where('approved', true)->chunkById(100, function ($employees) use ($board, $modules, &$leaders) {
            foreach ($employees as $employee) {
                $current = $board->streakForRanking($employee, $modules);
                if ($current < 1) continue;

                $leaders[] = ['id' => $employee->id, 'current' => $current];
                usort($leaders, function ($a, $b) {
                    return ($b['current'] <=> $a['current']) ?: ($a['id'] <=> $b['id']);
                });
                $leaders = array_slice($leaders, 0, 5);
            }
        });
        Cache::put($this->cacheKey(), $leaders, now()->addHours(26));
    }

    public function leaders(): ?array
    {
        $leaders = Cache::get($this->cacheKey());
        if ($leaders === null || $leaders === []) return $leaders;

        $employees = User::where('approved', true)->whereIn('id', array_column($leaders, 'id'))->get()->keyBy('id');
        return collect($leaders)->filter(function ($leader) use ($employees) {
            return $employees->has($leader['id']);
        })->map(function ($leader) use ($employees) {
            return ['person' => $employees[$leader['id']], 'current' => $leader['current']];
        })->values()->all();
    }

    private function cacheKey(): string
    {
        return 'on-time-streak-leaders:'.hash('sha256', config('app.url').'|'.DB::connection()->getDatabaseName());
    }
}
