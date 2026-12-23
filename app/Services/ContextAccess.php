<?php

namespace App\Services;

use App\Changerequestapprove;
use App\Changerequestreviewer;
use App\ContextCrs;
use App\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ContextAccess
{
    private $roleCache = [];

    public function view(): bool
    {
        return $this->hasPagePermission('context-all-pages');
    }

    public function viewChanges(): bool
    {
        return $this->hasPagePermission('change-log-all-pages');
    }

    private function hasPagePermission(string $permission): bool
    {
        if (Auth::guard('admin')->check()) {
            return true;
        }

        $permissions = app(RequestPermissions::class);

        return $permissions->allows(Auth::user(), $permission)
            || $permissions->allows(Auth::user(), 'enable-all');
    }

    public function representative(): bool
    {
        return Auth::guard('admin')->check()
            || $this->hasRole('representatives');
    }

    public function issueEditor(): bool
    {
        // The issue register historically permits every Context user to maintain issues.
        return $this->view();
    }

    public function user()
    {
        return app(RequestPermissions::class)->userFor(Auth::user());
    }

    public function can(ContextCrs $change, string $action): bool
    {
        if ($action === 'edit' || $action === 'delete') {
            return $this->representative();
        }

        $author = $this->matches($change->initiator) || $this->matches($change->postedby, 'employeeid');
        $approver = $this->matches($change->appr_authority) && $this->hasRole('changerequestapproves');
        switch ($action) {
            case 'review':
                return $change->status === 'Review Pending' && !$author
                    && $this->matches($change->rev_authority) && $this->hasRole('changerequestreviewers');
            case 'approve':
                return $change->status === 'Reviewed' && $approver && !$author
                    && !$this->matches($change->reviewed_by);
            case 'progress':
                return $approver && in_array($change->status, ['Approved', 'Partially Completed', 'Not Started'], true);
            case 'close':
                return $approver && $change->status === 'Completed' && $change->action_status === 'Completed-100%';
            case 'link':
                return $change->approved_by !== null && $change->status !== 'Rejected';
        }

        return false;
    }

    public function actions(string $kind, $record): array
    {
        $actions = [];
        $add = function ($label, $url, $post = false, $confirm = null) use (&$actions) {
            $actions[] = compact('label', 'url', 'post', 'confirm');
        };

        if ($kind === 'issues' && $this->issueEditor()) {
            if (app(ContextIssueLinks::class)->available()) {
                $add('Link risks and opportunities', route('user.context.issue-links', $record->id));
            }
            if ($this->representative() && app(ContextReview::class)->ready()) {
                $add('Record review', route('user.context.review-record', ['issues', $record->id]));
            }
            $add('Edit issue', route('editissues', ['val' => $record->id]));
            $add('Remove issue', route('deleteissue', ['val' => $record->id]), true, 'Remove this issue?');
        } elseif ($kind === 'parties') {
            $add('Add requirements', url('/user/context/addmoreparty').'?val='.$record->Cid);
        } elseif ($kind === 'changes') {
            $id = $record->id;
            if ($this->can($record, 'review')) {
                $add('Review change request', route('change-log.review', ['val' => $id]));
            }
            if ($this->can($record, 'approve')) {
                $add('Record approval decision', route('change-log.approve', ['val' => $id]));
            }
            if ($this->can($record, 'close')) {
                $add('Review closure', route('change-log.closure', $id));
            }
            if ($this->can($record, 'progress')) {
                foreach (['zero' => 'Not started (0%)', 'two' => 'In progress (25%)', 'five' => 'Partially completed (50%)', 'hundred' => 'Completed (100%)'] as $stage => $label) {
                    $add($label, route('change-log.'.$stage, $id), true);
                }
            }
            if ($this->can($record, 'link')) {
                $add('Add health and safety risks', route('change-log.link.ohs', [$id, $record->crid ?: $id]));
                $add('Add environmental aspects', route('change-log.link.environment', [$id, $record->crid ?: $id]));
            }
            if ($this->can($record, 'edit')) {
                $add('Edit change request', route('change-log.edit', ['val' => $id]));
            }
            if ($this->can($record, 'delete')) {
                $add('Remove change request', route('change-log.delete', ['val' => $id]), true, 'Remove this change request?');
            }
        }

        return $actions;
    }

    public function assignments(string $role)
    {
        $directory = $role === 'reviewer' ? Changerequestreviewer::query() : Changerequestapprove::query();

        return User::whereIn('email', $directory->select('email'))->orderBy('name')->get();
    }

    private function hasRole(string $table): bool
    {
        return $this->roleCache[$table] ?? ($this->roleCache[$table] = Auth::user()
            && DB::table($table)->where('email', Auth::user()->email)->exists());
    }

    private function matches($value, string $column = 'id'): bool
    {
        $user = $this->user();
        $value = trim((string) $value);
        if (!$user || $value === '') {
            return false;
        }

        return $value === (string) $user->{$column} || $value === $user->email
            || ($value === $user->name && User::where('name', $value)->count() === 1);
    }
}
