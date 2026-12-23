<?php

namespace App\Http\Controllers;

use App\Services\ModuleAiProvider;

use App\Services\RiskAiService;
use App\Services\RiskOrganizationKnowledge;
use Illuminate\Http\Request;

class RiskAiController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web,admin', 'mfa', 'throttle:10,1']);
    }

    public function ohsSupport(Request $request, RiskAiService $service, \App\Services\OhsRiskSignals $signals)
    {
        $user = $request->user();
        $modules = \Illuminate\Support\Facades\DB::table('modenadisable')->first();
        abort_unless((int) ($modules->ohsrisk ?? 0) === 1, 403);
        $gates = auth('admin')->check() ? collect(['enable-all']) : \Illuminate\Support\Facades\DB::table('user_gates')
            ->where('users_id', $user->id)->pluck('key');
        abort_unless($gates->intersect(['enable-all', 'hsr-all-pages'])->isNotEmpty(), 403);
        $data = $request->validate([
            'mode' => 'required|in:compare,task,photo,trend',
            'department' => 'required_if:mode,compare,trend|nullable|integer|exists:departments,id',
            'topic' => 'required_if:mode,compare,task|nullable|string|min:3|max:1000',
            'division' => 'nullable|integer|min:1',
            'area' => 'nullable|integer|min:1',
            'severity' => 'required_if:mode,compare|nullable|integer|between:1,4',
            'likelihood' => 'required_if:mode,compare|nullable|integer|between:1,4',
            'photo' => 'required_if:mode,photo|nullable|image|mimes:jpeg,png,webp|max:5120|dimensions:max_width=6000,max_height=6000',
        ]);

        if ($data['mode'] === 'compare') {
            return response()->json($signals->comparisons($data['department'], $data['topic'], $data['severity'], $data['likelihood']));
        }
        if ($data['mode'] === 'trend') {
            $sources = collect([
                'incident_reports' => ['incidentreport', 'incident-all-pages'],
                'nearmiss' => ['nearmiss', 'nearmiss-all-pages'],
                'hseissues' => ['hse', 'hse-all-pages'],
            ])->filter(function ($source, $table) use ($modules, $gates) {
                return (int) ($modules->{$source[0]} ?? 0) === 1
                    && ($gates->contains('enable-all') || $gates->contains($source[1]))
                    && \Illuminate\Support\Facades\Schema::hasTable($table);
            })->keys()->all();
            abort_unless($sources, 403);
            $division = $data['division'] ?? null;
            $area = $data['area'] ?? null;
            if ($division) {
                abort_unless(\App\Division::where('department_id', $data['department'])->whereKey($division)->exists(), 422);
            }
            if ($area) {
                abort_unless($division && \App\Area::where('division_id', $division)->whereKey($area)->exists(), 422);
            }
            return response()->json($signals->reportingTrend($data['department'], $division, $area, $sources));
        }

        abort_unless(config('risk_ai.enabled') && ModuleAiProvider::available('risk_ai'), 404);
        try {
            $photo = null;
            if ($data['mode'] === 'photo') {
                $image = \Intervention\Image\Facades\Image::make($request->file('photo')->getRealPath())
                    ->resize(1400, 1400, function ($constraint) {
                        $constraint->aspectRatio();
                        $constraint->upsize();
                    });
                $photo = 'data:image/jpeg;base64,'.base64_encode((string) $image->encode('jpg', 80));
            }
            $context = ['topic' => $data['topic'] ?? 'Walkthrough photo'];
            if ($data['mode'] === 'task' && !empty($data['department'])) {
                $context['historical_examples'] = $signals->taskExamples($data['department'], $data['topic']);
            }
            return response()->json($service->ohsDraft($context, $photo));
        } catch (\Throwable $exception) {
            return response()->json(['message' => 'Drafting is unavailable. Check the image or try again later.'], 503);
        }
    }

    public function illustrationSuggestions(Request $request, RiskAiService $service, \App\Services\AssessmentIllustrations $library)
    {
        abort_unless(config('risk_ai.enabled') && ModuleAiProvider::available('risk_ai'), 404);
        $input = $request->validate(['module' => 'required|in:risk,aspect', 'topic' => 'required|string|min:3|max:1000']);
        $environmental = $input['module'] === 'aspect';
        $flag = $environmental ? 'enviaspects' : 'ohsrisk';
        $gate = $environmental ? 'envi-all-pages' : 'hsr-all-pages';
        abort_unless((int) \Illuminate\Support\Facades\DB::table('modenadisable')->value($flag) === 1, 403);
        abort_unless(\Illuminate\Support\Facades\Gate::allows($gate) || \Illuminate\Support\Facades\Gate::allows('enable-all'), 403);
        $examples = $library->choices($input['module'])->pluck('name', 'code')->all();
        if (!$examples) {
            return response()->json(['codes' => []]);
        }

        try {
            return response()->json(['codes' => $service->illustrationSuggestions($input['topic'], $examples)])
                ->header('Cache-Control', 'private, no-store');
        } catch (\Throwable $exception) {
            return response()->json(['message' => 'Suggestions are temporarily unavailable.'], 503);
        }
    }

    public function assessmentDraft(Request $request, RiskAiService $service)
    {
        abort_unless(config('risk_ai.enabled') && ModuleAiProvider::available('risk_ai'), 404);
        $input = $request->validate([
            'module' => 'required|in:ohsrisk,enviaspects',
            'topic' => 'required|string|min:3|max:1000',
        ]);
        $modules = \Illuminate\Support\Facades\DB::table('modenadisable')->first();
        abort_unless((int) ($modules->{$input['module']} ?? 0) === 1, 403);
        $gate = $input['module'] === 'ohsrisk' ? 'hsr-all-pages' : 'envi-all-pages';
        abort_unless(auth('admin')->check() || \Illuminate\Support\Facades\DB::table('user_gates')
            ->where('users_id', $request->user()->id)->whereIn('key', [$gate, 'enable-all'])->exists(), 403);

        try {
            return response()->json($service->assessmentDraft($input));
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Drafting is unavailable. Try again or use an example.'], 503);
        }
    }

    public function draft(Request $request, RiskAiService $service, RiskOrganizationKnowledge $knowledge)
    {
        abort_unless(config('risk_ai.enabled'), 404);
        $context = $request->validate([
            'action' => 'nullable|in:suggest,draft,review,register_review',
            'total_matching' => 'required_if:action,register_review|integer|min:1|max:1000000',
            'risks' => 'required_if:action,register_review|array|min:1|max:50',
            'risks.*.id' => 'required|string|max:190',
            'risks.*.name' => 'required|string|max:190',
            'risks.*.rating' => 'nullable|in:High,Moderate,Low',
            'risks.*.group' => 'nullable|string|max:190',
            'risks.*.area' => 'nullable|string|max:190',
            'risks.*.response' => 'nullable|string|max:500',
            'risks.*.stage' => 'nullable|string|max:190',
            'risks.*.owner_assigned' => 'required|boolean',
            'selected_risk_name' => 'nullable|string|max:190',
            'concern' => 'required|string|min:3|max:10000',
            'risk_description' => 'nullable|string|max:10000',
            'risk_drivers' => 'nullable|string|max:10000',
            'risk_group' => 'nullable|string|max:190',
            'risk_area' => 'nullable|string|max:190',
            'risk_source' => 'nullable|string|max:190',
            'existing_controls' => 'nullable|string|max:10000',
            'impact' => 'nullable|integer|between:1,3|required_with:likelihood',
            'likelihood' => 'nullable|integer|between:1,3|required_with:impact',
        ]);
        // Organization context is resolved server-side; browser-supplied organization data is ignored.
        try {
            $organization = $knowledge->context($context);
            if ($organization) $context['organization'] = $organization;
            $action = $context['action'] ?? 'draft';
            if ($action === 'register_review') $result = $service->registerReview($context);
            elseif ($action === 'review') $result = $service->review($context);
            elseif ($action === 'suggest') $result = $service->suggestions($context);
            else $result = $service->draft($context);
            return response()->json($knowledge->complete($context, $result))->header('Cache-Control', 'no-store');
        } catch (\Exception $exception) {
            // Never return upstream responses or credentials to the browser.
            return response()->json(['message' => 'Risk assistance is temporarily unavailable. Please try again or contact your administrator.'], 502);
        }
    }

    public function hseActionDraft(Request $request, RiskAiService $service, int $id)
    {
        abort_unless(config('risk_ai.enabled') && ModuleAiProvider::available('risk_ai'), 404);
        abort_unless((int) \Illuminate\Support\Facades\DB::table('modenadisable')->value('hse') === 1, 403);
        $record = \App\HseIssue::query()->where('status', 'open')->where('category', '!=', 'Near Miss')->findOrFail($id);
        abort_unless(auth('admin')->check() || (
            \Illuminate\Support\Facades\Gate::any(['hse-all-pages', 'enable-all']) &&
            (\Illuminate\Support\Facades\Gate::allows('hse-observation-reviewer') ||
                in_array($request->user()->email, array_map('trim', explode(',', (string) $record->responsibility)), true))
        ), 403);

        try {
            $context = [];
            foreach (['observation', 'agreedaction', 'correction'] as $field) {
                $context[$field] = mb_substr(trim(strip_tags((string) $record->$field)), 0, 1800);
            }
            return response()->json($service->hseActionDraft($context))->header('Cache-Control', 'no-store');
        } catch (\RuntimeException $error) {
            return response()->json(['message' => 'AI suggestions are temporarily unavailable. You can still write the response manually.'], 502);
        }
    }

    public function safetyRegisterReview(Request $request, RiskAiService $service, string $module)
    {
        $label = $module === 'hseobservation' ? 'HSE Observation' : 'Near Miss';

        return $this->reviewRegisterSample($request, $service, $label);
    }

    public function workflowRegisterReview(Request $request, RiskAiService $service, string $module)
    {
        $modules = [
            'opportunity' => ['opportunity', 'opportunity-all-pages', 'Opportunity'],
            'corrective' => ['correctiveaction', 'corrective-all-pages', 'Corrective Action'],
            'complaint' => ['complaintmanagement', 'complaint-all-pages', 'Customer Complaint'],
            'incident' => ['incidentreport', 'incident-all-pages', 'Incident Management'],
            'emergency' => ['emergencyresponse', 'emergency-all-pages', 'Emergency Response'],
            'calibration' => ['calibration', 'calibration-all-pages', 'Calibration Management'],
        ];
        abort_unless(isset($modules[$module]), 404);
        [$flag, $gate, $label] = $modules[$module];
        abort_unless((int) \Illuminate\Support\Facades\DB::table('modenadisable')->value($flag) === 1, 403);
        abort_unless(auth('admin')->check() || \Illuminate\Support\Facades\DB::table('user_gates')
            ->where('users_id', $request->user()->id)->whereIn('key', [$gate, 'enable-all'])->exists(), 403);

        return $this->reviewRegisterSample($request, $service, $label);
    }

    private function reviewRegisterSample(Request $request, RiskAiService $service, string $label)
    {
        abort_unless(config('risk_ai.enabled'), 404);
        $context = $request->validate([
            'total_matching' => 'required|integer|min:1|max:1000000',
            'records' => 'required|array|min:1|max:50',
            'records.*.id' => 'required|string|max:190',
            'records.*.name' => 'nullable|string|max:190',
            'records.*.rating' => 'nullable|in:High,Moderate,Low',
            'records.*.stage' => 'nullable|string|max:190',
            'records.*.owner_assigned' => 'present|nullable|boolean',
        ]);
        if ($context['total_matching'] < count($context['records'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'total_matching' => 'The matching count must include every sampled record.',
            ]);
        }

        $context['records'] = array_map(function (array $record) {
            return \Illuminate\Support\Arr::only($record, ['id', 'name', 'rating', 'stage', 'owner_assigned']);
        }, $context['records']);
        $context['module'] = $label;

        try {
            return response()->json($service->sampleRegisterReview($context))->header('Cache-Control', 'no-store');
        } catch (\Exception $exception) {
            return response()->json(['message' => 'AI review is temporarily unavailable. Please try again or contact your administrator.'], 502);
        }
    }
}
