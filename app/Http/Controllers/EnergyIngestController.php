<?php

namespace App\Http\Controllers;

use App\Services\{EnergyAccess, EnergyPerformance};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class EnergyIngestController extends Controller
{
    public function store(Request $request, EnergyAccess $access, EnergyPerformance $service)
    {
        $access->enabled();
        $token = $request->bearerToken();
        abort_unless($token && preg_match('/^[a-f0-9]{64}$/D', $token), 401, 'A valid device credential is required.');
        $device = DB::table('energy_devices')->where('token_hash', hash('sha256', $token))->whereNull('revoked_at')->first();
        abort_unless($device, 401, 'Device credential is invalid or revoked.');
        $enpi = DB::table('energy_enpis')->where('id', $device->enpi_id)->where('status', 'Active')->first();
        abort_unless($enpi, 403, 'The assigned EnPI is unavailable.');
        $data = $request->validate(['external_id' => 'required|string|max:100', 'unit' => 'required|string|max:30', 'period_start' => 'required|date_format:Y-m-d', 'period_end' => 'required|date_format:Y-m-d', 'energy' => 'required|numeric|min:0|max:999999999999', 'activity' => 'nullable|numeric|min:-999999999999|max:999999999999', 'quality' => 'required|in:Measured,Estimated', 'evidence' => 'required|string|max:500', 'notes' => 'nullable|string|max:4000']);
        if ($data['unit'] !== $enpi->energy_unit) {
            $service->fail('unit', 'The gateway unit must exactly match the configured EnPI. Convert and validate upstream.');
        }
        $device->external_id = $data['external_id'];
        return DB::transaction(function () use($enpi, $data, $service, $device) {
            $active = DB::table('energy_enpis')->where('id', $enpi->id)->lockForUpdate()->first();
            abort_unless($active && $active->status === 'Active', 403);
            $credential = DB::table('energy_devices')->where('id', $device->id)->lockForUpdate()->first();
            abort_unless($credential && !$credential->revoked_at, 401);
            $reading = $service->reading($enpi, $data, null, $device);
            DB::table('energy_devices')->where('id', $device->id)->update(['last_seen_at' => now(), 'updated_at' => now()]);
            return response()->json(['id' => $reading->id, 'status' => $reading->status, 'comparability' => $reading->comparability], 200)->header('Cache-Control', 'no-store');
        });
    }
}
