<?php
namespace App\Services;
class AuditUploadLimits
{
 public static function bytes($value):int{
  $value=trim((string)$value);if($value===''||(float)$value<=0)return 0;$unit=strtolower(substr($value,-1));$factor=['k'=>1024,'m'=>1048576,'g'=>1073741824][$unit]??1;return (int)((float)$value*$factor);
 }
 public function evidence():array{
  $post=self::bytes(ini_get('post_max_size'));$upload=self::bytes(ini_get('upload_max_filesize'));$batch=min(20*1048576,$post?max(1,$post-131072):20*1048576);$file=min(10*1048576,$upload?:10*1048576,$batch);$count=(int)ini_get('max_file_uploads');$count=$count>0?min(20,$count):20;
  return ['file_bytes'=>$file,'batch_bytes'=>$batch,'per_field'=>min(10,$count),'total_files'=>$count,'file_label'=>self::label($file),'batch_label'=>self::label($batch)];
 }
 public static function label($bytes):string{return $bytes>=1048576?rtrim(rtrim(number_format($bytes/1048576,1,'.',''),'0'),'.').' MB':ceil($bytes/1024).' KB';}
}
