<?php
namespace App\Services;

use App\Issue;
use App\Mail\ActionResponseNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Scheduled audit finding reminders; eligibility and successful-delivery markers are retained. */
class AuditFindingReminders
{
    private function date($value){try{return $value?Carbon::parse($value):null;}catch(\Throwable $e){return null;}}
    public function process():void
    {
        foreach(['frequency','Monthlyfreq','Weeklyfreq','Dayfreq','postedby'] as $column)if(!Schema::hasColumn('issues',$column))return;
        $today=now()->toDateString();
        Issue::where('category','Internal Audit')->where('status','open')->where('duedate','>',$today)->whereNotNull('frequency')->orderBy('id')->chunkById(200,function($records)use($today){
            foreach($records as $item){
                DB::transaction(function()use($item,$today){
                    $record=Issue::with(['dept','typ','postedBy'])->where('id',$item->id)->lockForUpdate()->first();if(!$record||$record->status!=='open'||$record->duedate<=$today)return;
                    $due=$this->date($record->duedate);if(!$due)return;$monthly=$this->date($record->Monthlyfreq);$weekly=$this->date($record->Weeklyfreq);
                    $updates=[];foreach(array_map('trim',explode(',',(string)$record->frequency)) as $frequency){
                        $column=null;$value=$today;
                        if($frequency==='Monthly'&&$monthly&&$monthly->copy()->addDays(31)->toDateString()===$today)$column='Monthlyfreq';
                        if($frequency==='Weekly'&&$weekly&&$weekly->copy()->addDays(7)->toDateString()===$today)$column='Weeklyfreq';
                        if($frequency==='2 Days Before'&&(string)$record->Dayfreq==='0'&&$due->copy()->subDays(2)->toDateString()===$today){$column='Dayfreq';$value='1';}
                        if(!$column)continue;
                        $recipients=array_values(array_filter(array_map('trim',explode(',',(string)$record->responsibility)),function($email){return filter_var($email,FILTER_VALIDATE_EMAIL);}));if(!$recipients)continue;
                        $data=['id'=>$record->id,'issueid'=>$record->issueid,'name'=>$record->postedBy->name??'Team','type'=>$record->typ->name??'Audit finding','department'=>$record->dept->departmentname??'','app_url'=>rtrim(config('app.url'),'/').'/','duedate'=>$due->format('d/m/Y')];
                        if(ModuleMailer::send($recipients,new ActionResponseNotification($data),'auditmanagement'))$updates[$column]=$value;else \Illuminate\Support\Facades\Session::flash('audit_notification_warning','A scheduled reminder could not be delivered. Contact your administrator about email settings.');
                    }
                    if($updates)$record->update($updates);
                });
            }
        });
    }
}
