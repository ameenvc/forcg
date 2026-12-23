<?php
namespace App\Services;

use App\Objective;
use App\User;
use App\Admin;

class ObjectiveViewData
{
    public function forRecord(Objective $objective): array
    {
        $tokens=[];
        foreach (['approver','responsibility','reviewers','new_reviewedby','reviewed_by','new_approvedby','approved_by','new_postedby','postedby'] as $key) {
            $tokens=array_merge($tokens,explode(',',(string)$objective->$key));
        }
        $tokens=array_values(array_unique(array_filter(array_map('trim',$tokens))));
        $userFields=['id','name','email','employeeid'];
        if(\Illuminate\Support\Facades\Schema::hasColumn('users','profile_picture'))$userFields[]='profile_picture';
        $users=$tokens ? User::whereIn('id',array_filter($tokens,'is_numeric'))->orWhereIn('email',$tokens)->orWhereIn('employeeid',$tokens)->orWhereIn('name',$tokens)->get($userFields) : collect();
        $admins=$tokens ? Admin::whereIn('employeeid',$tokens)->get(['name','employeeid']) : collect();
        $record = $this->present($objective, $users->concat($admins));
        $history = app(ModuleHistory::class)->forRecord('objectives', (int) $objective->Oid);
        $record['change_events'] = $history;
        $creation = $history->last(fn ($event) => $event->action === 'objective_created');
        if ($creation) {
            $record['creator'] = $creation->actor;
            $record['created_at'] = self::historyDate($creation->created_at);
        }
        $submissionReset = $history->first(function ($event) {
            return $event->action === 'objective_resubmitted'
                || (($event->fields['status']['after'] ?? null) === 'Review Pending'
                    && ($event->fields['status']['before'] ?? null) !== 'Review Pending'
                    && !in_array($event->action, ['objective_reviewed'], true));
        });
        foreach (['reviewed' => 'objective_reviewed', 'approved' => 'objective_approval_decision'] as $key => $action) {
            $record[$key.'_label'] = $key === 'reviewed' ? 'Reviewed by' : 'Approved by';
            $record[$key.'_context'] = null;
            $event = $history->firstWhere('action', $action);
            if (!$event) {
                if ($key === 'approved' && $record['approved'] !== 'Not recorded' && $objective->status === 'Rejected') {
                    $record['approved_label'] = 'Approval decision by';
                }
                continue;
            }

            $record[$key] = $event->actor;
            $record[$key.'_at'] = self::historyDate($event->created_at);
            if (($event->fields['status']['after'] ?? null) === 'Rejected') {
                if ($key === 'approved') $record['approved_label'] = 'Approval decision by';
                $record[$key.'_context'] = 'Changes requested';
            }
            if ($submissionReset && $event->id < $submissionReset->id) {
                $record[$key.'_context'] = $record[$key.'_context'] ? $record[$key.'_context'].' · Previous submission' : 'Previous submission';
            }
        }
        return $record;
    }

    public function present(Objective $objective, $people): array
    {
        $names=function($raw,$kind='identity') use($people) {
            return collect(explode(',',(string)$raw))->map(function($token) use($people,$kind){
                $token=trim($token);if($token==='')return null;
                $person=$people->first(function($person)use($token,$kind){
                    if($kind==='id')return (string)$person->id===$token;
                    if($kind==='employee')return (string)$person->employeeid===$token;
                    return in_array($token,[(string)$person->email,(string)$person->name,(string)$person->id],true);
                });
                return $person ? $person->name : $token;
            })->filter()->unique()->implode(', ');
        };
        $profiles=function($raw,$kind='identity')use($people){
            return collect(explode(',',(string)$raw))->map(function($token)use($people,$kind){
                $token=trim($token);if($token==='')return null;
                $person=$people->first(function($person)use($token,$kind){
                    if($kind==='id')return (string)($person->id??'')===$token;
                    return in_array($token,[(string)($person->email??''),(string)($person->name??''),(string)($person->id??'')],true);
                });
                $name=trim((string)($person->name??''))?:$token;$words=preg_split('/\s+/u',trim($name));
                $initials=mb_strtoupper(mb_substr($words[0],0,1).(count($words)>1?mb_substr(end($words),0,1):mb_substr($words[0],1,1)));
                return ['name'=>$name,'initials'=>$initials,'photo'=>$person?$this->photo($person->profile_picture??null):null];
            })->filter()->unique('name')->values()->all();
        };
        $date = [self::class, 'historyDate'];
        $reviewers=$names($objective->reviewers,'id');
        $reviewedIds=array_filter(array_map('trim',explode(',',(string)$objective->new_reviewedby)));
        $reviewed=$reviewedIds ? $names(end($reviewedIds),'id') : $names($objective->reviewed_by,'employee');
        if ($objective->status === 'Resubmit') $reviewed = '';
        $approved = in_array($objective->status, ['Approved', 'Rejected', 'Closed'], true)
            ? $names($objective->new_approvedby ?: $objective->approved_by, $objective->new_approvedby ? 'id' : 'employee') : '';
        $dates=array_filter(explode(',',(string)$objective->reviewed_at));
        $files=collect(explode(',',(string)$objective->files))->map('trim')->filter()->filter(function($file){return basename($file)===$file && $file!=='.' && $file!=='..';})->values();
        return ['people'=>['owners'=>$profiles($objective->responsibility),'reviewers'=>$profiles($objective->reviewers,'id'),'approver'=>$profiles($objective->approver,'id')],'owners'=>$names($objective->responsibility) ?: 'Not assigned','reviewers'=>$reviewers ?: 'Not assigned','reviewed'=>$reviewed ?: 'Not recorded','approver'=>optional($objective->approverDetails)->name ?: 'Not assigned','creator'=>$names($objective->new_postedby ?: $objective->postedby,$objective->new_postedby ? 'id' : 'employee') ?: 'Not recorded','approved'=>$approved ?: 'Not recorded','created_at'=>$date(($objective->getAttributes()['created_at'] ?? null)),'reviewed_at'=>$date($reviewed && $dates ? end($dates) : null),'approved_at'=>$date($approved ? $objective->approved_at : null),'fromdate'=>$date($objective->fromdate),'todate'=>$date($objective->todate),'tardate'=>$date($objective->tardate),'files'=>$files];
    }

    public static function historyDate($raw): string
    {
        $raw = trim((string) $raw);
        if ($raw === '') return 'Not recorded';
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d', 'd-m-Y h:i:s A', 'd-m-Y H:i:s', 'd-m-Y', 'Y-m-d\\TH:i:sP'] as $format) {
            $value = \DateTimeImmutable::createFromFormat('!'.$format, $raw);
            if ($value && strcasecmp($value->format($format), $raw) === 0) {
                return $value->format(strpos($format, 'i') !== false ? 'd M Y · H:i' : 'd M Y');
            }
        }
        return $raw;
    }

    private function photo($filename): ?string
    {
        if(!is_string($filename)||$filename===''||basename($filename)!==$filename||!preg_match('/\.(png|jpe?g|webp|gif)$/i',$filename))return null;
        $root=realpath(public_path('storage/profile'));$path=realpath(public_path('storage/profile/'.$filename));
        if(!$root||!$path||!is_file($path)||strpos($path,$root.DIRECTORY_SEPARATOR)!==0)return null;
        return asset('storage/profile/'.rawurlencode($filename));
    }
}
