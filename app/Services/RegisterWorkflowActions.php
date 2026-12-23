<?php

namespace App\Services;

use App\Models\Opportunityapprover;
use Illuminate\Support\Facades\DB;

class RegisterWorkflowActions
{
    public function complaint($record, $user, ?bool $reviewer = null, ?bool $actionOwner = null): array
    {
        $stage = strtolower((string) $record->status);
        $actions = [];
        $reviewSteps = [
            'under review' => ['Review entry', 'review'],
            'actions proposed' => ['Review action plan', 'reviewaction'],
            'actions proposed- review awaiting' => ['Review action plan', 'reviewaction'],
            'actions completed' => ['Verify and close', 'closure'],
        ];
        if (isset($reviewSteps[$stage])
            && ($reviewer ?? DB::table('complaintreviewers')->where('email', $user->email)->exists())) {
            [$label, $path] = $reviewSteps[$stage];
            $actions[] = $this->complaintLink($record, $label, $path);
        }

        $owner = $user->email && $record->responsibility === $user->email;
        if ($owner && in_array($stage, ['approved', 'rc updated- correction awaiting'], true)) {
            $actions[] = $this->complaintLink($record, 'Propose action', 'proposeaction');
        }
        if (in_array($stage, [
            'actions proposed- review awaiting', 'correction proposed- rc awaiting',
            'action reviewed, not ok', 'need more action', 'action reviewed, ok',
        ], true) && ($owner || ($actionOwner ?? DB::table('complaint_root_cause_corrective_action_details')
                ->where('complaint_id', $record->id)->whereNotNull('responsibility')
                ->where('responsibility', app(RequestPermissions::class)->userFor($user)->id ?? null)->exists()))) {
            $actions[] = $this->complaintLink($record, 'Edit response', 'editproposeaction');
            if ($stage === 'action reviewed, ok') {
                $actions[] = ['label' => 'Update progress', 'href' => url('user/complaint/updateprogress/'.$record->id)];
            }
        }
        if ($stage === 'rejected' && $user->employeeid && (string) $record->addedby === (string) $user->employeeid) {
            $actions[] = $this->complaintLink($record, 'Revise and resubmit', 'resubmit');
        }

        return $actions;
    }

    public function opportunity($record, $user, ?bool $defaultApprover = null, ?bool $defaultClosureReviewer = null): array
    {
        $actions = [];
        $poster = $user->employeeid && (string) $record->postedby === (string) $user->employeeid;
        $step = function ($label, $route) use ($record) {
            return ['label' => $label, 'href' => route('opportunity.'.$route, ['id' => $record->id])];
        };
        if ($record->status === 'Review Pending') {
            if ($poster) {
                $actions[] = $step('Edit opportunity', 'usereditopp');
            }
            $approver = $record->opportunityapprover
                ? $record->opportunityapprover->email === $user->email
                : ($defaultApprover ?? Opportunityapprover::where('email', $user->email)->exists());
            if ($approver) {
                $actions[] = $step('Review opportunity', 'inireviewopp');
            }
        }
        if ($record->status === 'Approved' && $record->responsibility === $user->email) {
            $actions[] = $step('Update progress', 'secreviewopp');
        }
        if ($record->status === 'Completed') {
            $reviewer = $record->closurereviewer
                ? $record->closurereviewer->email === $user->email
                : ($defaultClosureReviewer ?? DB::table('closurereviewers')->where('email', $user->email)->exists());
            if ($reviewer) {
                $actions[] = $step('Verify and close', 'closreviewopp');
            }
        }
        if ($record->status === 'Disapproved' && $poster) {
            $actions[] = $step('Revise and resubmit', 'resubmitopp');
        }

        return $actions;
    }

    public function incident($record, $user): array
    {
        if (!$user || !$user->email || in_array($record->reviewed, ['Closed', 'Withdrawn'], true) || !empty($record->archived_at)) {
            return [];
        }

        $reviewer = $user->email === $record->reviewer_email;
        $approver = $user->email === $record->approver_email;
        $lead = $user->email === optional($record->investigator)->tleader;
        $stage = $record->investigation_status;
        $suffix = $record->id.'/1';
        $actions = [];

        if ($record->reviewed === 'Need Improvement' && $user->email === $record->adder_email) {
            $actions[] = $this->link('Update incident report', 'user/incident/report/update/'.$suffix);
        }
        if ($reviewer && in_array($record->reviewed, ['Under review', 'Rejected'], true)) {
            $actions[] = $this->link('Review incident', 'user/incident/review/'.$suffix);
        }
        if ($lead && $stage === 'Under Investigation') {
            $actions[] = $this->link('Add investigation results', 'user/update/incident/report/'.$suffix);
        }
        if ($lead && in_array($stage, ['Need Improvement', 'Rejected'], true)) {
            $actions[] = $this->link('Update investigation results', 'user/updatesecond/incident/report/'.$suffix);
        }
        if ($reviewer && $stage === 'Investigation Completed') {
            $actions[] = $this->link('Review investigation', 'user/review/approve/investigation/'.$suffix);
        }
        if ($approver && $stage === 'Reviewed') {
            $actions[] = $this->link('Approve investigation', 'user/review/approve/investigation/report/'.$suffix);
        }
        if ($approver && $stage === 'Not Needed' && in_array($record->reviewed, ['Reviewed', 'Approved'], true)) {
            $actions[] = $this->link('Review closure', 'user/incident/closurereview/'.$record->id);
        }

        return $actions;
    }

    public function calibration($record, bool $reviewer, bool $canEdit, string $today): array
    {
        if (!$reviewer || $record->Status === 'Obsolete') {
            return [];
        }

        $id = '?val='.$record->id;
        $type = strtolower((string) $record->Type);
        $actions = [];
        if ($canEdit) {
            $actions[] = $this->link('Edit instrument details', 'user/calibration/editins'.$id);
        }
        if ($record->Duedate === $today || in_array($record->Status, [null, 'Near to expiry', 'Expired'], true)) {
            if ($type === 'internal') {
                $actions[] = $this->link('Add calibration report', 'user/calibration/internal'.$id);
            } elseif ($type === 'external') {
                $actions[] = $this->link('Update calibration status', 'user/calibration/viewstatus'.$id.'&tab=ext');
            }
        }

        return $actions;
    }

    public function auditSchedule($record, array $available): array
    {
        $actions = [];
        foreach (array_diff_key($available, ['complete' => true]) as $operation => $label) {
            $path = $operation === 'request_changes' ? 'propose' : $operation;
            $actions[] = [
                'label' => $label,
                'href' => $operation === 'reschedule' ? route('user.internalaudit.reschedule', $record->id)
                    : url('user/internalaudit/'.$path).'?val='.$record->id,
            ];
        }

        return $actions;
    }

    public function changeRequest($record, $userId): array
    {
        if (!$userId) {
            return [];
        }

        $approver = (string) $record->appr_authority === (string) $userId;
        if ($approver && $record->status === 'Completed' && $record->action_status === 'Completed-100%') {
            return [['label' => 'Review closure', 'href' => route('closreviewcontext', ['id' => $record->id])]];
        }
        if ($record->status === 'Review Pending' && (string) $record->rev_authority === (string) $userId) {
            return [$this->link('Review change request', 'user/context/review?val='.$record->id)];
        }
        if ($approver && $record->status === 'Reviewed') {
            return [$this->link('Approve change request', 'user/context/approve?val='.$record->id)];
        }

        return [];
    }

    public function wasteTransfer($record, ?string $email, bool $departmentHead, bool $transferAuthority, $year): array
    {
        if (!$email) {
            return [];
        }

        $actions = [];
        $base = 'user/waste/';
        $request = ['val' => $record->request_no, 'yr' => $year];
        if ($departmentHead && !$record->hod_approval) {
            $actions[] = $this->link('Department head approval', $base.'hodapprove?'.http_build_query($request + ['dept' => $record->department]));
        }
        if (!$record->transfer_type && $transferAuthority && $record->hod_approval === 'Approved') {
            $actions[] = $this->link('Request disposal or sale', $base.'disposalsalesrequest?'.http_build_query(['val' => $record->request_no, 'yr' => $record->year]));
        }
        if ($record->transfer_type && $record->hod_approval === 'Approved'
            && !in_array($record->process_stage, ['Approved', 'Rejected'], true)
            && in_array($email, explode(',', (string) $record->reviewer), true)
            && !in_array($email, explode(',', (string) $record->reviewed_by), true)) {
            $actions[] = $this->link('Review transfer', $base.'review?'.http_build_query($request + ['rev' => $email]));
        }
        if ($record->transfer_type && $record->process_stage === 'Reviewed'
            && (int) $record->reviewed_count === (int) $record->count && $record->approver === $email) {
            $actions[] = $this->link('Approve transfer', $base.'approve?'.http_build_query($request + ['appr' => $email]));
        }

        return $actions;
    }

    public function compliance($record, $user): array
    {
        if (!$user || !$user->email) {
            return [];
        }

        $needsCorrection = in_array($record->comp_status, ['Not Complied', 'Partially Complied'], true);
        if ($needsCorrection && $user->employeeid && (string) $user->employeeid === (string) $record->postedby) {
            return [['label' => 'Resubmit', 'href' => route('user.compliance.resubmit', ['id' => $record->Cid])]];
        }
        if (!$needsCorrection && $user->email === optional($record->legalCoordinator)->email) {
            return [['label' => 'Review evaluation', 'href' => route('user.compliance.review_status', ['id' => $record->Cid])]];
        }

        return [];
    }

    public function safety($record, string $module, ?bool $initialReviewer = null): array
    {
        $email = auth()->user()->email ?? null;
        if (!$email) {
            return [];
        }

        $stage = $record->processstage;
        $hse = $module === 'hseobservation';
        $hseReviewer = $hse && \Illuminate\Support\Facades\Gate::allows('hse-observation-reviewer');
        $link = function (string $label, string $operation) use ($module, $record): array {
            return ['label' => $label, 'href' => route($module.'.'.$operation, ['id' => $record->id])];
        };
        if ($hseReviewer && $stage === 'Accomplished') {
            return [$link('Reopen observation', 'reopen')];
        }
        if (in_array($stage, ['Accomplished', 'Entry Rejected'], true)
            || in_array(strtolower((string) $record->status), ['closed', 'closed after due', 'removed'], true)) {
            return [];
        }
        if ($stage === 'Guest Submitted') {
            return !$hse && ($initialReviewer ?? \App\Near::where('email', $email)->exists())
                ? [$link('Initial review', 'intialreview')] : [];
        }

        $reviewer = $hse ? $hseReviewer : in_array($email, explode(',', (string) $record->reviewauthority), true);
        $closureReviewer = $hse ? $hseReviewer : in_array($email, explode(',', (string) $record->closureauthority), true);
        $actions = $reviewer && $stage === 'Actions Proposed' ? [$link('Review action', 'reviewstatus')] : [];
        if ($closureReviewer && (!$hse || !$actions)
            && ($stage === 'Actions Completed' || $record->impl_status === 'Completed-100%')) {
            $actions[] = $link('Review closure', 'closure');
        }

        return $actions;
    }

    public function riskReview($record): array
    {
        $stage = $record->action_status;
        $user = auth()->user();
        if (!$user || !$user->email) {
            return [];
        }

        if (in_array($stage, ['Under review', 'Action under review'], true)) {
            $assignee = $record->riskreviewer;
            $canReview = $assignee ? $assignee->email === $user->email
                : DB::table('riskreviewers')->where('email', $user->email)->exists();

            return $canReview ? [$this->link('Initial review', 'user/risks/updaterisk?val='.$record->Rid)] : [];
        }

        $ownsRisk = in_array($user->email, array_map('trim', explode(',', (string) $record->risk_owner)), true);
        if (in_array($stage, ['Active Risk', 'Awaiting Periodic Review'], true)
            && ($ownsRisk || app(ModuleWorkflowAccess::class)->risk($record, 'review'))) {
            return [$this->link('Periodic review', 'user/risks/riskreview?val='.$record->Rid)];
        }

        return [];
    }

    private function link(string $label, string $path): array
    {
        return ['label' => $label, 'href' => url($path)];
    }

    private function complaintLink($record, string $label, string $path): array
    {
        return ['label' => $label, 'href' => url('user/complaint/'.$path).'?val='.$record->id];
    }
}
