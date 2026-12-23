<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Services\ObjectiveSchedule;
use App\Services\ObjectiveCycleService;
use App\Services\ModuleReminderDelivery;
use App\Mail\ObjectiveResultDue;
class ObjectiveResultReminder extends Command
{
 protected $signature='objectives:remind-results {--dry-run : Count eligible reminders without sending}';
 protected $description='Queue deduplicated reminders for current approved objectives with overdue results.';
 public function handle(){
  $enabled=DB::table('modenadisable')->first();if(!$enabled||(int)($enabled->objectives??0)!==1)return 0;
  if(!Schema::hasTable('module_notification_deliveries')){$this->warn('Run the module workflow migration before enabling reminders.');return 0;}
  $notification=\App\EmailNotification::query()->where(['module'=>'objectives','item'=>'Objective Result Due','is_blocked'=>false])->first();if(!$notification&&!$this->option('dry-run'))return 0;
  $repeatDays=$notification ? $notification->reminderIntervalDays() : 7;
  $users=\App\User::get(['id','name','email']);$queued=0;
  DB::table('objectives')->where('status','Approved')->orderBy('Oid')->chunk(100,function($records)use($users,$repeatDays,&$queued){
   $reports=DB::table('objreport')->whereIn('Oid',$records->pluck('Oid'))->get()->groupBy('Oid');
   foreach($records as $record){$classification=app(ObjectiveCycleService::class)->describe($record);if($classification['period']!=='current'||in_array($classification['lifecycle'],['completed','archived'],true))continue;
    $schedule=app(ObjectiveSchedule::class)->present($record,$reports->get($record->Oid,collect()));$period=$schedule['next'];if(!$period||$period['status']!=='overdue')continue;
    $owners=array_filter(array_map('trim',explode(',',(string)$record->responsibility)));
    foreach($users as $user){if(!array_intersect($owners,[(string)$user->id,$user->email]))continue;
     if($this->option('dry-run')){$queued++;continue;}
     $mail=new ObjectiveResultDue(['name'=>$user->name,'reference'=>$record->objective_id,'objective'=>$record->objectives,'period'=>$period['label'],'due'=>$period['due'],'url'=>url('/user/objectives/add?val='.$record->Oid)]);
     if(app(ModuleReminderDelivery::class)->queue('objectives',$record->Oid,'result-due:'.$period['key'],$user->email,$mail,$repeatDays))$queued++;
    }
   }
  });
  $this->info($queued.($this->option('dry-run')?' eligible reminders.':' reminders queued.'));return 0;
 }
}
