<?php

namespace App\Services\Mishal;

use App\Services\AuditModuleAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditHistory
{
    public function matches(string $message): bool
    {
        return preg_match('/\b(?:last|latest|most recent|previous)\b.{0,100}\baudit\b/iu', $message) === 1;
    }

    public function latestForDepartment(int $departmentId)
    {
        $query = DB::table('audit')->where('department', $departmentId)->where('date', '<=', now()->toDateString())
            ->whereNotIn('status', ['Planned', 'Cancelled', 'Archived']);
        if (Schema::hasColumn('audit', 'archived')) {
            $query->where(function ($query) {
                $query->whereNull('archived')->orWhere('archived', '!=', 'YES');
            });
        }
        return $query->orderByDesc('date')->orderByDesc('id')->first();
    }

    public function answer(string $message): ?array
    {
        if (!$this->matches($message)) {
            return null;
        }

        $result = ['mode' => 'guided', 'checks' => [], 'sources' => []];
        $module = Schema::hasTable('modenadisable') ? DB::table('modenadisable')->first() : null;
        if ((int) ($module->auditmanagement ?? 0) !== 1 || !app(AuditModuleAccess::class)->browse()) {
            return $result + ['answer' => 'Audit history lookup requires access to the Audit Management register.'];
        }

        $departments = DB::table('departments')->get(['id', 'departmentname'])->filter(function ($department) use ($message) {
            return $department->departmentname && preg_match('/(?<![\p{L}\p{N}])'.preg_quote($department->departmentname, '/').'(?![\p{L}\p{N}])/iu', $message);
        });
        if ($departments->count() !== 1) {
            return $result + ['answer' => 'Specify one department, for example “Show open findings from the last Procurement audit.”'];
        }

        $department = $departments->first();
        $audit = $this->latestForDepartment((int) $department->id);
        if (!$audit) {
            return $result + ['answer' => 'I found no previous audit in the register for '.$department->departmentname.'.'];
        }

        $result['sources'][] = ['reference' => $audit->aud_id, 'title' => $department->departmentname, 'module' => 'Audit Management',
            'status' => $audit->status, 'url' => route('audit.record', $audit->id)];
        $result['answer'] = 'The latest past audit for '.$department->departmentname.' is '.$audit->aud_id.' dated '.$audit->date.'.';
        if (!Schema::hasTable('issues') || !Schema::hasColumn('issues', 'auditid')) {
            $result['answer'] .= ' Finding status is unavailable.';
            return $result;
        }

        $findings = DB::table('issues')->where('auditid', $audit->id)->where('category', 'Internal Audit')->where('status', 'open');
        if (Schema::hasColumn('issues', 'deleted_at')) {
            $findings->whereNull('deleted_at');
        }
        $total = $findings->count();
        $result['answer'] .= ' Open findings in the register: '.$total.($total > 8 ? '. Showing the eight newest.' : '.');
        foreach ($findings->orderByDesc('id')->limit(8)->get() as $finding) {
            $result['sources'][] = ['reference' => $finding->issueid ?: '#'.$finding->id, 'title' => $finding->title ?: 'Audit finding',
                'module' => 'Audit Management', 'status' => $finding->processstage ?: $finding->status, 'due' => $finding->duedate,
                'url' => route('user.actionsystem.detailopen', $finding->id)];
        }

        return $result;
    }
}
