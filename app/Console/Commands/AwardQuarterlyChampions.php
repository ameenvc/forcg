<?php

namespace App\Console\Commands;

use App\Services\QuarterlyChampionAwards;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AwardQuarterlyChampions extends Command
{
    protected $signature = 'champions:award-quarterly';
    protected $description = 'Grant quarterly Champion badges from verified work';

    public function handle(QuarterlyChampionAwards $awards): int
    {
        if (!Schema::hasTable('modenadisable') || !$awards->ready()) return 0;

        $flags = DB::table('modenadisable')->first();
        $total = $awards->grantAutomatic($flags);
        $today = today('Asia/Riyadh');
        if ($today->day === 1 && in_array($today->month, [1, 4, 7, 10], true)) {
            $previous = $today->copy()->subDay();
            $total += $awards->grantAutomatic($flags, $previous->year.'-Q'.$previous->quarter);
        }
        $this->info('Quarterly Champion awards granted: '.$total);

        return 0;
    }
}
