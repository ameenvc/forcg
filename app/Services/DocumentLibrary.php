<?php
namespace App\Services;

use App\Masterdoc;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/** Links existing library files without copying, renaming or moving their storage. */
class DocumentLibrary
{
    public function ready(): bool{return Schema::hasTable('document_library_links');}
    public function roots(): array
    {
        $roots=config('elfinder.roots')?:[];
        if(!$roots)foreach((array)config('elfinder.dir',[]) as $dir){$root=['driver'=>'LocalFileSystem','path'=>public_path($dir),'URL'=>url($dir),'accessControl'=>config('elfinder.access')];if($dir==='storage/documents'){$root['alias']='Request attachments';$root['attributes']=[['pattern'=>'/.*/','read'=>true,'write'=>false,'locked'=>true]];}else if($dir==='files')$root['alias']='Document library';$roots[]=$root;}
        foreach($roots as $index=>&$root){$root=array_merge(config('elfinder.root_options',[]),$root);$root['checkSubfolders']=false;$root['uploadOverwrite']=false;$root['copyOverwrite']=false;$root['copyJoin']=false;if(!isset($root['id']))$root['id']=$index+1;}unset($root);return $roots;
    }
    public function engine(){return new \elFinder(array_merge(config('elfinder.options',[]),['roots'=>$this->roots()]));}
    public function locate(string $hash, bool $directory = false): array
    {
        $engine=$this->engine();$result=$engine->exec('info',['targets'=>[$hash]]);$info=$result['files'][0]??null;
        abort_unless($info&&!empty($info['read'])&&empty($info['hidden']),404,'The selected file is unavailable.');
        abort_if(!$directory&&($info['mime']??'')==='directory',422,'Choose files, not folders.');
        $real=realpath($engine->realpath($hash)?:'');abort_unless($real,404);
        foreach($this->roots() as $index=>$root){if(($root['driver']??'')!=='LocalFileSystem')continue;$base=realpath($root['path']);if($base&&strpos($real,$base.DIRECTORY_SEPARATOR)===0){$path=str_replace(DIRECTORY_SEPARATOR,'/',substr($real,strlen($base)+1));abort_if(preg_match('~(^|/)\.~',$path),404);return ['root_key'=>'root:'.$index,'path'=>$path,'real'=>$real,'name'=>basename($real),'mime'=>$info['mime'],'hash'=>$hash];}}
        abort(404,'This file is outside the configured document library.');
    }
    public function resolve($link): ?string
    {
        if(!preg_match('/^root:([0-9]+)$/',$link->root_key,$match))return null;$root=$this->roots()[(int)$match[1]]??null;if(!$root||($root['driver']??'')!=='LocalFileSystem')return null;
        if(preg_match('~(^|/)(?:\.|\.\.)[^/]*(?:/|$)~',$link->path))return null;
        $base=realpath($root['path']);if(!$base)return null;$path=realpath($base.DIRECTORY_SEPARATOR.$link->path);
        return $path&&is_file($path)&&is_readable($path)&&strpos($path,$base.DIRECTORY_SEPARATOR)===0?$path:null;
    }
    private function previewable(string $path): bool{return in_array(mime_content_type($path),['application/pdf','image/png','image/jpeg','image/gif','image/webp','text/plain'],true);}
    private function contentViewable(string $path): bool{return in_array(strtolower(pathinfo($path,PATHINFO_EXTENSION)),['doc','docx','rtf','odt','pptx','xls','xlsx','ods','csv','tsv','txt','md','markdown','log'],true);}
    public function legacyNames($record): array
    {
        return array_values(array_filter(array_map('trim',explode(',',(string)$record->documents)),function($name){return $name!==''&&$name!=='NULL'&&basename($name)===$name&&$name[0]!=='.';}));
    }
    public function legacyPath(string $name): ?string
    {
        $base=realpath(public_path('storage/documents'));$path=realpath(public_path('storage/documents/'.$name));return $base&&$path&&is_file($path)&&is_readable($path)&&strpos($path,$base.DIRECTORY_SEPARATOR)===0?$path:null;
    }
    public function counts($records): array
    {
        $counts=$this->ready()?DB::table('document_library_links')->whereIn('masterdoc_id',$records->pluck('id'))->select('masterdoc_id',DB::raw('COUNT(*) as total'))->groupBy('masterdoc_id')->pluck('total','masterdoc_id')->all():[];
        foreach($records as $record)$counts[$record->id]=($counts[$record->id]??0)+count($this->legacyNames($record))+(int) filled($record->issued_file_path);return $counts;
    }
    public function files(int $id): array
    {
        $record=Masterdoc::findOrFail($id);$files=[];
        foreach($this->legacyNames($record) as $index=>$name){$path=$this->legacyPath($name);$files[]=['id'=>'legacy-'.$index,'name'=>$name,'path'=>'Request attachments/'.$name,'available'=>(bool)$path,'mime'=>$path?mime_content_type($path):null,'size'=>$path?filesize($path):null,'download'=>route('doc.master.attachment',[$id,$index]),'preview'=>$path&&$this->previewable($path)?route('doc.master.attachment',[$id,$index,'preview'=>1]):null,'view'=>$path&&$this->contentViewable($path)?route('doc.master.attachment',[$id,$index,'view'=>1]):null,'unlink'=>null];}
        if ($record->issued_file_path) {
            $disk = Storage::disk('local');
            $available = $disk->exists($record->issued_file_path);
            $files[] = [
                'id' => 'issued',
                'name' => $record->issued_file_name ?: 'Issued document',
                'path' => 'Issued copy at registration',
                'available' => $available,
                'mime' => null,
                'size' => $available ? $disk->size($record->issued_file_path) : null,
                'download' => route('doc.master.issued-file', $id),
                'preview' => null,
                'view' => null,
                'unlink' => null,
            ];
        }
        if(!$this->ready())return $files;
        return array_merge($files,DB::table('document_library_links')->where('masterdoc_id',$id)->orderBy('id')->get()->map(function($link){$path=$this->resolve($link);return ['id'=>$link->id,'name'=>basename($link->path),'path'=>$link->path,'available'=>(bool)$path,'mime'=>$path?mime_content_type($path):null,'size'=>$path?filesize($path):null,'download'=>route('doc.master.file.download',[$link->masterdoc_id,$link->id]),'preview'=>$path&&$this->previewable($path)?route('doc.master.file.preview',[$link->masterdoc_id,$link->id]):null,'view'=>$path&&$this->contentViewable($path)?route('doc.master.file.view',[$link->masterdoc_id,$link->id]):null,'unlink'=>route('doc.master.file.unlink',[$link->masterdoc_id,$link->id])];})->all());
    }
    public function hasLinksUnder(array $file): bool
    {
        if(!$this->ready())return false;foreach(DB::table('document_library_links')->where('root_key',$file['root_key'])->pluck('path') as $path)if($path===$file['path']||strpos($path,$file['path'].'/')===0)return true;return false;
    }
    public function attach(int $id,array $hashes,$actor): array
    {
        Masterdoc::findOrFail($id);abort_unless($this->ready(),503,'File linking is temporarily unavailable. Please contact your administrator.');
        $files=array_map(function($hash){return $this->locate($hash);},array_unique($hashes));
        $record=Masterdoc::findOrFail($id);$legacy=array_filter(array_map(function($name){return $this->legacyPath($name);},$this->legacyNames($record)));$files=array_values(array_filter($files,function($file)use($legacy){return !in_array($file['real'],$legacy,true);}));
        DB::transaction(function()use($files,$id,$actor){foreach($files as $file){$key=hash('sha256',$file['root_key'].'/'.$file['path']);if(!DB::table('document_library_links')->where('masterdoc_id',$id)->where('path_key',$key)->exists())DB::table('document_library_links')->insert(['masterdoc_id'=>$id,'root_key'=>$file['root_key'],'path'=>$file['path'],'path_key'=>$key,'linked_by'=>$actor->id,'created_at'=>now(),'updated_at'=>now()]);}});
        return $this->files($id);
    }
    /** Retain associations when the library renames or moves one file/folder. */
    public function relocate(array $before,array $after): void
    {
        if(Schema::hasTable('document_folder_colours'))DB::transaction(function()use($before,$after){foreach(DB::table('document_folder_colours')->where('root_key',$before['root_key'])->get() as $style){if($style->path!==$before['path']&&strpos($style->path,$before['path'].'/')!==0)continue;$path=$after['path'].substr($style->path,strlen($before['path']));$key=hash('sha256',$after['root_key'].'/'.$path);DB::table('document_folder_colours')->where('path_key',$key)->where('id','!=',$style->id)->delete();DB::table('document_folder_colours')->where('id',$style->id)->update(['root_key'=>$after['root_key'],'path'=>$path,'path_key'=>$key,'updated_at'=>now()]);}});
        if(!$this->ready())return;
        DB::transaction(function()use($before,$after){foreach(DB::table('document_library_links')->where('root_key',$before['root_key'])->get() as $link){if($link->path!==$before['path']&&strpos($link->path,$before['path'].'/')!==0)continue;$path=$after['path'].substr($link->path,strlen($before['path']));$key=hash('sha256',$after['root_key'].'/'.$path);$duplicate=DB::table('document_library_links')->where('masterdoc_id',$link->masterdoc_id)->where('path_key',$key)->where('id','!=',$link->id)->exists();$query=DB::table('document_library_links')->where('id',$link->id);if($duplicate)$query->delete();else $query->update(['root_key'=>$after['root_key'],'path'=>$path,'path_key'=>$key,'updated_at'=>now()]);}});
    }
}
