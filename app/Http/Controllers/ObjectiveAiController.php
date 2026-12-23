<?php
namespace App\Http\Controllers;

use App\Services\ObjectiveAiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ObjectiveAiController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web,admin','mfa','throttle:10,1']);
    }

    public function assist(Request $request, ObjectiveAiService $service)
    {
        abort_unless(config('objective_ai.enabled'),404);
        $module=DB::table('modenadisable')->first();
        abort_unless($module && (int)($module->objectives ?? 0)===1,403);
        $rules=['action'=>'required|in:draft,review','concern'=>'required|string|min:3|max:4000','fields'=>'nullable|array'];
        $allowed=['objectives','description','baseline','otarget','unit','nature','tardate','methodology','resources','responsibility','frequency','department'];
        foreach ($allowed as $key) $rules['fields.'.$key]='nullable|string|max:4000';
        $context=$request->validate($rules);
        $context['fields']=array_intersect_key($context['fields']??[],array_flip($allowed));
        try {
            return response()->json($service->assist($context))->header('Cache-Control','no-store');
        } catch (\Exception $exception) {
            return response()->json(['message'=>'Objective assistance is temporarily unavailable. Please try again.'],502);
        }
    }
}
