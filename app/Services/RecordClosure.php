<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class RecordClosure
{
    public function canViewEvidence(string $module, $record): bool
    {
        $user = auth()->user();
        if (!$user) return false;

        $complaint = $module === 'complaint';
        $owner = $complaint ? $record->addedby : $record->postedby;
        $responsibility = $complaint ? $record->responsibility : $record->correction_responsibility;
        $reviewers = $complaint ? \App\Complaintreviewer::query() : \App\Issuereviewer::query();

        return app(ModuleWorkflowAccess::class)->permission($complaint ? 'complaint-all-pages' : 'corrective-all-pages')
            || ($owner && (string) $owner === (string) $user->employeeid)
            || in_array($user->email, array_map('trim', explode(',', (string) $responsibility)), true)
            || $reviewers->where('email', $user->email)->exists();
    }

    public function evidence(Request $request, bool $complaint): array
    {
        $rules = [
            'effectiveness' => $complaint ? 'required|in:effective,ineffective,not_required' : 'required|in:effective,ineffective',
            'verification_evidence' => 'required|string|max:4000',
            'similar_issues' => 'required|in:found,not_found,not_applicable',
            'risk_update' => 'required|in:required,not_required',
            'recurrence_notes' => 'required|string|max:2000',
            'related_risk_id' => 'nullable|integer|min:1',
            'related_case_type' => 'required_with:related_case_id|nullable|in:complaint,corrective',
            'related_case_id' => 'required_with:related_case_type|nullable|integer|min:1',
        ];
        if ($complaint) {
            $rules += [
                'customer_outcome' => 'required|in:communicated,disputed,not_sent',
                'customer_channel' => 'required_unless:customer_outcome,not_sent|nullable|string|max:100',
                'customer_response_date' => 'required_unless:customer_outcome,not_sent|nullable|date_format:Y-m-d|before_or_equal:today',
                'customer_response' => 'required|string|max:4000',
            ];
        }

        $data = $request->validate($rules);
        if (!empty($data['related_risk_id'])) {
            $risk = DB::table('risks')->where('Rid', $data['related_risk_id'])->first();
            if (!$risk || !empty($risk->deleted_at) || !app(ModuleWorkflowAccess::class)->risk($risk, 'edit')) {
                throw ValidationException::withMessages(['related_risk_id' => 'Choose a risk you are permitted to access.']);
            }
        }

        if (!empty($data['related_case_id'])) {
            $isComplaint = $data['related_case_type'] === 'complaint';
            $case = $isComplaint
                ? \App\Complaint::find($data['related_case_id'])
                : \App\Corrective::find($data['related_case_id']);
            $reviewer = $isComplaint
                ? \App\Complaintreviewer::where('email', $request->user()->email)->exists()
                : \App\Issuereviewer::where('email', $request->user()->email)->exists();
            $owner = $isComplaint ? ($case->addedby ?? null) : ($case->postedby ?? null);
            if (!$case || (!auth('admin')->check() && !$reviewer && (!$owner || (string) $owner !== (string) $request->user()->employeeid))) {
                throw ValidationException::withMessages(['related_case_id' => 'Choose a case you are permitted to access.']);
            }
        }

        return $data + ['verified_by' => $request->user()->name, 'verified_at' => now()->toDateTimeString()];
    }

    public function needsFollowUp(array $evidence): bool
    {
        return $evidence['effectiveness'] === 'ineffective' || ($evidence['customer_outcome'] ?? '') === 'disputed';
    }

    public function apply(Request $request, string $module, $record, array $evidence, array $changes): void
    {
        abort_unless(Schema::hasColumn($record->getTable(), 'closure_evidence'), 503,
            'Closure evidence storage is unavailable. Ask your administrator to apply the pending database update.');
        $statusField = $module === 'complaint' ? 'status' : 'processstage';
        $changes['closure_evidence'] = json_encode($evidence, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($request, $module, $record, $statusField, $changes, $evidence) {
            $locked = $record->newQuery()->lockForUpdate()->findOrFail($record->id);
            abort_unless($locked->$statusField === 'Actions Completed', 409, 'This record is no longer awaiting closure review.');
            if (!$this->needsFollowUp($evidence)) {
                abort_unless((int) $locked->correction_status === 100 && (int) $locked->average_percent === 100, 422,
                    'Save 100% implementation progress before closing this record.');
                if ($module === 'complaint') {
                    abort_if(DB::table('complaint_root_cause_corrective_action_details')->where('complaint_id', $locked->id)
                        ->where(function ($query) { $query->whereNull('percent_status')->orWhere('percent_status', '<', 100); })
                        ->exists(), 422, 'Complete all saved action rows before closing this complaint.');
                }
            }
            $before = array_intersect_key($locked->getAttributes(), $changes);
            $before['closure_evidence'] = json_decode($locked->closure_evidence ?? '', true);
            $locked->newQuery()->whereKey($locked->id)->update($changes);
            $this->history($request, $module, $locked->id, $this->needsFollowUp($evidence) ? 'closure_follow_up' : 'closed',
                $before, array_replace($changes, ['closure_evidence' => $evidence]));
        });
    }

    public function history(Request $request, string $module, int $id, string $action, array $before, array $after): void
    {
        if (!Schema::hasTable('module_workflow_events')) {
            return;
        }

        $changes = [];
        foreach ($after as $name => $value) {
            if (($before[$name] ?? null) !== $value) {
                $changes[$name] = ['before' => $before[$name] ?? null, 'after' => $value];
            }
        }
        if ($changes) {
            DB::table('module_workflow_events')->insert([
                'module' => $module, 'record_id' => $id, 'action' => $action,
                'actor_type' => auth('admin')->check() ? 'admin' : 'user', 'actor_id' => $request->user()->id,
                'changes' => json_encode($changes, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
