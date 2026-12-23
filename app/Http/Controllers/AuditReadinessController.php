<?php

namespace App\Http\Controllers;

use App\ModenaDisable;
use App\Services\AuditModuleAccess;
use App\Services\AuditReadiness;
use App\Services\HomeNavigation;
use App\Services\StandardsRegister;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuditReadinessController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web,admin', 'mfa']);
    }

    public function index(StandardsRegister $standards)
    {
        $this->authorizeWorkspace();
        $assessments = $this->assessments()->orderByDesc('id')->paginate(25, ['id', 'title', 'updated_at']);

        $applicableStandards = $standards->choices()->filter(function ($standard) {
            return strcasecmp(trim($standard->name), 'Not certified') !== 0;
        });

        return view('user.audit.readiness.index', [
            'model' => ModenaDisable::first(),
            'assessments' => $assessments,
            'defaultStandards' => $applicableStandards->take(10)->pluck('id')->all(),
            'standards' => $applicableStandards,
        ]);
    }

    public function store(Request $request, StandardsRegister $standards, AuditReadiness $readiness)
    {
        $this->authorizeWorkspace();
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'scope' => 'nullable|string|max:2000',
            'standards' => 'required|array|min:1|max:10',
            'standards.*' => 'required|integer|distinct',
        ]);
        $selected = $standards->choices()->whereIn('id', $data['standards'])->filter(function ($standard) {
            return strcasecmp(trim($standard->name), 'Not certified') !== 0;
        });
        if ($selected->count() !== count($data['standards'])) {
            throw ValidationException::withMessages(['standards' => 'Choose available standards from the Standards Register.']);
        }

        $guard = auth('admin')->check() ? 'admin' : 'web';
        $id = DB::table('audit_readiness_assessments')->insertGetId([
            'owner_id' => auth($guard)->id(),
            'owner_guard' => $guard,
            'title' => $data['title'],
            'scope' => $data['scope'] ?? null,
            'checks' => json_encode($readiness->checks($selected, $standards), JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('audit.readiness.show', $id);
    }

    public function show(int $id, AuditReadiness $readiness)
    {
        $this->authorizeWorkspace();
        $assessment = $this->assessment($id);
        $checks = $this->checks($assessment, $readiness);

        $model = ModenaDisable::first();
        $availableModules = collect(app(HomeNavigation::class)->catalog())->keyBy('key');
        $sourceLinks = $readiness->sourceLinks($availableModules);
        $system = $this->systemEvidence($readiness, $checks, $model, $sourceLinks);

        return view('user.audit.readiness.show', [
            'model' => $model,
            'canSeeAuditEvidence' => $system['allowed'],
            'systemStatuses' => $system['statuses'],
            'moduleSuggestions' => $readiness->gapModules($checks),
            'availableModules' => $availableModules,
            'sourceLinks' => $sourceLinks,
            'assessment' => $assessment,
            'packedChecks' => true,
            'checks' => collect($checks)->groupBy('standard_id', true),
            'statuses' => AuditReadiness::STATUSES,
            'evidence' => $system['evidence'],
        ]);
    }

    public function update(Request $request, int $id, AuditReadiness $readiness)
    {
        $this->authorizeWorkspace();
        $assessment = $this->assessment($id);
        $checks = $this->checks($assessment, $readiness);
        if ($request->exists('checks_json')) {
            $payload = $request->validate(['checks_json'=>'required|string|max:5000000|json']);
            $request->request->remove('checks_json');
            $request->merge(['checks'=>json_decode($payload['checks_json'], true)]);
        }
        $data = $request->validate([
            'revision' => 'required|integer|min:1',
            'checks' => 'required|array|size:'.count($checks),
            'checks.*.status' => ['required', Rule::in(array_keys(AuditReadiness::STATUSES))],
            'checks.*.notes' => 'nullable|string|max:2000',
        ]);
        if (array_diff_key($checks, $data['checks'])) {
            throw ValidationException::withMessages(['checks' => 'Reload the assessment and try again.']);
        }

        foreach ($data['checks'] as $index => $answer) {
            $checks[$index]['status'] = $answer['status'];
            if (array_key_exists('notes', $answer)) {
                $checks[$index]['notes'] = trim((string) $answer['notes']);
            }
        }
        $saved = $this->assessments()->where('id', $id)->where('revision', $data['revision'])->update([
            'checks' => json_encode($checks, JSON_THROW_ON_ERROR),
            'revision' => DB::raw('revision + 1'),
            'updated_at' => now(),
        ]);
        abort_unless($saved === 1, 409, 'This assessment changed. Reload it before saving.');

        return redirect()->route('audit.readiness.show', $id)->with('readiness_saved', true);
    }

    public function systemStatus(int $id, AuditReadiness $readiness)
    {
        $this->authorizeWorkspace();
        $checks = $this->checks($this->assessment($id), $readiness);
        $modules = collect(app(HomeNavigation::class)->catalog())->keyBy('key');
        $system = $this->systemEvidence($readiness, $checks, ModenaDisable::first(), $readiness->sourceLinks($modules));

        return response()->json(['statuses' => $system['statuses']])->header('Cache-Control', 'private, no-store');
    }

    private function checks($assessment, AuditReadiness $readiness): array
    {
        return $readiness->expandLegacyChecks(json_decode($assessment->checks, true, 512, JSON_THROW_ON_ERROR));
    }

    private function systemEvidence(AuditReadiness $readiness, array $checks, $model, array $sourceLinks): array
    {
        $allowed = (int) ($model->auditmanagement ?? 0) === 1 && app(AuditModuleAccess::class)->browse();
        $evidence = $allowed
            ? $readiness->recentAuditEvidence(array_values(array_unique(array_column($checks, 'standard'))))
            : [];

        return ['allowed' => $allowed, 'evidence' => $evidence, 'statuses' => $readiness->systemAssessments($checks, $allowed, $evidence, $sourceLinks)];
    }

    public function legacyShow(int $id)
    {
        return redirect()->route('audit.readiness.show', $id);
    }

    private function authorizeWorkspace(): void
    {
        abort_unless(Schema::hasTable('audit_readiness_assessments'), 503, 'Audit readiness storage is not available.');
    }

    private function assessments()
    {
        return app(AuditReadiness::class)->visibleAssessments();
    }

    private function assessment(int $id)
    {
        $assessment = $this->assessments()->where('id', $id)->first();
        abort_unless($assessment, 404);

        return $assessment;
    }
}
