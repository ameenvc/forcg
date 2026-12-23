<?php
namespace App\Services;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class AuditModuleAccess
{
 public function enabled():void{$model=Schema::hasTable('modenadisable')?DB::table('modenadisable')->first():null;abort_unless($model&&(int)($model->auditmanagement??0)===1,403,'Audit Management is not enabled.');}
 private function directory($table):bool{return Auth::user()&&Schema::hasTable($table)&&DB::table($table)->where('email',Auth::user()->email)->exists();}
 public function schedule():bool{return Auth::guard('admin')->check()||$this->directory('representatives')||$this->directory('internalaudits');}
 public function browse():bool{return $this->schedule()||(Auth::user() instanceof \App\User&&Schema::hasTable('user_gates')&&DB::table('user_gates')->where('users_id',Auth::id())->whereIn('key',['enable-all','audit-all-pages'])->exists());}
 public function record($record):bool{return $this->browse()||(Auth::user()&&($record->hod===Auth::user()->email||(in_array(Auth::user()->name,array_map('trim',explode(',',(string)($record->contact??''))),true)&&\App\User::where('name',Auth::user()->name)->count()===1)||app(AuditAssignment::class)->matches($record)));}
}
