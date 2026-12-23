<?php

namespace App\Console\Commands;

use App\Services\CalibrationStatus;
use Illuminate\Console\Command;

class CalibrationStatusUpdate extends Command
{
    protected $signature = 'calibrationstatusupdate:daily';
    protected $description = 'Refresh due dates and statuses for calibration records';

    public function handle(CalibrationStatus $status): int
    {
        if (isModuleEnabled('calibration')) {
            $status->refresh();
        }

        return 0;
    }
}
