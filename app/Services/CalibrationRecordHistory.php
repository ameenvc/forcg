<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class CalibrationRecordHistory
{
    public function forInstrument(int $id): array
    {
        $history = collect();
        foreach (['Internal' => 'calibration_internal', 'External' => 'calibration_external'] as $type => $table) {
            $history = $history->concat(DB::table($table)->where('instrument_id', $id)
                ->select('Report_no', 'Dateofcal', 'Duedate', 'Status')
                ->distinct()->get()->filter(function ($entry) {
                    return $this->hasValue($entry->Dateofcal) || $this->hasValue($entry->Report_no) || $this->hasValue($entry->Status);
                })->map(function ($entry) use ($type) {
                    $entry->type = $type;
                    return $entry;
                }));
        }

        return [
            'history' => $history->sortByDesc('Dateofcal')->values(),
            'audit' => app(ModuleHistory::class)->forRecord('calibration', $id),
        ];
    }

    public function recordResult(Request $request, int $id, string $method, $reference, $date, $due): void
    {
        app(RecordClosure::class)->history($request, 'calibration', $id, 'calibration_result_recorded', [], [
            'Method' => $method,
            'Report or certificate' => $reference,
            'dateofcal' => $date,
            'Duedate' => $due,
        ]);
    }

    public function hasValue($value): bool
    {
        return !in_array(strtolower(trim((string) $value)), ['', '--', 'null', 'novalue', 'no value', '0000-00-00'], true);
    }
}
