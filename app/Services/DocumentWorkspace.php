<?php
namespace App\Services;

use App\Doccontroller;
use App\UserGate;
use App\Departments;
use App\GovernanceHubDraft;
use Illuminate\Support\Facades\Auth;

class DocumentWorkspace
{
    public function canAccess($user, bool $analysis = false): bool
    {
        if (!$user) return false;
        if (Auth::guard('admin')->check()) return true;
        return UserGate::where('users_id',$user->id)->whereIn('key',['enable-all',$analysis?'document-analysis-page':'document-all-pages'])->exists();
    }

    public function canControl($user): bool
    {
        return $user && (Auth::guard('admin')->check() || Doccontroller::where('email',$user->email)->exists());
    }

    public function canEdit($user): bool
    {
        return $this->canControl($user)||($user&&UserGate::where('users_id',$user->id)->whereIn('key',['edit-doc','edit-all'])->exists());
    }

    public function canDelete($user): bool
    {
        return $this->canControl($user)||($user&&UserGate::where('users_id',$user->id)->whereIn('key',['delete-doc','delete-all'])->exists());
    }

    public function canReviewDepartment($user, $department): bool
    {
        return $user && (Auth::guard('admin')->check() || Departments::where(function($query)use($department){$query->where('id',$department)->orWhere('departmentname',$department);})->where('hod',$user->email)->exists());
    }

    public function authorReviewAllowed(GovernanceHubDraft $draft): bool
    {
        return \Illuminate\Support\Facades\Schema::hasColumn('governance_generations','author_review_allowed')&&(bool)\Illuminate\Support\Facades\DB::table('governance_generations')->where('draft_id',$draft->id)->value('author_review_allowed');
    }

    public function canReviewDraft($user, GovernanceHubDraft $draft, bool $approve = false): bool
    {
        if (!$user) return false;
        $emails=array_filter(array_map('trim',explode(',',(string)($approve?$draft->approvers:$draft->reviewer))));
        return Auth::guard('admin')->check() || in_array($user->email,$emails,true);
    }
}
