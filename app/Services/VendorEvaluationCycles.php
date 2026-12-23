<?php

namespace App\Services;

use App\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VendorEvaluationCycles
{
    private const ASSIGNMENTS = ['end_user_id', 'system_compliance_user_id', 'supply_chain_representative_user_id'];

    public function request(array $ids, array $assignments, ?int $actorId, array $settings = [])
    {
        $ready = Schema::hasTable('vendor_evaluation_cycles');

        return DB::transaction(function () use ($ids, $assignments, $actorId, $ready, $settings) {
            $vendors = Vendor::where('is_deleted', false)->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            $workflow = app(VendorWorkflow::class);
            abort_unless($vendors->count() === count($ids) && $vendors->every(function ($vendor) use ($workflow) {
                return $workflow->approvalStatus($vendor) === 'approved';
            }), 422, 'Select active, approved vendors.');

            $now = now();
            $mode = $settings['mode'] ?? 'request';
            $decisionsReady = Schema::hasTable('vendor_cycle_decisions');
            $settingsReady = $ready && Schema::hasColumn('vendor_evaluation_cycles', 'rubric_type');
            foreach ($vendors as $vendor) {
                if ($ready) {
                    $existing = DB::table('vendor_evaluation_cycles')->where('vendor_id', $vendor->id);
                    $active = (clone $existing)->whereNull('superseded_at')->orderByDesc('id')->lockForUpdate()->first();
                    $decision = $active && $decisionsReady
                        ? DB::table('vendor_cycle_decisions')->where('cycle_id', $active->id)->value('decision') : null;
                    $pending = $active && !$decision;
                    abort_if($mode === 'request' && $pending && $decisionsReady, 409, 'An evaluation is already in progress. Choose Reassign or Restart.');
                    if ($mode === 'reassign') {
                        abort_unless($pending, 409, 'There is no active evaluation to reassign.');
                        $completed = DB::table('vendor_cycle_submissions')->where('cycle_id', $active->id)->pluck('role');
                        abort_if($completed->count() >= count(\App\Http\Controllers\VendorCycleController::ROLES), 409,
                            'All roles have submitted. This cycle is awaiting approval.');
                        $changed = $assignments;
                        foreach (\App\Http\Controllers\VendorCycleController::ROLES as $role => [$field]) {
                            if ($completed->contains($role)) unset($changed[$field]);
                        }
                        abort_unless($changed, 422, 'Choose an unfinished evaluator assignment.');
                        $cycleUpdate = $changed;
                        if ($settingsReady) $cycleUpdate['workflow_reason'] = $settings['reason'];
                        DB::table('vendor_evaluation_cycles')->where('id', $active->id)->update($cycleUpdate);
                        $vendor->fill($changed)->save();
                        $this->logChange($vendor, 'Reassigned', $settings['reason']);
                        continue;
                    }
                    if ($mode === 'restart') {
                        abort_unless($pending, 409, 'There is no active evaluation to restart.');
                        abort_if(DB::table('vendor_cycle_submissions')->where('cycle_id', $active->id)->distinct()->count('role')
                            >= count(\App\Http\Controllers\VendorCycleController::ROLES), 409, 'All roles have submitted. This cycle is awaiting approval.');
                        $this->logChange($vendor, 'Restarted', $settings['reason']);
                    }
                    if ($vendor->evaluation_requested_time && !(clone $existing)->exists()) {
                        DB::table('vendor_evaluation_cycles')->insert($vendor->only(self::ASSIGNMENTS) + [
                            'vendor_id' => $vendor->id, 'requested_by' => $vendor->evaluation_requested_by,
                            'requested_at' => $vendor->evaluation_requested_time, 'superseded_at' => $now,
                        ]);
                    }
                    $existing->whereNull('superseded_at')->update(['superseded_at' => $now]);
                    $metadata = $settingsReady ? [
                        'rubric_type' => $settings['rubric_type'] ?? ($active->rubric_type ?? null),
                        'workflow_reason' => $settings['reason'] ?? null,
                    ] : [];
                    $draft = $vendor->due_date && Schema::hasTable('vendor_evaluation_evidence_drafts')
                        ? DB::table('vendor_evaluation_evidence_drafts')->where('vendor_id', $vendor->id)
                            ->where('due_date', $vendor->due_date)->whereNull('cycle_id')->lockForUpdate()->first()
                        : null;
                    if (Schema::hasColumn('vendor_evaluation_cycles', 'rubric_snapshot')) {
                        $replacement = in_array($mode, ['restart', 'return'], true);
                        $metadata['procurement_snapshot'] = ($replacement ? ($active->procurement_snapshot ?? null) : null)
                            ?? ($draft->snapshot ?? null);
                        $rubric = $metadata['rubric_type'] ?? null;
                        $metadata['rubric_snapshot'] = $replacement && $rubric === ($active->rubric_type ?? null)
                            ? ($active->rubric_snapshot ?? null) : null;
                        if ($rubric && !$metadata['rubric_snapshot']) {
                            $criteria = [];
                            foreach (\App\Http\Controllers\VendorCycleController::ROLES as $role => [, $category]) {
                                $rows = $this->criteria($category, $rubric);
                                abort_if($rows->isEmpty(), 422, 'Scoring criteria are missing for '.$category.'.');
                                $criteria[$role] = $rows;
                            }
                            $metadata['rubric_snapshot'] = json_encode($criteria, JSON_THROW_ON_ERROR);
                        }
                    }
                    $cycleId = DB::table('vendor_evaluation_cycles')->insertGetId($assignments + $metadata + [
                        'vendor_id' => $vendor->id, 'requested_by' => $actorId, 'requested_at' => $now,
                        'due_date' => $settings['due_date'] ?? $vendor->due_date,
                    ]);
                    if ($draft && ($metadata['procurement_snapshot'] ?? $draft->snapshot) === $draft->snapshot) {
                        DB::table('vendor_evaluation_evidence_drafts')->where('id', $draft->id)->update(['cycle_id' => $cycleId]);
                    }
                }

                $vendor->fill($assignments + [
                    'evaluation_requested_by' => $actorId, 'evaluation_requested_time' => $now,
                ])->save();
            }

            return $vendors;
        });
    }

    public function rubricReadiness(): array
    {
        $readiness = [];
        foreach (['product', 'service'] as $rubric) {
            $readiness[$rubric] = [];
            foreach (\App\Http\Controllers\VendorCycleController::ROLES as [, $label]) {
                if ($this->criteria($label, $rubric)->isEmpty()) {
                    $readiness[$rubric][] = $label;
                }
            }
        }
        return $readiness;
    }

    public function canSeeCorrectives(): bool
    {
        return isModuleEnabled('correctiveaction') && Schema::hasTable('vendor_ncr_field_values')
            && (auth('admin')->check() || \Illuminate\Support\Facades\Gate::any(['corrective-all-pages', 'enable-all']));
    }

    public function followUpCategory()
    {
        if (!$this->canSeeCorrectives() || !Schema::hasTable('vendor_ncr_configuration_added_fields')) {
            return null;
        }
        return \App\Categories::where('is_vendor_cat', 'yes')
            ->whereIn('id', \App\VendorNcrConfigurationAddedField::where('field_name', 'vendor_name')->select('category_id'))
            ->orderBy('id')->value('id');
    }

    public function openCorrectives(int $vendorId)
    {
        if (!$this->canSeeCorrectives()) {
            return collect();
        }

        $ids = \App\VendorNcrFieldValue::where('field_name', 'vendor_name')->where('value', (string) $vendorId)->select('corrective_id');
        return \App\Corrective::whereIn('id', $ids)->where(function ($status) {
            $status->whereNull('status')->orWhereNotIn('status', ['closed', 'closed after due', 'removed']);
        })->orderByDesc('id')->limit(20)->get(['id', 'issueid', 'title', 'processstage', 'correction_target_date']);
    }

    public function approvalCoverage(): array
    {
        $ids = DB::table('user_gates')->join('users', 'users.id', '=', 'user_gates.users_id')
            ->where('user_gates.key', 'approve-vendor')->whereNull('users.deleted_at')->distinct()->pluck('users.id');
        $admins = DB::table('admins')->leftJoin('users', 'users.email', '=', 'admins.email')->pluck('users.id');

        return ['ids' => $ids->merge($admins)->filter()->unique()->values()->all(),
            'unmappedAdmin' => $admins->contains(null)];
    }

    public function criteria(string $category, string $rubric)
    {
        $columns = ['id', 'question', 'score'];
        if (Schema::hasColumn('vendordetails', 'critical_min_rating')) {
            $columns[] = 'critical_min_rating';
        }

        return DB::table('vendordetails')->whereRaw('LOWER(TRIM(filled_by)) = ?', [strtolower($category)])
            ->whereRaw('LOWER(TRIM(type)) = ?', [$rubric === 'service' ? 'service provider' : 'product'])
            ->where('score', '>', 0)->orderBy('id')->get($columns);
    }

    public function procurementEvidence($cycle): ?array
    {
        $snapshot = $cycle->procurement_snapshot ?? null;
        if (!$snapshot && Schema::hasTable('vendor_evaluation_evidence_drafts')) {
            $snapshot = DB::table('vendor_evaluation_evidence_drafts')->where('cycle_id', $cycle->id)->value('snapshot');
        }
        return $snapshot ? json_decode($snapshot, true) : null;
    }

    private function logChange(Vendor $vendor, string $action, string $reason): void
    {
        $actor = auth()->user();
        DB::table('viewactivity')->insert([
            'name' => $actor->name, 'email' => $actor->email,
            'date' => now()->toDateString(), 'time' => now()->format('H:i:s'),
            'activity' => $action.' evaluation for VEN'.$vendor->id.' · '.$reason,
            'type' => auth('admin')->check() ? 'admin' : 'user',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function approvalQueueQuery(?int $actorId): \Illuminate\Database\Query\Builder
    {
        return DB::table('vendor_evaluation_cycles as cycle')->join('vendor', 'vendor.id', '=', 'cycle.vendor_id')
            ->where('vendor.is_deleted', false)->whereNull('cycle.superseded_at')
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')->from('vendor_cycle_decisions')->whereColumn('cycle_id', 'cycle.id');
            })
            ->whereRaw('(SELECT COUNT(*) FROM vendor_cycle_submissions WHERE cycle_id = cycle.id) = ?', [count(\App\Http\Controllers\VendorCycleController::ROLES)])
            ->when($actorId, function ($query) use ($actorId) {
                $query->whereNotExists(function ($submitted) use ($actorId) {
                    $submitted->selectRaw('1')->from('vendor_cycle_submissions')
                        ->whereColumn('cycle_id', 'cycle.id')->where('submitted_by', $actorId);
                });
            })->orderBy('cycle.requested_at')->orderBy('cycle.id');
    }

    public function activeSummaries(array $vendorIds): array
    {
        if (!$vendorIds || !Schema::hasTable('vendor_evaluation_cycles')
            || !Schema::hasTable('vendor_cycle_submissions')) {
            return [];
        }

        $cycles = DB::table('vendor_evaluation_cycles')->whereIn('vendor_id', $vendorIds)
            ->whereNull('superseded_at')->orderByDesc('id')->get()->unique('vendor_id');
        $completedRoles = DB::table('vendor_cycle_submissions')->whereIn('cycle_id', $cycles->pluck('id'))
            ->get(['cycle_id', 'role'])->groupBy('cycle_id');
        $assigneeIds = $cycles->flatMap(fn ($cycle) => array_map(fn ($field) => $cycle->$field, self::ASSIGNMENTS))->filter()->unique();
        $assigneeNames = DB::table('users')->whereIn('id', $assigneeIds)->pluck('name', 'id');
        $decisions = Schema::hasTable('vendor_cycle_decisions')
            ? DB::table('vendor_cycle_decisions')->whereIn('cycle_id', $cycles->pluck('id'))->pluck('decision', 'cycle_id')
            : collect();

        $summaries = [];
        foreach ($cycles as $cycle) {
            $completed = $completedRoles->get($cycle->id, collect())->pluck('role')->unique();
            $submitted = $completed->count();
            $assignments = [];
            foreach (\App\Http\Controllers\VendorCycleController::ROLES as $role => [$field]) {
                $assignments[$field] = ['id' => $cycle->$field, 'name' => $assigneeNames->get($cycle->$field), 'completed' => $completed->contains($role)];
            }
            $required = count(\App\Http\Controllers\VendorCycleController::ROLES);
            $label = ['approved' => 'Approved', 'changes_requested' => 'Changes requested'][$decisions->get($cycle->id)]
                ?? ($submitted >= $required ? 'Awaiting approval' : 'Awaiting evaluations');
            $summaries[$cycle->vendor_id] = [
                'cycle_id' => $cycle->id, 'requested_at' => $cycle->requested_at, 'label' => $label, 'submitted' => $submitted, 'required' => $required, 'due' => $cycle->due_date, 'assignments' => $assignments,
            ];
        }

        return $summaries;
    }

    public function assignedActiveQuery(int $accountId, $query = null)
    {
        return ($query ?? DB::query())->from('vendor_evaluation_cycles as active_cycle')->whereNull('active_cycle.superseded_at')
            ->where(function ($assigned) use ($accountId) {
                foreach (self::ASSIGNMENTS as $field) {
                    $assigned->orWhere('active_cycle.'.$field, $accountId);
                }
            });
    }

    public function assignedActions(array $vendorIds, int $accountId): array
    {
        if (!$accountId || !$vendorIds || !Schema::hasTable('vendor_evaluation_cycles')
            || !Schema::hasTable('vendor_cycle_submissions')) {
            return [];
        }

        $cycles = $this->assignedActiveQuery($accountId)->whereIn('active_cycle.vendor_id', $vendorIds);
        if (Schema::hasTable('vendor_cycle_decisions')) {
            $cycles->whereNotExists(function ($decisions) {
                $decisions->selectRaw('1')->from('vendor_cycle_decisions')
                    ->whereColumn('cycle_id', 'active_cycle.id');
            });
        }
        $cycles = $cycles->orderByDesc('active_cycle.id')->get()->unique('vendor_id');
        $submitted = DB::table('vendor_cycle_submissions')->whereIn('cycle_id', $cycles->pluck('id'))
            ->get(['cycle_id', 'role'])->groupBy('cycle_id');

        $actions = [];
        foreach ($cycles as $cycle) {
            foreach (\App\Http\Controllers\VendorCycleController::ROLES as $role => [$assignment, $label]) {
                if ((int) $cycle->$assignment === $accountId && !$submitted->get($cycle->id, collect())->contains('role', $role)) {
                    $actions[$cycle->vendor_id][] = [
                        'label' => 'Evaluate · '.$label,
                        'href' => route('vendor.cycle.show', [$cycle->id, $role]),
                    ];
                }
            }
        }

        return $actions;
    }

    public function activeId(int $vendorId): ?int
    {
        if (!Schema::hasColumn('vendorhistory', 'evaluation_cycle_id')) {
            return null;
        }

        $id = DB::table('vendor_evaluation_cycles')->where('vendor_id', $vendorId)
            ->whereNull('superseded_at')->orderByDesc('id')->value('id');

        return $id === null ? null : (int) $id;
    }
}
