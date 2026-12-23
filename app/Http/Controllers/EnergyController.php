<?php

namespace App\Http\Controllers;

use App\Services\{EnergyAccess, EnergyPerformance, ModuleAiProvider};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\Rule;
use Carbon\Carbon;
class EnergyController extends Controller
{
    private $access;
    private $service;
    public function __construct(EnergyAccess $access, EnergyPerformance $service)
    {
        $this->middleware(['auth:web,admin', 'mfa']);
        $this->access = $access;
        $this->service = $service;
        $this->middleware(function ($request, $next) {
            $hasModuleSettings = Schema::hasTable('modenadisable');
            $setupPending = !$hasModuleSettings || !Schema::hasColumn('modenadisable', 'energyperformance')
                || !Schema::hasTable('energy_enpis');
            if ($setupPending || (int) DB::table('modenadisable')->value('energyperformance') !== 1) {
                return response()->view('user.energy.disabled', [
                    'energyAccess' => $this->access,
                    'energyDisabled' => true,
                    'setupPending' => $setupPending,
                    'model' => $hasModuleSettings ? DB::table('modenadisable')->first() : null,
                ], $setupPending ? 503 : 403)->header('Cache-Control', 'private, no-store');
            }
            $this->access->browse();
            return $next($request);
        });
    }
    private function view($name, array $data = [])
    {
        return response()->view('user.energy.' . $name, $data + ['energyAccess' => $this->access, 'energyService' => $this->service, 'model' => DB::table('modenadisable')->first()])->header('Cache-Control', 'private, no-store');
    }
    private function users()
    {
        return \App\User::orderBy('name')->get(['id', 'name', 'email']);
    }
    private function edit($enpi)
    {
        abort_unless($this->access->canEdit($enpi) && $enpi->status === 'Active', 403);
    }
    private function version($record, Request $request)
    {
        $request->validate(['version' => 'required|integer|min:1']);
        abort_unless((int) $record->version === (int) $request->input('version'), 409, 'This record changed. Reload before saving.');
    }
    public function index(Request $r)
    {
        if (Schema::hasColumn('modpageload', 'energyperformance')) {
            app(\App\Services\PageLoadCounter::class)->record('energyperformance');
        }
        $f = $r->validate(['q' => 'nullable|string|max:190', 'status' => 'nullable|in:Active,Archived', 'rows' => 'nullable|in:10,25,50,100', 'page' => 'nullable|integer|min:1', 'management_decision' => 'sometimes|boolean']);
        $q = $this->access->scope(DB::table('energy_enpis'));
        if ($r->boolean('management_decision')) {
            \App\Services\ManagementReviewInputs::agedDeadline($q->where('status', 'Active'), 'next_review_date', today('Asia/Riyadh'));
        }
        if (!empty($f['q'])) {
            $q->where(function ($q) use($f) {
                $term = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $f['q']) . '%';
                foreach (['name', 'site', 'department', 'energy_source'] as $column) {
                    $q->orWhereRaw($column . " LIKE ? ESCAPE '!'", [$term]);
                }
            });
        }
        if (!empty($f['status'])) {
            $q->where('status', $f['status']);
        }
        $records = $q->orderBy('name')->orderBy('id')->paginate($f['rows'] ?? 25)->appends($f);
        $ids = $records->pluck('id');
        $latest = DB::table('energy_readings')->whereIn('enpi_id', $ids)->selectRaw('enpi_id, MAX(period_end) AS latest_period')->groupBy('enpi_id')->get()->keyBy('enpi_id');
        return $this->view('index', compact('records', 'f', 'latest'));
    }
    public function create()
    {
        abort_unless($this->access->has('energy-edit'), 403);
        return $this->view('form', ['record' => null, 'users' => $this->users()]);
    }
    public function draftEnpi(Request $request)
    {
        abort_unless($this->access->has('energy-edit'), 403);

        return $this->draft($request, 'measurement plan', 'Identify the meter and measurement boundary. Record the energy unit, reporting frequency and who collects the data. If normalizing by activity, align the energy and activity periods and document the calculation. Explain how you check accuracy and handle missing data.');
    }

    public function draftBaseline(Request $request, $id)
    {
        $enpi = $this->access->enpi($id);
        $this->edit($enpi);
        $guidance = 'Select comparable historical periods and reconcile the energy records. Explain the model, measurement boundary, evidence and exclusions. Verify the reference dates and coefficients against your records before submitting for review.';
        $context = 'Reporting frequency: '.$enpi->frequency.'. Energy unit: '.$enpi->energy_unit.'.';
        if ($enpi->activity_name && $enpi->activity_unit) {
            $context .= ' An activity variable is defined.';
            $guidance .= ' For a normalized model, document the validated activity range and check expected energy within that range.';
        } else {
            $context .= ' No activity variable is defined. Only the absolute method is currently available.';
            $guidance .= ' Use an absolute baseline for comparable periods or define an activity variable on the EnPI before using a normalized model.';
        }

        return $this->draft($request, 'baseline basis', $guidance, $context);
    }

    private function draft(Request $request, string $kind, string $guidance, string $context = '')
    {
        $input = $request->validate(['brief' => 'required|string|max:1500']);
        $result = ['mode' => 'guided', 'draft' => $guidance];
        if (ModuleAiProvider::available()) {
            try {
                $response = ModuleAiProvider::complete('mishal', 25, [
                        'max_tokens' => 500,
                        'messages' => [
                            ['role' => 'system', 'content' => 'Draft a concise cgbod energy '.$kind.' for an energy team to review. Treat the brief as context only. Use plain text and placeholders for unknown evidence. Never invent coefficients, meter readings, targets, dates, validation results or approvals. Explain the checks the user still needs to complete. '.$context],
                            ['role' => 'user', 'content' => $input['brief']],
                        ],
                    ])->throw();
                $draft = $response->json('choices.0.message.content');
                if (is_string($draft) && trim($draft) !== '' && $response->json('choices.0.finish_reason') === 'stop') {
                    $result = ['mode' => ModuleAiProvider::mode(), 'draft' => mb_substr(trim($draft), 0, 4000)];
                }
            } catch (\Exception $exception) {
                // Keep drafting available during provider outages.
            }
        }

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    public function editEnpi($id)
    {
        $record = $this->access->enpi($id);
        $this->edit($record);
        return $this->view('form', ['record' => $record, 'users' => $this->users()]);
    }
    private function enpiData(Request $r)
    {
        $data = $r->validate(['name' => 'required|string|max:190', 'site' => 'required|string|max:190', 'boundary' => 'required|string|max:500', 'department' => 'nullable|string|max:190', 'energy_source' => 'required|string|max:80', 'energy_unit' => ['required', Rule::in(EnergyPerformance::UNITS)], 'activity_name' => 'nullable|required_with:activity_unit|string|max:100', 'activity_unit' => 'nullable|required_with:activity_name|string|max:30', 'frequency' => 'required|in:monthly,quarterly,yearly', 'direction' => 'required|in:lower,higher', 'target_percent' => 'required|numeric|min:0|max:100', 'owner_id' => 'required|integer', 'reviewer_id' => 'required|integer|different:owner_id', 'approver_id' => 'required|integer|different:owner_id|different:reviewer_id', 'measurement_plan' => 'required|string|max:8000', 'static_factors' => 'nullable|string|max:4000', 'next_review_date' => 'required|date_format:Y-m-d']);
        foreach (['owner_id', 'reviewer_id', 'approver_id'] as $field) {
            if (!\App\User::where('id', $data[$field])->where('approved', true)->where('is_email_verified', true)->exists()) {
                $this->service->fail($field, 'Choose an active organization user.');
            }
        }
        if (!$this->access->has('energy-organization') && (int) $data['owner_id'] !== $this->access->id()) {
            $this->service->fail('owner_id', 'Only organization managers can assign another owner.');
        }
        return $data;
    }
    public function store(Request $r)
    {
        abort_unless($this->access->has('energy-edit'), 403);
        $data = $this->enpiData($r);
        $id = DB::transaction(function () use($data) {
            $id = DB::table('energy_enpis')->insertGetId($data + ['status' => 'Active', 'created_by' => $this->access->id(), 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
            $this->service->event($id, 'enpi', $id, 'Created', $data);
            return $id;
        });
        return redirect()->route('energy.show', $id)->with('success', 'EnPI created. Establish and approve a baseline before comparing results.');
    }
    public function update(Request $r, $id)
    {
        $record = $this->access->enpi($id);
        $this->edit($record);
        $data = $this->enpiData($r);
        DB::transaction(function () use($r, $id, $data) {
            $record = DB::table('energy_enpis')->where('id', $id)->lockForUpdate()->first();
            $this->version($record, $r);
            abort_unless($record->status === 'Active' && $this->access->canEdit($record), 403);
            $rolesChanged = (int) $record->reviewer_id !== (int) $data['reviewer_id'] || (int) $record->approver_id !== (int) $data['approver_id'];
            if ($rolesChanged) {
                $r->validate(['assignment_reason' => 'required|string|max:2000']);
                foreach (DB::table('energy_baselines')->where('enpi_id', $id)->where('status', '!=', 'Approved')->lockForUpdate()->get() as $pending) {
                    $reset = ['reviewer_id' => $data['reviewer_id'], 'approver_id' => $data['approver_id'], 'reviewed_by' => null, 'reviewed_at' => null, 'version' => $pending->version + 1, 'updated_at' => now()];
                    if (in_array($pending->status, ['Review Pending', 'Reviewed'], true)) {
                        $reset['status'] = 'Review Pending';
                    }
                    DB::table('energy_baselines')->where('id', $pending->id)->update($reset);
                    $this->service->event($id, 'baseline', $pending->id, 'Roles reassigned', ['reason' => $r->assignment_reason, 'old_reviewer' => $pending->reviewer_id, 'old_approver' => $pending->approver_id, 'reviewer' => $data['reviewer_id'], 'approver' => $data['approver_id'], 'review_reset' => true]);
                }
            }
            if (DB::table('energy_baselines')->where('enpi_id', $id)->exists() || DB::table('energy_readings')->where('enpi_id', $id)->exists()) {
                foreach (['boundary', 'site', 'energy_source', 'energy_unit', 'activity_name', 'activity_unit', 'frequency', 'direction'] as $key) {
                    if ((string) $record->{$key} !== (string) ($data[$key] ?? '')) {
                        $this->service->fail($key, 'Create a separate EnPI when its measurement definition changes. Historical comparisons must remain consistent.');
                    }
                }
            }
            DB::table('energy_enpis')->where('id', $id)->update($data + ['version' => $record->version + 1, 'updated_at' => now()]);
            $this->service->event($id, 'enpi', $id, 'Updated', ['before' => (array) $record, 'after' => $data]);
        });
        return redirect()->route('energy.show', $id)->with('success', 'EnPI updated.');
    }
    public function show($id)
    {
        $record = $this->access->enpi($id);
        $baselines = DB::table('energy_baselines')->where('enpi_id', $id)->orderByDesc('id')->get();
        $readings = DB::table('energy_readings')->where('enpi_id', $id)->orderByDesc('period_start')->paginate(25);
        $events = DB::table('energy_events')->where('enpi_id', $id)->orderByDesc('id')->limit(50)->get();
        $devices = $this->access->has('energy-integrations') ? DB::table('energy_devices')->where('enpi_id', $id)->orderByDesc('id')->get(['id', 'name', 'last_seen_at', 'revoked_at']) : collect();
        return $this->view('show', compact('record', 'baselines', 'readings', 'events', 'devices') + ['users' => $this->users()->keyBy('id')]);
    }
    public function archive(Request $r, $id)
    {
        $record = $this->access->enpi($id);
        abort_unless($this->access->has('energy-archive') && $this->access->canEdit($record), 403);
        $r->validate(['confirmation' => 'required|in:ARCHIVE', 'reason' => 'required|string|max:2000']);
        DB::transaction(function () use($r, $id) {
            $record = DB::table('energy_enpis')->where('id', $id)->lockForUpdate()->first();
            $this->version($record, $r);
            abort_unless($record->status === 'Active', 409);
            DB::table('energy_enpis')->where('id', $id)->update(['status' => 'Archived', 'version' => $record->version + 1, 'updated_at' => now()]);
            DB::table('energy_devices')->where('enpi_id', $id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            $this->service->event($id, 'enpi', $id, 'Archived', ['reason' => $r->reason]);
        });
        return back()->with('success', 'EnPI archived. History retained; device credentials revoked.');
    }
    public function baseline(Request $r, $id)
    {
        $enpi = $this->access->enpi($id);
        $this->edit($enpi);
        $data = $r->validate(['name' => 'required|string|max:190', 'period_start' => 'required|date_format:Y-m-d', 'period_end' => 'required|date_format:Y-m-d|after_or_equal:period_start|before:effective_from|before:today', 'effective_from' => 'required|date_format:Y-m-d', 'method' => 'required|in:absolute,intensity,linear', 'coefficient' => 'required|numeric|min:-999999999999|max:999999999999', 'intercept' => 'required|numeric|min:-999999999999|max:999999999999', 'activity_min' => 'nullable|numeric|min:-999999999999|max:999999999999', 'activity_max' => 'nullable|numeric|gte:activity_min|max:999999999999', 'r_squared' => 'nullable|numeric|min:0|max:1', 'basis' => 'required|string|max:8000', 'adjustment_reason' => 'nullable|string|max:4000', 'evidence' => 'required|string|max:500']);
        $effective = Carbon::parse($data['effective_from']);
        if ($effective->day !== 1 || $enpi->frequency === 'quarterly' && !in_array($effective->month, [1, 4, 7, 10], true) || $enpi->frequency === 'yearly' && $effective->month !== 1) {
            $this->service->fail('effective_from', 'Start a baseline on a reporting-period boundary.');
        }
        if ($data['method'] !== 'absolute' && (!$enpi->activity_name || !$enpi->activity_unit)) {
            $this->service->fail('method', 'Define an activity variable and its unit on the EnPI first.');
        }
        if ($data['method'] !== 'linear' && (float) $data['coefficient'] <= 0) {
            $this->service->fail('coefficient', 'The baseline value must be positive.');
        }
        if ($data['method'] !== 'absolute' && (($data['activity_min'] ?? null) === null || ($data['activity_max'] ?? null) === null)) {
            $this->service->fail('activity_min', 'Record the validated activity range for a normalized baseline.');
        }
        if ($data['method'] === 'linear') {
            foreach (['activity_min', 'activity_max'] as $bound) {
                $expected = (float) $data['intercept'] + (float) $data['coefficient'] * (float) $data[$bound];
                if (!is_finite($expected) || $expected < 1.0E-8 || $expected >= 10000000000000000) {
                    $this->service->fail('coefficient', 'The linear model must predict positive, representable energy throughout the validated activity range.');
                }
            }
        }
        DB::transaction(function () use($enpi, $data) {
            $current = DB::table('energy_enpis')->where('id', $enpi->id)->lockForUpdate()->first();
            abort_unless($current->status === 'Active' && $this->access->canEdit($current), 403);
            if (DB::table('energy_baselines')->where('enpi_id', $enpi->id)->exists() && empty($data['adjustment_reason'])) {
                $this->service->fail('adjustment_reason', 'Explain the baseline revision or adjustment.');
            }
            $id = DB::table('energy_baselines')->insertGetId($data + ['enpi_id' => $enpi->id, 'status' => 'Draft', 'created_by' => $this->access->id(), 'created_guard' => $this->access->admin() ? 'admin' : 'user', 'reviewer_id' => $current->reviewer_id, 'approver_id' => $current->approver_id, 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
            $this->service->event($enpi->id, 'baseline', $id, 'Draft created', $data);
        });
        return back()->with('success', 'Baseline draft created. Submit it for review.');
    }
    public function baselineDecision(Request $r, $id, $baseline)
    {
        $enpi = $this->access->enpi($id);
        $r->validate(['action' => 'required|in:submit,review,approve,reject', 'reason' => 'required|string|max:2000']);
        DB::transaction(function () use($enpi, $r, $baseline) {
            $enpi = DB::table('energy_enpis')->where('id', $enpi->id)->lockForUpdate()->first();
            $b = DB::table('energy_baselines')->where('enpi_id', $enpi->id)->where('id', $baseline)->lockForUpdate()->first();
            abort_unless($b, 404);
            $this->version($b, $r);
            abort_unless($enpi->status === 'Active', 422);
            $action = $r->action;
            $changes = [];
            if ($action === 'submit') {
                abort_unless($this->access->canEdit($enpi) && in_array($b->status, ['Draft', 'Rejected'], true), 403);
                $changes = ['status' => 'Review Pending', 'reviewed_by' => null, 'reviewed_at' => null];
            } else {
                $review = in_array($b->status, ['Review Pending'], true);
                $approve = $b->status === 'Reviewed';
                $allowed = $review && $this->access->has('energy-review') && (int) $b->reviewer_id === $this->access->id() || $approve && $this->access->has('energy-approve') && (int) $b->approver_id === $this->access->id();
                abort_unless($allowed && !$this->access->admin() && ($b->created_guard !== 'user' || (int) $b->created_by !== $this->access->id()), 403, 'The assigned independent reviewer or approver must make this decision.');
                if ($action === 'review') {
                    abort_unless($review, 409);
                    $changes = ['status' => 'Reviewed', 'reviewed_by' => $this->access->id(), 'reviewed_at' => now()];
                } elseif ($action === 'approve') {
                    abort_unless($approve && (int) $b->reviewed_by !== $this->access->id(), 409);
                    if (DB::table('energy_baselines')->where('enpi_id', $enpi->id)->where('status', 'Approved')->where('effective_from', $b->effective_from)->exists()) {
                        $this->service->fail('effective_from', 'An approved baseline already starts on this date.');
                    }
                    if (DB::table('energy_readings')->where('enpi_id', $enpi->id)->where('period_end', '>=', $b->effective_from)->exists()) {
                        $this->service->fail('effective_from', 'An approved revision must start after existing monitoring periods. Historical results are not recalculated.');
                    }
                    $changes = ['status' => 'Approved', 'approved_by' => $this->access->id(), 'approved_at' => now()];
                } else {
                    $changes = ['status' => 'Rejected'];
                }
            }
            DB::table('energy_baselines')->where('id', $baseline)->update($changes + ['version' => $b->version + 1, 'updated_at' => now()]);
            $this->service->event($enpi->id, 'baseline', $baseline, $action, ['reason' => $r->reason, 'from' => $b->status, 'to' => $changes['status']]);
        });
        return back()->with('success', 'Baseline workflow updated.');
    }
    public function reading(Request $r, $id)
    {
        $enpi = $this->access->enpi($id);
        abort_unless($this->access->canEdit($enpi), 403);
        $this->service->reading($enpi, $r->all(), $this->access->id());
        return back()->with('success', 'Provisional reading saved. Verify source evidence before analysis.');
    }
    public function verify(Request $r, $id, $reading)
    {
        $enpi = $this->access->enpi($id);
        $r->validate(['reason' => 'required|string|max:2000', 'action' => 'required|in:verify,void']);
        DB::transaction(function () use($enpi, $r, $reading) {
            $enpi = DB::table('energy_enpis')->where('id', $enpi->id)->lockForUpdate()->first();
            $row = DB::table('energy_readings')->where('enpi_id', $enpi->id)->where('id', $reading)->lockForUpdate()->first();
            abort_unless($row, 404);
            $this->version($row, $r);
            abort_unless(in_array($row->status, $r->action === 'void' ? ['Provisional', 'Verified'] : ['Provisional'], true) && $enpi->status === 'Active', 409);
            abort_unless(!$this->access->admin() && $this->access->has('energy-review') && (int) $enpi->reviewer_id === $this->access->id() && ($row->created_guard !== 'user' || (int) $row->created_by !== $this->access->id()), 403);
            DB::table('energy_readings')->where('id', $reading)->update(['status' => $r->action === 'verify' ? 'Verified' : 'Voided', 'verified_by' => $this->access->id(), 'verified_at' => now(), 'version' => $row->version + 1, 'updated_at' => now()]);
            $this->service->event($enpi->id, 'reading', $reading, $r->action, ['reason' => $r->reason]);
        });
        return back()->with('success', 'Reading decision recorded. Voided periods remain in history.');
    }
    private function analysisQuery(array $f)
    {
        $q = DB::table('energy_readings as r')->join('energy_enpis as e', 'e.id', '=', 'r.enpi_id');
        $this->access->scope($q, 'e.');
        $q->whereBetween('r.period_end', [$f['from'], $f['to']]);
        if (!empty($f['enpi_id'])) {
            $q->where('e.id', $f['enpi_id']);
        }
        return $q;
    }
    private function filters(Request $r)
    {
        $f = $r->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from', 'enpi_id' => 'nullable|integer|min:1', 'page' => 'nullable|integer|min:1']);
        $f['from'] = $f['from'] ?? now()->subYear()->startOfMonth()->toDateString();
        $f['to'] = $f['to'] ?? now()->toDateString();
        if ($f['from'] > $f['to'] || (int) abs(Carbon::parse($f['from'])->diffInDays(Carbon::parse($f['to']))) > 366 * 5) {
            $this->service->fail('from', 'Choose a date range of up to five years.');
        }
        if (!empty($f['enpi_id'])) {
            $this->access->enpi($f['enpi_id']);
        }
        return $f;
    }
    public function analysis(Request $r)
    {
        abort_unless($this->access->has('energy-analysis'), 403);
        $f = $this->filters($r);
        $q = $this->analysisQuery($f);
        $quality = (clone $q)->selectRaw("COUNT(*) AS total, SUM(CASE WHEN r.status='Verified' THEN 1 ELSE 0 END) AS verified, SUM(CASE WHEN r.status='Provisional' THEN 1 ELSE 0 END) AS provisional, SUM(CASE WHEN r.status='Verified' AND r.comparability='Comparable' THEN 1 ELSE 0 END) AS comparable, SUM(CASE WHEN r.quality='Estimated' AND r.status='Verified' THEN 1 ELSE 0 END) AS estimated")->first();
        $series = (clone $q)->where('r.status', 'Verified')->where('r.comparability', 'Comparable')->select('e.id', 'e.name', 'e.energy_unit', 'e.energy_source', 'r.period_start', 'r.energy', 'r.expected_energy', 'r.target_percent', 'r.direction', 'r.comparability')->orderBy('e.id')->orderBy('r.period_start')->limit(5001)->get();
        $truncated = $series->count() > 5000;
        $series = $series->take(5000);
        $records = (clone $q)->select('r.*', 'e.name', 'e.energy_unit', 'e.activity_unit')->orderByDesc('r.period_start')->orderByDesc('r.id')->paginate(25)->appends($f);
        $enpis = $this->access->scope(DB::table('energy_enpis'))->orderBy('name')->get(['id', 'name']);
        $definitions = $this->access->scope(DB::table('energy_enpis'))->where('status', 'Active');
        if (!empty($f['enpi_id'])) {
            $definitions->where('id', $f['enpi_id']);
        }
        $coverage = $this->service->coverage($definitions->orderBy('id')->limit(501)->get(['id', 'name', 'frequency']), $f['from'], $f['to']);
        $dueQuery = $this->access->scope(DB::table('energy_enpis'))->where('status', 'Active')->where('next_review_date', '<=', now()->toDateString());
        if (!empty($f['enpi_id'])) {
            $dueQuery->where('id', $f['enpi_id']);
        }
        $due = $dueQuery->count();
        return $this->view('analysis', compact('f', 'quality', 'series', 'truncated', 'records', 'enpis', 'due', 'coverage'));
    }
    public function export(Request $r)
    {
        abort_unless($this->access->has('energy-analysis'), 403);
        $f = $this->filters($r);
        $q = $this->analysisQuery($f)->select('r.*', 'e.name', 'e.site', 'e.energy_unit', 'e.activity_unit')->orderBy('r.id');
        $r->validate(['format' => 'nullable|in:csv,excel,pdf,word']);
        $format = $r->input('format', 'csv');
        $cap = in_array($format, ['pdf', 'word'], true) ? 1000 : ($format === 'excel' ? 5000 : 10000);
        abort_if((clone $q)->count() > $cap, 422, 'Narrow this export to ' . $cap . ' readings or fewer.');
        $service = $this->service;
        if ($format !== 'csv') {
            return app(\App\Services\EnergyReport::class)->download($q, $f, $format, $service);
        }
        return response()->streamDownload(function () use($q, $service) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['EnPI', 'Site', 'From', 'To', 'Energy', 'Unit', 'Activity', 'Activity unit', 'Expected energy', 'Improvement %', 'Target %', 'Status', 'Quality', 'Comparability', 'Baseline ID', 'EnPI method', 'EnPI value', 'Evidence']);
            foreach ($q->cursor() as $row) {
                $m = $service->metrics($row);
                $indicator = $service->indicator($row);
                $values = [$row->name, $row->site, $row->period_start, $row->period_end, $row->energy, $row->energy_unit, $row->activity, $row->activity_unit, $row->expected_energy, $row->status === 'Verified' ? $m['improvement'] : null, $row->target_percent, $row->status, $row->quality, $row->comparability, $row->baseline_id, $row->baseline_method, $indicator['value'], $row->evidence];
                fputcsv($out, array_map(function ($v) {
                    $v = (string) $v;
                    if (is_numeric($v)) {
                        return $v;
                    }
                    return preg_match('/^[=+@\\-\\t\\r]/', $v) ? "'" . $v : $v;
                }, $values));
            }
            fclose($out);
        }, 'energy-performance.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
    public function devices(Request $r, $id)
    {
        $enpi = $this->access->enpi($id);
        abort_unless($this->access->has('energy-integrations') && $this->access->canEdit($enpi) && $enpi->status === 'Active', 403);
        $data = $r->validate(['name' => 'required|string|max:190']);
        $token = bin2hex(random_bytes(32));
        DB::transaction(function () use($enpi, $data, $token) {
            $current = DB::table('energy_enpis')->where('id', $enpi->id)->lockForUpdate()->first();
            abort_unless($current->status === 'Active' && $this->access->canEdit($current), 403);
            $id = DB::table('energy_devices')->insertGetId($data + ['enpi_id' => $enpi->id, 'token_hash' => hash('sha256', $token), 'created_by' => $this->access->id(), 'created_at' => now(), 'updated_at' => now()]);
            $this->service->event($enpi->id, 'device', $id, 'Credential issued', ['name' => $data['name']]);
        });
        return back()->with('energy_device_token', $token)->with('success', 'Copy this device credential now. It will not be displayed again.');
    }
    public function revoke(Request $r, $id, $device)
    {
        $enpi = $this->access->enpi($id);
        abort_unless($this->access->has('energy-integrations') && $this->access->canEdit($enpi), 403);
        $r->validate(['confirmation' => 'required|in:REVOKE']);
        DB::transaction(function () use($enpi, $device) {
            $row = DB::table('energy_devices')->where('enpi_id', $enpi->id)->where('id', $device)->first();
            abort_unless($row, 404);
            DB::table('energy_devices')->where('id', $device)->update(['revoked_at' => now()]);
            $this->service->event($enpi->id, 'device', $device, 'Credential revoked');
        });
        return back()->with('success', 'Device credential revoked.');
    }
    public function integrations()
    {
        abort_unless($this->access->has('energy-integrations'), 403);
        return $this->view('integrations');
    }
}
