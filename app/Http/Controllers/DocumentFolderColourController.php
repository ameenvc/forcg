<?php
namespace App\Http\Controllers;
use App\Services\DocumentLibrary;
use App\Services\DocumentWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class DocumentFolderColourController extends Controller
{
 const COLOURS=['amber','blue','purple','green','teal','red','pink','slate'];
 public function __construct(){$this->middleware(['auth:web,admin','mfa']);$this->middleware(function($request,$next){abort_unless(app(DocumentWorkspace::class)->canAccess($request->user()),403);return $next($request);});}
 public function index(Request $request){
  $data=$request->validate(['hashes'=>'nullable|array|max:500','hashes.*'=>'required|string|max:4096']);
  if(!Schema::hasTable('document_folder_colours'))return response()->json(['ready'=>false,'default'=>'amber','colours'=>[]]);
  $colours=[];$keys=[];$global=hash('sha256','global');
  $library=app(DocumentLibrary::class);$roots=$library->roots();$engine=$library->engine();$result=empty($data['hashes'])?[]:$engine->exec('info',['targets'=>$data['hashes']]);
  foreach($result['files']??[] as $file){
   if(($file['mime']??'')!=='directory'||empty($file['read'])||!empty($file['hidden']))continue;
   $raw=$engine->realpath($file['hash']);$real=is_string($raw)&&$raw!==''?realpath($raw):false;if(!$real)continue;
   foreach($roots as $index=>$root){$base=isset($root['path'])?realpath($root['path']):false;if($base&&($real===$base||strpos($real,$base.DIRECTORY_SEPARATOR)===0)){
    $path=str_replace(DIRECTORY_SEPARATOR,'/',ltrim(substr($real,strlen($base)),DIRECTORY_SEPARATOR));$keys[$file['hash']]=hash('sha256','root:'.$index.'/'.$path);break;
   }}
  }
  $styles=DB::table('document_folder_colours')->whereIn('path_key',array_values(array_unique(array_merge([$global],array_values($keys)))))->get(['path_key','colour'])->keyBy('path_key');$default=$styles->get($global);
  foreach($keys as $hash=>$key)if($style=$styles->get($key))$colours[$hash]=$style->colour;
  return response()->json(['ready'=>true,'default'=>$default->colour??'amber','colours'=>$colours])->header('Cache-Control','private, no-store');
 }
 public function store(Request $request){
  $access=app(DocumentWorkspace::class);abort_unless($access->canEdit($request->user()),403,'Document edit permission is required.');
  abort_unless(Schema::hasTable('document_folder_colours'),503,'Folder colours need the latest database migration.');
  $data=$request->validate(['scope'=>'required|in:folder,all','hash'=>'required_if:scope,folder|string|max:4096','colour'=>'required|in:'.implode(',',self::COLOURS),'confirm_all'=>'required_if:scope,all|boolean']);
  $actor=get_class($request->user()).':'.$request->user()->id;$now=now();
  if($data['scope']==='all'){
   abort_unless(!empty($data['confirm_all']),422,'Confirm the change to all folder colours.');
   abort_unless($access->canControl($request->user()),403,'A document controller must change all folder colours.');
   DB::transaction(function()use($data,$actor,$now){DB::table('document_folder_colours')->delete();DB::table('document_folder_colours')->insert(['root_key'=>'*','path'=>'','path_key'=>hash('sha256','global'),'colour'=>$data['colour'],'updated_by'=>$actor,'created_at'=>$now,'updated_at'=>$now]);});
  }else{$file=app(DocumentLibrary::class)->locate($data['hash'],true);abort_unless($file['mime']==='directory',422,'Choose a folder.');$key=hash('sha256',$file['root_key'].'/'.$file['path']);$exists=DB::table('document_folder_colours')->where('path_key',$key)->exists();$values=['root_key'=>$file['root_key'],'path'=>$file['path'],'colour'=>$data['colour'],'updated_by'=>$actor,'updated_at'=>$now];if(!$exists)$values['created_at']=$now;DB::table('document_folder_colours')->updateOrInsert(['path_key'=>$key],$values);}
  return response()->json(['saved'=>true,'colour'=>$data['colour'],'scope'=>$data['scope']]);
 }
}
