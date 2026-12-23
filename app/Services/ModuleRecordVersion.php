<?php
namespace App\Services;
class ModuleRecordVersion
{
 public function token($record): string{
  $data=is_object($record)&&method_exists($record,'getRawOriginal')?$record->getRawOriginal():(array)$record;
  if(isset($data['Oid'])&&\Illuminate\Support\Facades\Schema::hasTable('objreport'))$data['_reported_periods']=\Illuminate\Support\Facades\DB::table('objreport')->where('Oid',$data['Oid'])->orderBy('slno')->get()->all();
  ksort($data);
  return hash_hmac('sha256',json_encode($data,JSON_UNESCAPED_UNICODE|JSON_PRESERVE_ZERO_FRACTION),(string)config('app.key'));
 }
}
