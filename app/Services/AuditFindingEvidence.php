<?php
namespace App\Services;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class AuditFindingEvidence
{
 public function validate(Request $request,bool $reviewer=false){if(!$reviewer&&$request->hasFile('finding_files'))abort(403,'Owners attach implementation evidence; reviewers maintain finding evidence.');$limits=app(AuditUploadLimits::class)->evidence();$file='required|file|max:'.max(1,(int)floor($limits['file_bytes']/1024)).'|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,gif,txt,csv,zip';$request->validate(['finding_files'=>'nullable|array|max:'.$limits['per_field'],'finding_files.*'=>$file,'action_files'=>'nullable|array|max:'.$limits['per_field'],'action_files.*'=>$file,'expected_file_count'=>'nullable|integer|between:0,20']);$uploads=array_merge((array)$request->file('finding_files',[]),(array)$request->file('action_files',[]));if(count($uploads)>$limits['total_files']||array_sum(array_map(function($file){return $file->getSize();},$uploads))>$limits['batch_bytes']||($request->has('expected_file_count')&&(int)$request->expected_file_count!==count($uploads)))throw ValidationException::withMessages(['action_files'=>'Not all files were received or this batch exceeds the upload limit. No files were saved.']);}
 public function store(Request $request,$id,array &$stored){if(!$request->hasFile('finding_files')&&!$request->hasFile('action_files'))return;$directory=public_path('storage/issue_files');if(!is_dir($directory))mkdir($directory,0755,true);foreach(['finding_files'=>['multipleissues','issue_file'],'action_files'=>['multipleactions','action_file']] as $field=>$target)foreach((array)$request->file($field,[]) as $upload){$name=(string)\Illuminate\Support\Str::uuid().'-'.substr(preg_replace('/[^a-zA-Z0-9_-]+/','_',pathinfo(basename($upload->getClientOriginalName()),PATHINFO_FILENAME)),0,140).'.'.$upload->extension();$upload->move($directory,$name);$stored[]=$directory.'/'.$name;DB::table($target[0])->insert(['id'=>$id,$target[1]=>$name]);}}
 public function cleanup(array $stored){foreach($stored as $path)if(is_file($path))unlink($path);}
}
