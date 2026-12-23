<?php
namespace App\Services;

use App\Compliance;
use App\LicensePermit;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ComplianceWorkspace
{
    /** Stable display reference, matching audit's primary-key numbering method. */
    public static function legalReference($record): string
    {
        $id = $record->Cid ?? null;
        return $id ? 'LEG-'.str_pad((string)$id, 6, '0', STR_PAD_LEFT) : (string)($record->auth_id ?? 'Not recorded');
    }

    /** Match the register's existing visibility rules, without its notification side effects. */
    public function legalRecords($actor)
    {
        $coordinator = DB::table('legalcoordinators')->where('email', $actor->email)->exists();
        $query = Compliance::with(['regulatory','legalDocuments','legalCoordinator','dep','responsible']);
        if ($coordinator) return $query->whereIn('Hidden', ['0','1'])->orderByDesc('Cid')->get();
        return $query->where(function ($q) {
            $q->where(function ($public) { $public->where('Hidden', '0')->where('visibleto', 'NULL'); })
                ->orWhere(function ($private) { $private->where('Hidden', '1')->whereNotNull('visibleto'); });
        })->orderByDesc('Cid')->get()->filter(function ($row) use ($actor) {
            return (string)$row->Hidden === '0' || in_array($actor->email, explode(',', (string)$row->visibleto), true);
        })->values();
    }

    public function licenceRenewals($licences): array
    {
        $today = Carbon::today();
        $buckets = array_fill_keys(['Expired', 'Due in 0–30 days', 'Due in 31–90 days',
            'Due in 91–180 days', 'Due after 180 days', 'Missing / invalid date'], 0);
        foreach ($licences as $licence) {
            $details = $this->licenceExpiry($licence->expirydate, $today);
            $buckets[$details['label']]++;
        }
        return [
            'buckets' => $buckets, 'expired' => $buckets['Expired'], 'due30' => $buckets['Due in 0–30 days'],
            'due90' => $buckets['Due in 0–30 days'] + $buckets['Due in 31–90 days'],
            'missing' => $buckets['Missing / invalid date'], 'as_of' => $today->format('d M Y'),
        ];
    }

    public function licenceExpiry($value, Carbon $today): array
    {
        $raw = trim((string) $value);
        $date = null;
        try {
            $parsed = Carbon::createFromFormat('!Y-m-d', $raw, $today->getTimezone());
            if ($parsed && $parsed->format('Y-m-d') === $raw) $date = $parsed;
        } catch (\Exception $error) {
            // Invalid or absent dates belong in the missing-date queue.
        }

        $days = $date ? (int) $today->diffInDays($date, false) : null;
        if ($days === null) $label = 'Missing / invalid date';
        elseif ($days < 0) $label = 'Expired';
        elseif ($days <= 30) $label = 'Due in 0–30 days';
        elseif ($days <= 90) $label = 'Due in 31–90 days';
        elseif ($days <= 180) $label = 'Due in 91–180 days';
        else $label = 'Due after 180 days';

        return ['days' => $days, 'date' => $date, 'label' => $label];
    }

    public function filterLicenceRenewals($licences, string $filter, ?Carbon $today = null)
    {
        $today = $today ?? Carbon::today();
        return $licences->filter(function ($licence) use ($filter, $today) {
            $days = $this->licenceExpiry($licence->expirydate, $today)['days'];
            if ($filter === 'missing') return $days === null;
            if ($days === null) return false;
            if ($filter === 'expired') return $days < 0;
            return $days >= 0 && $days <= ($filter === 'due30' ? 30 : 90);
        })->values();
    }

    public function licenses() { return LicensePermit::where('is_deleted', false)->orderByDesc('created_at')->get(); }

    public function label($status): string
    {
        if (in_array($status, ['Under Review','Awaiting Compliance Evaluation','Complied, Under Review','Not Complied, Under Review','Partially Complied, Under Review','Need improvement','Compliance Evaluation due'], true)) return 'Draft under review';
        return $status === 'Complied' ? 'Evaluation completed' : ($status ?: 'Not recorded');
    }

    public function report($records, string $kind, bool $detail = false): array
    {
        if ($kind === 'licenses') {
            $users = DB::table('users')->pluck('name', 'id');
            $headings = ['ID','Licence / permit','Number','Responsible people','Effective date','Expiry date','Status'];
            $rows = $records->map(function ($r) use ($users) {
                $names = collect(explode(',', (string)$r->responsible))->map(function ($id) use ($users) { return $users[$id] ?? ''; })->filter()->implode(', ');
                return [$r->compliance_auth_id,$r->name,$r->licensenumber,$names,$r->effectivedate,$r->expirydate,$r->status];
            })->all();
        } else {
            $headings = ['ID','Title','Regulatory authority','Legal document','Department','Responsible person','Status'];
            $rows = $records->map(function ($r) {
                return [self::legalReference($r),$r->regulation,$r->regulatory->name ?? '',$r->legalDocuments->name ?? '',$r->dep->departmentname ?? '',$r->responsible->name ?? '',$this->label($r->comp_status)];
            })->all();
        }
        $report = ['title'=>$kind === 'licenses' ? 'Licences and permits' : 'Legal register','subtitle'=>'Exported '.now()->format('d M Y H:i').' · '.count($rows).' records','sections'=>[['title'=>'Register records','headings'=>$headings,'rows'=>$rows]]];
        if ($detail && $kind === 'legal' && $records->count() === 1) {
            $record = $records->first();
            $report['title'] = 'Legal requirement';
            $report['reference'] = self::legalReference($record);
            $report['facts'] = ['Version / year / date'=>$record->version,'Evaluation frequency'=>$record->frequency,'Legal coordinator'=>$record->legalCoordinator->name ?? 'Not recorded','Created'=>$record->created_at];
            $report['sections'][] = ['title'=>'Requirement','text'=>$record->requirement ?: 'Not recorded'];
            $report['sections'][] = ['title'=>'Supporting details','headings'=>['Field','Recorded value'],'rows'=>[['Related risks',$record->aspect],['Attachments',$record->file],['Recorded feedback',$record->reason],['Draft reviewed',$record->draft_reviewed_at],['Evaluation reviewed',$record->review_evaluation_date]]];
            $report['sections'][] = ['title'=>'Linked licences and permits','headings'=>['Licence / permit','Number','Expiry date','Status'],'rows'=>$record->licensePermits->map(function ($licence) { return [$licence->name,$licence->licensenumber,$licence->expirydate,$licence->status]; })->all()];
            $histories = \App\CompliancePeriodicEvaluationHistory::with('periodicEvaluationBy')->where('compliance_id',$record->Cid)->orderByDesc('id')->get();
            $report['sections'][] = ['title'=>'Periodic evaluation history','headings'=>['Previous status','Recorded outcome','Date','Evaluated by'],'rows'=>$histories->map(function ($history) { return [$this->label($history->old_status),$this->label($history->new_status),$history->periodic_evaluation_at,$history->periodicEvaluationBy->name ?? $history->periodic_evaluation_by]; })->all()];
        }
        return $report;
    }
}
