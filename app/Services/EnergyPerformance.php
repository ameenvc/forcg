<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\{DB, Validator};
use Illuminate\Validation\ValidationException;
class EnergyPerformance
{
    const UNITS = ['kWh', 'MWh', 'GJ', 'MJ', 'litre', 'm3', 'kg', 'tonne'];
    public function fail($field, $message)
    {
        throw ValidationException::withMessages([$field => $message]);
    }
    public function period(array $data, string $frequency) : void
    {
        $start = Carbon::parse($data['period_start'])->startOfDay();
        $end = Carbon::parse($data['period_end'])->startOfDay();
        $months = ['monthly' => 1, 'quarterly' => 3, 'yearly' => 12][$frequency];
        if ($start->day !== 1 || $frequency === 'quarterly' && !in_array($start->month, [1, 4, 7, 10], true) || $frequency === 'yearly' && $start->month !== 1 || !$end->equalTo($start->copy()->addMonthsNoOverflow($months)->subDay())) {
            $this->fail('period_start', 'Use a complete calendar ' . $frequency . ' reporting period.');
        }
        if ($end->greaterThanOrEqualTo(Carbon::today())) {
            $this->fail('period_end', 'Only completed reporting periods can be recorded.');
        }
    }
    public function compare($enpi, $baseline, array $data) : array
    {
        $result = ['baseline_id' => $baseline ? $baseline->id : null, 'baseline_method' => $baseline ? $baseline->method : null, 'expected_energy' => null, 'comparability' => 'No approved baseline', 'target_percent' => $enpi->target_percent, 'direction' => $enpi->direction];
        if (!$baseline) {
            return $result;
        }
        if ($baseline->method !== 'absolute' && (!isset($data['activity']) || $baseline->method === 'intensity' && (float) $data['activity'] <= 0)) {
            $result['comparability'] = 'Activity missing or zero';
            return $result;
        }
        $activity = (float) ($data['activity'] ?? 0);
        if ($baseline->method !== 'absolute' && ($baseline->activity_min !== null && $activity < (float) $baseline->activity_min || $baseline->activity_max !== null && $activity > (float) $baseline->activity_max)) {
            $result['comparability'] = 'Outside model range';
            return $result;
        }
        $expected = $baseline->method === 'absolute' ? (float) $baseline->coefficient : ($baseline->method === 'intensity' ? (float) $baseline->coefficient * $activity : (float) $baseline->intercept + (float) $baseline->coefficient * $activity);
        if (!is_finite($expected) || $expected < 1.0E-8 || $expected >= 10000000000000000) {
            $result['comparability'] = 'Invalid expected energy';
            return $result;
        }
        return array_replace($result, ['expected_energy' => round($expected, 8), 'comparability' => 'Comparable']);
    }
    public function reading($enpi, array $input, $actorId = null, $device = null)
    {
        $data = Validator::make($input, ['period_start' => 'required|date_format:Y-m-d', 'period_end' => 'required|date_format:Y-m-d|after_or_equal:period_start', 'energy' => 'required|numeric|min:0|max:999999999999', 'activity' => 'nullable|numeric|min:-999999999999|max:999999999999', 'quality' => 'required|in:Measured,Estimated', 'evidence' => 'required|string|max:500', 'notes' => 'nullable|string|max:4000'])->validate();
        foreach (['energy', 'activity'] as $field) {
            if (isset($data[$field])) {
                $data[$field] = round((float) $data[$field], 8);
            }
        }
        $this->period($data, $enpi->frequency);
        return DB::transaction(function () use($enpi, $data, $actorId, $device) {
            $locked = DB::table('energy_enpis')->where('id', $enpi->id)->lockForUpdate()->first();
            abort_unless($locked && $locked->status === 'Active', 422, 'This EnPI is archived.');
            if ($device) {
                $existing = DB::table('energy_readings')->where('device_id', $device->id)->where('external_id', $device->external_id)->first();
                if ($existing) {
                    foreach (['period_start', 'period_end', 'quality', 'evidence', 'notes'] as $field) {
                        if ((string) $existing->{$field} !== (string) ($data[$field] ?? '')) {
                            $this->fail('external_id', 'This event ID was already used for different data.');
                        }
                    }
                    foreach (['energy', 'activity'] as $field) {
                        if (($existing->{$field} === null) !== !isset($data[$field]) || isset($data[$field]) && (float) $existing->{$field} !== (float) $data[$field]) {
                            $this->fail('external_id', 'This event ID was already used for different data.');
                        }
                    }
                    return $existing;
                }
            }
            if (DB::table('energy_readings')->where('enpi_id', $enpi->id)->where('status', '!=', 'Voided')->where('period_start', '<=', $data['period_end'])->where('period_end', '>=', $data['period_start'])->exists()) {
                $this->fail('period_start', 'A reading already covers this reporting period.');
            }
            $baseline = DB::table('energy_baselines')->where('enpi_id', $enpi->id)->where('status', 'Approved')->where('effective_from', '<=', $data['period_start'])->orderByDesc('effective_from')->orderByDesc('id')->first();
            $id = DB::table('energy_readings')->insertGetId($data + $this->compare($locked, $baseline, $data) + ['enpi_id' => $enpi->id, 'created_by' => $actorId, 'created_guard' => $device ? 'device' : (app(EnergyAccess::class)->admin() ? 'admin' : 'user'), 'status' => 'Provisional', 'device_id' => $device ? $device->id : null, 'external_id' => $device ? $device->external_id : null, 'received_at' => $device ? now() : null, 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
            $this->event($enpi->id, 'reading', $id, 'Recorded', ['source' => $device ? 'gateway' : 'manual'], $device ? 'device' : null, $device ? $device->id : null);
            return DB::table('energy_readings')->find($id);
        });
    }
    public function indicator($reading) : array
    {
        if (($reading->baseline_method ?? null) === 'intensity') {
            return ['value' => $reading->activity > 0 ? (float) $reading->energy / (float) $reading->activity : null, 'kind' => 'intensity'];
        }
        if (($reading->baseline_method ?? null) === 'linear') {
            return ['value' => $reading->expected_energy > 0 ? (float) $reading->energy / (float) $reading->expected_energy : null, 'kind' => 'ratio'];
        }
        return ['value' => (float) $reading->energy, 'kind' => 'absolute'];
    }
    public function metrics($reading) : array
    {
        if ($reading->comparability !== 'Comparable' || !$reading->expected_energy) {
            return ['improvement' => null, 'variance' => null, 'target' => null, 'meets' => null];
        }
        $sign = $reading->direction === 'lower' ? 1 : -1;
        $expected = (float) $reading->expected_energy;
        $actual = (float) $reading->energy;
        $improvement = $sign * ($expected - $actual) / $expected * 100;
        $target = $expected * (1 - $sign * (float) $reading->target_percent / 100);
        return ['improvement' => $improvement, 'variance' => $actual - $expected, 'target' => $target, 'meets' => $improvement + 1.0E-7 >= (float) $reading->target_percent];
    }
    public function coverage($definitions, string $from, string $to) : array
    {
        $truncated = $definitions->count() > 500;
        $definitions = $definitions->take(500);
        $ids = $definitions->pluck('id');
        $starts = DB::table('energy_baselines')->whereIn('enpi_id', $ids)->where('status', 'Approved')->selectRaw('enpi_id, MIN(effective_from) AS starts')->groupBy('enpi_id')->get()->keyBy('enpi_id');
        $readings = DB::table('energy_readings')->whereIn('enpi_id', $ids)->where('status', '!=', 'Voided')->whereBetween('period_end', [$from, $to])->get(['enpi_id', 'period_start', 'status'])->groupBy('enpi_id');
        $rows = [];
        foreach ($definitions as $enpi) {
            $start = $starts[$enpi->id]->starts ?? null;
            $expected = 0;
            $recorded = 0;
            $verified = 0;
            $missing = [];
            if ($start) {
                $cursor = Carbon::parse(max($start, substr($from, 0, 7) . '-01'))->startOfMonth();
                $months = ['monthly' => 1, 'quarterly' => 3, 'yearly' => 12][$enpi->frequency];
                if ($enpi->frequency === 'quarterly') {
                    $cursor->firstOfQuarter();
                }
                if ($enpi->frequency === 'yearly') {
                    $cursor->startOfYear();
                }
                $periods = ($readings[$enpi->id] ?? collect())->keyBy('period_start');
                while ($cursor->toDateString() <= $to) {
                    $end = $cursor->copy()->addMonthsNoOverflow($months)->subDay();
                    $date = $cursor->toDateString();
                    if ($date >= $start && $end->toDateString() >= $from && $end->toDateString() <= $to && $end->lessThan(Carbon::today())) {
                        $expected++;
                        $reading = $periods[$date] ?? null;
                        if ($reading) {
                            $recorded++;
                            if ($reading->status === 'Verified') {
                                $verified++;
                            }
                        } else {
                            $missing[] = $date;
                        }
                    }
                    $cursor->addMonthsNoOverflow($months);
                }
            }
            $rows[] = ['id' => $enpi->id, 'name' => $enpi->name, 'expected' => $expected, 'recorded' => $recorded, 'verified' => $verified, 'missing' => $missing, 'baseline' => (bool) $start];
        }
        return ['rows' => $rows, 'truncated' => $truncated];
    }
    public function dashboard() : ?array
    {
        $a = app(EnergyAccess::class);
        if (!$a->has('energy-all-pages') || !\Illuminate\Support\Facades\Schema::hasColumn('modenadisable', 'energyperformance') || !(int) DB::table('modenadisable')->value('energyperformance') || !\Illuminate\Support\Facades\Schema::hasTable('energy_enpis')) {
            return null;
        }
        $enpis = $a->scope(DB::table('energy_enpis'))->where('status', 'Active');
        $ids = (clone $enpis)->select('id');
        return ['enpis' => (clone $enpis)->count(), 'due' => (clone $enpis)->where('next_review_date', '<=', now()->toDateString())->count(), 'decisions' => DB::table('energy_baselines')->whereIn('enpi_id', clone $ids)->whereIn('status', ['Review Pending', 'Reviewed'])->count(), 'provisional' => DB::table('energy_readings')->whereIn('enpi_id', clone $ids)->where('status', 'Provisional')->count()];
    }
    public function event($enpiId, $type, $id, $action, array $details = [], $actorType = null, $actorId = null) : void
    {
        $access = app(EnergyAccess::class);
        DB::table('energy_events')->insert(['enpi_id' => $enpiId, 'subject_type' => $type, 'subject_id' => $id, 'action' => $action, 'actor_type' => $actorType ?? ($access->admin() ? 'admin' : 'user'), 'actor_id' => $actorId ?? $access->id(), 'details' => json_encode($details), 'created_at' => now()]);
    }
}
