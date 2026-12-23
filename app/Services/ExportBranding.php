<?php
namespace App\Services;

use App\ClientDetail;
use Illuminate\Support\Facades\Schema;

/** Company-owned branding only; never fetch remote logos or use a vendor logo as a fallback. */
class ExportBranding
{
 public function resolve($details=null):array
 {
  if(!$details&&Schema::hasTable('client_details'))$details=ClientDetail::first();
  $brand=['name'=>trim((string)($details->company_name??'')),'logo'=>null,'path'=>null,'url'=>null,'width'=>0,'height'=>0];
  $file=(string)($details->client_logo??'');if(!$file||basename($file)!==$file)return $brand;
  $base=realpath(public_path('storage/clientlogos'));$path=realpath(public_path('storage/clientlogos/'.$file));
  if(!$base||!$path||strpos($path,$base.DIRECTORY_SEPARATOR)!==0||!is_file($path)||!is_readable($path)||filesize($path)>10*1024*1024)return $brand;
  $info=@getimagesize($path);if(!$info||!in_array($info['mime'],['image/png','image/jpeg','image/gif','image/webp','image/bmp','image/x-ms-bmp'],true))return $brand;
  $bytes=@file_get_contents($path);if($bytes===false)return $brand;$mime=$info['mime'];$brand['width']=$info[0];$brand['height']=$info[1];
  if($info[0]*$info[1]>24000000)return $brand;
  if(!in_array($mime,['image/png','image/jpeg'],true)||$info[0]>600||$info[1]>240){
   if(!function_exists('imagecreatefromstring'))return $brand;$image=@imagecreatefromstring($bytes);if(!$image)return $brand;
   $scale=min(1,600/$info[0],240/$info[1]);if($scale<1){$resized=imagecreatetruecolor(max(1,(int)round($info[0]*$scale)),max(1,(int)round($info[1]*$scale)));imagealphablending($resized,false);imagesavealpha($resized,true);imagecopyresampled($resized,$image,0,0,0,0,imagesx($resized),imagesy($resized),$info[0],$info[1]);imagedestroy($image);$image=$resized;}$brand['width']=imagesx($image);$brand['height']=imagesy($image);
   ob_start();imagepng($image);$bytes=ob_get_clean();imagedestroy($image);$mime='image/png';
   $directory=storage_path('app/export-branding');
   $normalized=$directory.'/'.hash('sha256',$bytes).'.png';
   $path=null;
   if (is_dir($directory)||@mkdir($directory,0755,true)||is_dir($directory)) {
    if (is_readable($normalized)||@file_put_contents($normalized,$bytes,LOCK_EX)===strlen($bytes)) $path=$normalized;
   }
  }
  $brand['path']=$path;$brand['logo']='data:'.$mime.';base64,'.base64_encode($bytes);$brand['url']=asset('storage/clientlogos/'.rawurlencode($file));return $brand;
 }
}
