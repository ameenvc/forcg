<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Tenancy\TenantModules;
use App\Tenancy\PlatformAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PlanModuleController extends Controller
{
    public function index()
    {
        return view('saas.module-defaults');
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'plan' => ['required', Rule::in(config('tenancy.plans'))],
            'modules' => 'sometimes|array',
            'modules.*' => ['string', 'distinct', Rule::in(TenantModules::keys())],
        ]);
        $modules = TenantModules::normalize($data['modules'] ?? []);
        DB::connection(config('tenancy.central_connection'))->transaction(function () use ($data, $modules) {
            DB::connection(config('tenancy.central_connection'))->table('saas_plan_modules')->updateOrInsert(
                ['plan' => $data['plan']], ['modules' => json_encode($modules), 'updated_at' => now(), 'created_at' => now()]
            );
            PlatformAccess::audit('plan_modules_updated', null, ['plan' => $data['plan'], 'modules' => $modules]);
        });
        return back()->with('status', 'Plan defaults saved. Existing tenants keep their current modules.');
    }
}
