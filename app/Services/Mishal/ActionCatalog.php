<?php
namespace App\Services\Mishal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
class ActionCatalog
{
 const TOOLS=['audit.briefing.weekly'=>['auditmanagement','Schedule a weekly overdue audit findings briefing'],'audit.finding.assign'=>['auditmanagement','Reassign an audit finding'],'audit.finding.progress'=>['auditmanagement','Update audit finding progress'],'audit.schedule'=>['auditmanagement','Schedule department audits'],'risk.create'=>['riskmanagement','Register a risk'],'objective.create'=>['objectives','Create an objective'],'mitigation.create'=>['riskmanagement','Plan a mitigation action']];
 public function installed():bool{return Schema::hasTable('mishal_action_runs')&&Schema::hasTable('mishal_action_counters')&&DB::table('mishal_action_counters')->where('key','audit')->exists();}
 public function allowed(string $tool):bool{
  if(!isset(self::TOOLS[$tool]))return false;$flag=self::TOOLS[$tool][0];$model=Schema::hasTable('modenadisable')?DB::table('modenadisable')->first():null;if(!$model||(int)($model->$flag??0)!==1)return false;
  if($tool==='audit.schedule')return Auth::guard('admin')->check()||$this->directory('representatives')||$this->directory('internalaudits');
  if(strpos($tool,'audit.finding.')===0)return Auth::check()||Auth::guard('admin')->check();
  // These legacy create workflows require the signed-in employee record.
  return Auth::user() instanceof \App\User&&!Auth::guard('admin')->check();
 }
 private function directory($table):bool{return Schema::hasTable($table)&&DB::table($table)->where('email',Auth::user()->email)->exists();}
 public function assertAllowed($tool):void{abort_unless(config('mishal.actions_enabled',true)&&$this->allowed($tool),403,'This task is not enabled or you do not have permission to carry it out.');abort_unless($this->installed(),503,'Action planning is not available yet. Contact your administrator.');}
 public function catalog():array{
  if(!config('mishal.actions_enabled',true))return [];
  $items=[];foreach(self::TOOLS as $key=>$meta)if($this->allowed($key))$items[]=['key'=>$key,'label'=>$meta[1],'mode'=>$this->installed()?'execute':'setup_required','module'=>$meta[0]];
  return array_merge($items,$this->workflows());
 }
 public function workflows():array{
  $items=[];
  $flags=Schema::hasTable('modenadisable')?DB::table('modenadisable')->first():null;
  foreach(config('my_board.modules',[]) as $key=>$meta)if($flags&&(int)($flags->$key??0)===1)$items[]=['key'=>'workflow.'.$key,'label'=>$meta[0],'mode'=>'workflow','url'=>Route::has($meta[1])?route($meta[1]):null,'module'=>$key];
  return $items;
 }
 public function intent($message):?string{
  $text=mb_strtolower(trim($message));
  if(preg_match('/\bevery (?:monday|tuesday|wednesday|thursday|friday|saturday|sunday)\b.*\boverdue audit findings\b/s',$text))return 'audit.briefing.weekly';
  $text=preg_replace('/^(?:(?:can|could|would|will) you\s+)?(?:please\s+)?/u','',$text);
  if(!preg_match('/^(?:schedule|arrange|book|plan|create|add|assign|reassign|update|record|register|log|set up)\b/u',$text))return null;
  if(preg_match('/^(?:assign|reassign).{0,100}\b(?:audit finding|finding)\b/s',$text))return 'audit.finding.assign';
  if(preg_match('/^(?:update|record).{0,100}\b(?:audit finding|finding)\b.*\bprogress\b|^(?:update|record).{0,100}\bprogress\b.*\b(?:audit finding|finding)\b/s',$text))return 'audit.finding.progress';
  if(preg_match('/(?:schedule|arrange|book|plan|create).{0,80}audit/s',$text))return 'audit.schedule';
  if(preg_match('/(?:create|add|plan|assign).{0,40}mitigation\b/s',$text))return 'mitigation.create';
  if(preg_match('/(?:create|add|register|log).{0,40}risk\b/s',$text))return 'risk.create';
  if(preg_match('/(?:create|add|set up).{0,40}objective\b/s',$text))return 'objective.create';
  return null;
 }
 public function conversationalDraftAllowed(string $message, string $tool): bool
 {
  if (preg_match('/(?:\b(?:not|never|hypothetical|example|instead of|how to|show me how)\b|[\x27’]t\b)/iu',$message)) return false;
  if ($this->intent($message)===$tool) return true;

  $targets=[
   'audit.schedule'=>'(?:audits?|audit schedule)',
   'risk.create'=>'(?:risks?|risk record)',
   'objective.create'=>'objectives?',
   'mitigation.create'=>'(?:mitigation|treatment)(?: actions?)?',
  ];
  if (!isset($targets[$tool])) return false;
  return preg_match('/^\s*(?:(?:can|could|would)\s+you\s+)?(?:please\s+)?(?:help me\s+)?(?:schedule|arrange|book|prepare|draft|create|add|register|plan|set up)\b[^.!?]{0,100}\b'.$targets[$tool].'\b/iu',$message)===1;
 }

 public function isCancellation(string $message):bool
 {
  return preg_match('/^\s*(?:please\s+)?cancel(?:\s+(?:(?:the|this|current)\s+)?(?:task|draft|plan))?[.!\s]*$/iu',$message)===1;
 }
 public function isCancellationAcknowledgment(string $message):bool
 {
  return preg_match('/^\s*(?:(?:it|the (?:task|draft|plan)) (?:is|was) )?cancell?ed[.!\s]*$/iu',$message)===1;
 }
 public function isCapabilityQuestion(string $message):bool
 {
  return preg_match('/^\s*(?:(?:can|could|do) (?:you|u)|what (?:can|could) (?:you|u)|what tasks can (?:you|u))\s+(?:do|handle|perform|take|help with)(?:\s+(?:tasks?|taks|assignments?|work|in cg(?:\s*bod)?))?[?!.\s]*$/iu',$message)===1;
 }
 public function isQuestion(string $message):bool
 {
  return substr(rtrim($message),-1)==='?' ||
   preg_match('/^\s*(?:(?:how|what|why|when|where|who|which)\s+|(?:can|could|would|will|do|does|did|is|are|should|have)\s+(?:you|u|i|we|it|that|this|there|they)\b)/iu',$message)===1;
 }
 public function adapter($tool){if($tool==='audit.briefing.weekly')return app(WeeklyAuditBriefing::class);if(strpos($tool,'audit.finding.')===0)return app(AuditFindingAction::class);return $tool==='audit.schedule'?app(AuditAction::class):app(ModuleCreateAction::class);}
}
