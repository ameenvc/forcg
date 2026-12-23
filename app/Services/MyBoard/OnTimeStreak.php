<?php

namespace App\Services\MyBoard;

class OnTimeStreak
{
    public const TARGET = 5;

    public function summarize(array $completions, string $today): array
    {
        $days = [];
        foreach ($completions as $completion) {
            $finished = $completion['completed_at'] ?? null;
            $due = $completion['due'] ?? null;
            if (($completion['kind'] ?? null) !== 'action' || !$finished || !$due || $finished > $today) {
                continue;
            }

            $days[$finished][] = $finished <= $due;
        }

        ksort($days);
        $current = 0;
        $best = 0;
        $earnedOn = null;
        foreach ($days as $date => $results) {
            // Many legacy records have only a completion date, so a mixed day breaks the streak.
            $current = in_array(false, $results, true) ? 0 : $current + count($results);
            $best = max($best, $current);
            if ($current >= self::TARGET && $earnedOn === null) $earnedOn = $date;
        }

        return ['current' => $current, 'best' => $best, 'target' => self::TARGET, 'earned' => $earnedOn !== null, 'earned_on' => $earnedOn];
    }
}
