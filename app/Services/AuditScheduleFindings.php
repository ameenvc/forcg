<?php
namespace App\Services;

use App\Issue;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditScheduleFindings
{
    private $authors=[];
    public function canAuthor(): bool
    {
        if (Auth::guard('admin')->check()) return true;
        $key=(string)Auth::id();
        if (array_key_exists($key,$this->authors)) return $this->authors[$key];
        foreach (['auditors','representatives','issuereviewers','internalaudits'] as $table) if (Auth::user() && Schema::hasTable($table) && DB::table($table)->where('email',Auth::user()->email)->exists()) return $this->authors[$key]=true;
        return $this->authors[$key]=false;
    }

    public function canCreate($audit): bool
    {
        return ($audit->archived??'NO')!=='YES' && !in_array(strtolower((string)$audit->status),['permanently closed','closed'],true) && $this->canAuthor() && app(AuditModuleAccess::class)->record($audit);
    }

    public function creationBlockedReason($audit): string
    {
        if (($audit->archived??'NO')==='YES') return 'Archived audit: NCRs cannot be added.';
        if (in_array(strtolower((string)$audit->status),['permanently closed','closed'],true)) return 'This audit is closed and retained for reference.';
        return 'An authorized auditor, audit coordinator, representative or issue reviewer with access to this schedule must add the NCR.';
    }

    public function forSchedule($id): array
    {
        $findings=Schema::hasTable('issues')&&Schema::hasColumn('issues','auditid')?Issue::where('category','Internal Audit')->where('auditid',$id)->orderByDesc('id')->get():collect();
        $counts=['Awaiting response'=>0,'Action-plan review'=>0,'Department-head review'=>0,'Implementation'=>0,'Effectiveness & closure'=>0,'Closed'=>0];
        foreach ($findings as $finding) {
            if (in_array(strtolower((string)$finding->status),['closed','closed after due'],true)||in_array(strtolower((string)$finding->processstage),['closed','accomplished','closed after due'],true)) $key='Closed';
            elseif ($finding->processstage==='Actions Proposed') $key='Action-plan review';
            elseif ($finding->processstage==='HOD Review awaiting') $key='Department-head review';
            elseif ($finding->processstage==='Actions Completed'&&$finding->impl_status==='Completed-100%') $key='Effectiveness & closure';
            elseif (in_array($finding->processstage,AuditFindingActions::IMPLEMENTATION,true)) $key='Implementation';
            else $key='Awaiting response';
            $counts[$key]++;
        }
        $total=$findings->count();
        return ['findings'=>$findings,'counts'=>$counts,'total'=>$total,'closed'=>$counts['Closed'],'open'=>$total-$counts['Closed'],'percent'=>$total?(int)round($counts['Closed']*100/$total):0];
    }
}
