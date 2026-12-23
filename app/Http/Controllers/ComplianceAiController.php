<?php
namespace App\Http\Controllers;

use App\Services\ComplianceAiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ComplianceAiController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web,admin','mfa','throttle:6,1']);
    }

    public function discover(Request $request, ComplianceAiService $service)
    {
        abort_unless(config('compliance_ai.enabled'),404);
        $module=DB::table('modenadisable')->first();
        abort_unless($module && (int)($module->compliance??0)===1,403);
        $context=$request->validate([
            'country'=>'required|string|min:2|max:100',
            'region'=>'nullable|string|max:190',
            'industry'=>'required|string|min:2|max:190',
            'activities'=>'required|string|min:5|max:2000',
        ]);
        if (!config('compliance_ai.key')) return response()->json(['message'=>'Legal research is not configured. Ask your administrator to enable the AI provider.'],503);
        try {
            return response()->json($service->discover($context))->header('Cache-Control','private, no-store');
        } catch (\Exception $exception) {
            return response()->json(['message'=>'Legal research is temporarily unavailable. Your form has not changed. Please try again.'],502);
        }
    }
}
