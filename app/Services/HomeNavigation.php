<?php
namespace App\Services;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route;

/** One permission-aware directory for home shortcuts and All modules. */
class HomeNavigation
{
 private function gates():array{
  if(!(Auth::user() instanceof \App\User)||!Schema::hasTable('user_gates'))return [];
  return DB::table('user_gates')->where('users_id',Auth::id())->pluck('key')->all();
 }
 public function dashboardAllowed():bool{return Auth::guard('admin')->check()||(Auth::user() instanceof \App\User&&(bool)array_intersect(['enable-all','enable-dashboard'],$this->gates()));}
 public function landing():string{
  if(Auth::user() instanceof \App\SuperAdmin)return route('superadmin.successlogin');
  return $this->dashboardAllowed()?route('user.successlogin'):route('user.my-board');
 }
 public function catalog():array{
  if(!(Auth::user() instanceof \App\User)&&!Auth::guard('admin')->check())return [];
  $flags=Schema::hasTable('modenadisable')?DB::table('modenadisable')->first():null;$gates=$this->gates();$all=Auth::guard('admin')->check()||in_array('enable-all',$gates,true);$items=[];
  foreach(config('my_board.modules',[]) as $key=>$meta){$definition=config('module_directory.'.$key);if(!$definition||!$flags||(int)($flags->$key??0)!==1||(!$all&&!in_array($definition[0],$gates,true))||!Route::has($meta[1]))continue;
   $category=in_array($meta[3],['Safety','Environment'],true)?'HSE & sustainability':($meta[3]==='People'?'People & culture':($meta[3]==='Governance'?'Governance & compliance':$meta[3]));
   $items[]=['key'=>$key,'name'=>$meta[0],'url'=>route($meta[1]),'icon'=>$meta[2],'category'=>$category,'description'=>$definition[1]];
  }
  $trial = app(EmergencyResponseTrial::class);
  if ($flags && (int) ($flags->emergencyresponse ?? 0) === 0 && $trial->ready() && Route::has('emergency.trial')) {
   $mode = $trial->mode();
   if (in_array($mode, ['preview', 'trial'], true)) {
    $items[] = ['key'=>'emergencyresponse','name'=>'Emergency Response','url'=>route('emergency.trial'),
     'icon'=>'fa-fire-extinguisher','category'=>'HSE & sustainability',
     'description'=>$mode === 'trial' ? 'Trial access · Up to five emergency scenarios.' : 'Preview · Request Emergency Response access.'];
   }
  }
  usort($items,function($a,$b){return strcasecmp($a['name'],$b['name']);});
  if (\App\Tenancy\TenantModules::currentEnabled('esg_scoring')) {
   $items[] = ['key'=>'esg_scoring','name'=>'ESG Management','url'=>route('user.score'),
    'icon'=>'fa-star','category'=>'Governance & compliance','description'=>'Open the ESG Scorecard and review supporting evidence.'];
  }
  $items[] = ['key'=>'audit_readiness','name'=>'Audit Readiness','url'=>route('audit.readiness.index'),
   'icon'=>'fa-clipboard-check','category'=>'Governance & compliance',
   'description'=>'Assess audit readiness and identify modules that can help close gaps.'];
  return $items;
 }
 public function preferenceScope():string{$admin=Auth::guard('admin')->check();return hash('sha256',DB::connection()->getDatabaseName().'|'.($admin?'admin':'user').'|'.($admin?Auth::guard('admin')->id():Auth::id()));}
}
