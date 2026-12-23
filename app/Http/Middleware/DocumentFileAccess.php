<?php
namespace App\Http\Middleware;

use App\Services\DocumentWorkspace;
use Closure;

class DocumentFileAccess
{
    public function handle($request, Closure $next)
    {
        $access=app(DocumentWorkspace::class);$user=$request->user();
        abort_unless($access->canAccess($user),403,'Document management access is required.');
        $commands=[(string)$request->input('cmd')];
        foreach((array)$request->input('cmds',[]) as $command)if(is_array($command))$commands[]=(string)($command['cmd']??'');
        foreach($commands as $command){
            if($command==='rm')abort_unless($access->canDelete($user),403,'Document delete permission is required.');
            if(in_array($command,['rename','mkdir','mkfile','paste','duplicate','put','edit','archive','extract'],true))abort_unless($access->canEdit($user),403,'Document edit permission is required.');
            if(in_array($command,['upload','chmod','netmount','netunmount'],true))abort_unless($access->canControl($user),403,'A document controller must perform this action.');
        }
        if($request->input('cmd')==='upload'){
            $request->validate(['upload'=>'required|array|max:20','upload.*'=>'file|max:20480']);
            foreach($request->file('upload',[]) as $file)abort_if(preg_match('/(?:^\..*|\.(?:php[0-9]*|phtml|phar|cgi|pl|py|sh|exe|dll|com|bat|cmd|asp|aspx|jsp))$/i',$file->getClientOriginalName()),422,'This executable file type cannot be uploaded to the shared library.');
        }
        $library=app(\App\Services\DocumentLibrary::class);$before=[];$command=(string)$request->input('cmd');
        if(in_array('rm',$commands,true)){
            abort_unless($request->isMethod('POST'),405);
            abort_unless($command==='rm'&&count($commands)===1,422,'Delete files using a direct file removal request.');
            $data=$request->validate(['targets'=>'required|array|min:1|max:50','targets.*'=>'required|string|max:4096']);
            foreach(array_unique($data['targets']) as $target){
                $file=$library->locate($target,true);
                abort_if($library->hasLinksUnder($file),409,'This file is linked to a controlled document. Remove its document links before deleting the file.');
            }
        }
        if(($library->ready()||\Illuminate\Support\Facades\Schema::hasTable('document_folder_colours'))&&($command==='rename'||($command==='paste'&&$request->input('cut')))){
            $targets=(array)$request->input('targets',[]);if($request->input('target'))$targets[]=$request->input('target');
            foreach(array_unique($targets) as $target){try{$before[]=$library->locate($target,true);}catch(\Symfony\Component\HttpKernel\Exception\HttpException $error){}}
            if(count($before)>1)foreach($before as $file)abort_if($library->hasLinksUnder($file),422,'Move or rename linked files and folders one at a time to preserve their document associations.');
        }
        if(!config('elfinder.roots'))config(['elfinder.roots'=>$library->roots()]);
        $response=$next($request);
        if(count($before)===1&&method_exists($response,'getContent')){
            $data=json_decode($response->getContent(),true);$added=$data['added']??[];
            if(count($added)===1&&!empty($added[0]['hash'])&&!isset($data['error'])){$after=$library->locate($added[0]['hash'],true);$library->relocate($before[0],$after);}
        }
        return $response;
    }
}
