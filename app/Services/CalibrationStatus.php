<?php

namespace App\Services;

use App\CalibrationExternal;
use App\CalibrationInternal;
use App\Calibration_instrument;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CalibrationStatus
{
    public static function calculateDueDate(string $calibrationDate, ?string $frequency): ?string
    {
        $frequency = trim((string) $frequency);
        if ($frequency === '') return null;
        $timestamp = strtotime($calibrationDate.' + '.$frequency);
        if ($timestamp === false) return null;
        $due = date('Y-m-d', $timestamp);
        return $due > $calibrationDate ? $due : null;
    }

    public static function statusForDueDate(?string $due, Carbon $today): ?string
    {
        if (!$due) return null;
        if ($due < $today->toDateString()) return Calibration_instrument::EXPIRED_STATUS;
        return $due <= $today->copy()->addDays(30)->toDateString()
            ? Calibration_instrument::NEAR_TO_EXPIRED_STATUS : Calibration_instrument::CALIBRATED_STATUS;
    }

    public function classification(Calibration_instrument $instrument, Carbon $today): string
    {
        $saved = strtolower(trim((string) $instrument->Status));
        if (in_array($saved, ['obsolete', 'under calibration', 'not calibrated'], true)) {
            return ucwords($saved);
        }
        $date = \App\Helpers\Calibration\CalibrationDate::parse($this->dueDate($instrument));
        return self::statusForDueDate($date ? $date->format('Y-m-d') : null, $today) ?? 'No due date';
    }

    public function present(Calibration_instrument $instrument, Carbon $today): void
    {
        $instrument->Duedate = $this->dueDate($instrument);
        $classification = $this->classification($instrument, $today);
        if ($classification !== 'No due date') $instrument->Status = $classification;
    }

    public function refresh(): void
    {
        Calibration_instrument::where('Status', Calibration_instrument::CALIBRATED_STATUS)
            ->whereNull('Duedate')->whereNotNull('dateofcal')->chunkById(250, function ($instruments) {
                foreach ($instruments as $instrument) {
                    $due = $this->dueDate($instrument);
                    if (!$due) {
                        continue;
                    }
                    DB::transaction(function () use ($instrument, $due) {
                        $updated = Calibration_instrument::whereKey($instrument->id)->whereNull('Duedate')
                            ->where('Status', Calibration_instrument::CALIBRATED_STATUS)
                            ->where('dateofcal', $instrument->dateofcal)->where('Frequency', $instrument->Frequency)
                            ->update(['Duedate' => $due]);
                        if ($updated) {
                            CalibrationInternal::where('instrument_id', $instrument->id)->whereNull('Duedate')->update(['Duedate' => $due]);
                            CalibrationExternal::where('instrument_id', $instrument->id)->whereNull('Duedate')->update(['Duedate' => $due]);
                        }
                    });
                }
            });

        $today = today();
        $start = $today->toDateString();
        $soon = $today->copy()->addDays(30)->toDateString();
        foreach ([Calibration_instrument::class, CalibrationInternal::class, CalibrationExternal::class] as $model) {
            $eligible = $model::whereNotIn('Status', $this->fixedStatuses())->whereNotNull('Duedate');
            (clone $eligible)->where('Status', '!=', Calibration_instrument::EXPIRED_STATUS)
                ->where('Duedate', '<', $start)->update(['Status' => Calibration_instrument::EXPIRED_STATUS]);
            (clone $eligible)->where('Status', '!=', Calibration_instrument::NEAR_TO_EXPIRED_STATUS)
                ->whereBetween('Duedate', [$start, $soon])->update(['Status' => Calibration_instrument::NEAR_TO_EXPIRED_STATUS]);
            (clone $eligible)->where('Status', '!=', Calibration_instrument::CALIBRATED_STATUS)
                ->where('Duedate', '>', $soon)->update(['Status' => Calibration_instrument::CALIBRATED_STATUS]);
        }
    }

    private function dueDate(Calibration_instrument $instrument): ?string
    {
        if ($instrument->Duedate !== null || $instrument->Status !== Calibration_instrument::CALIBRATED_STATUS
            || !$instrument->dateofcal || !$instrument->Frequency) {
            return $instrument->Duedate;
        }
        return self::calculateDueDate($instrument->dateofcal, $instrument->Frequency);
    }

    private function fixedStatuses(): array
    {
        return [Calibration_instrument::UNDER_CALIBRATION_STATUS, 'Obsolete'];
    }
}
