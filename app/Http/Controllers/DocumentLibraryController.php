<?php
namespace App\Http\Controllers;

use App\Services\DocumentLibrary;
use App\Services\DocumentWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DocumentLibraryController extends Controller
{
    public function __construct(){$this->middleware(['auth:web,admin','mfa']);$this->middleware(function($request,$next){abort_unless(app(DocumentWorkspace::class)->canAccess($request->user()),403);return $next($request);});}
    public function workspace(Request $request){
        $data1=\App\Masterdoc::select('id','docnumber','document')->whereNotIn('status',['Removal Request Approved','Deleted'])->orderBy('docnumber')->get();
        $returnUrl = null;
        $targetRecord = null;
        if ($request->boolean('return_to_record')) {
            $recordId = $request->validate(['files' => 'required|integer|min:1'])['files'];
            $targetRecord = $data1->firstWhere('id', $recordId);
            abort_unless($targetRecord, 404);
            $returnUrl = route('doc.record', ['master', $recordId], false).'#record-files';
        }
        return view('user.document.files',['data1'=>$data1,'libraryStandalone'=>true,'libraryReturnUrl'=>$returnUrl,'libraryTargetRecord'=>$targetRecord,'model'=>\App\ModenaDisable::first()]);
    }
    public function usage(Request $request){
        $data=$request->validate(['refresh'=>'nullable|boolean']);
        try{$usage=app(\App\Services\DocumentStorageUsage::class)->read($request->user(),(bool)($data['refresh']??false));}
        catch(\Throwable $error){report($error);return response()->json(['message'=>'Storage totals are temporarily unavailable. Try again shortly.'],503);}
        return response()->json($usage)->header('Cache-Control','private, no-store');
    }
    public function index(int $id){return response()->json(['files'=>app(DocumentLibrary::class)->files($id),'ready'=>app(DocumentLibrary::class)->ready()]);}
    public function attach(Request $request,int $id){abort_unless(app(DocumentWorkspace::class)->canEdit($request->user()),403);$data=$request->validate(['hashes'=>'required|array|min:1|max:50','hashes.*'=>'required|string|max:4096']);return response()->json(['files'=>app(DocumentLibrary::class)->attach($id,$data['hashes'],$request->user())]);}
    public function unlink(Request $request, int $id, int $file)
    {
        abort_unless(app(DocumentWorkspace::class)->canEdit($request->user()), 403);
        $link = $this->link($id, $file);
        DB::table('document_library_links')->where('id', $link->id)->delete();
        if ($request->expectsJson()) {
            return response()->json(['files' => app(DocumentLibrary::class)->files($id)]);
        }

        return redirect()->to(route('doc.record', ['master', $id]).'#record-files', 303);
    }
    public function download(int $id,int $file){$link=$this->link($id,$file);$path=app(DocumentLibrary::class)->resolve($link);abort_unless($path,404,'This file has been removed from the library.');return response()->download($path,basename($link->path),['X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store']);}
    public function preview(int $id,int $file){$link=$this->link($id,$file);$path=app(DocumentLibrary::class)->resolve($link);abort_unless($path,404);$mime=mime_content_type($path);abort_unless(in_array($mime,['application/pdf','image/png','image/jpeg','image/gif','image/webp','text/plain'],true),415,'Download this file to view it.');return response()->file($path,['Content-Type'=>$mime,'X-Content-Type-Options'=>'nosniff','Content-Security-Policy'=>$mime==='application/pdf'?"default-src 'none'; frame-ancestors 'self'":"sandbox; default-src 'none'; style-src 'unsafe-inline'",'Cache-Control'=>'private, no-store']);}
    public function issuedFile(int $id)
    {
        $record = \App\Masterdoc::findOrFail($id);
        $disk = Storage::disk('local');
        abort_unless($record->issued_file_path && $disk->exists($record->issued_file_path), 404);
        return $disk->download($record->issued_file_path, $record->issued_file_name ?: 'Issued document', [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function attachment(Request $request,int $id,int $index){$library=app(DocumentLibrary::class);$names=$library->legacyNames(\App\Masterdoc::findOrFail($id));abort_unless(isset($names[$index]),404);$path=$library->legacyPath($names[$index]);abort_unless($path,404);if($request->boolean('view'))return $this->documentView($path,$names[$index],$request->boolean('display'));if($request->boolean('preview')){$mime=mime_content_type($path);abort_unless(in_array($mime,['application/pdf','image/png','image/jpeg','image/gif','image/webp','text/plain'],true),415,'Download this file to view it.');return response()->file($path,['Content-Type'=>$mime,'X-Content-Type-Options'=>'nosniff','Content-Security-Policy'=>$mime==='application/pdf'?"default-src 'none'; frame-ancestors 'self'":"sandbox; default-src 'none'; style-src 'unsafe-inline'",'Cache-Control'=>'private, no-store']);}return response()->download($path,$names[$index],['X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store']);}
    public function requestAttachment(int $id,int $index){
        $library=app(DocumentLibrary::class);$record=\App\Dcr::findOrFail($id);$names=$library->legacyNames($record);
        foreach(\App\Multidoc::where('id',$id)->get() as $legacy)foreach($library->legacyNames($legacy) as $name)if(!in_array($name,$names,true))$names[]=$name;
        abort_unless(isset($names[$index]),404);$path=$library->legacyPath($names[$index]);abort_unless($path,404,'This attachment is unavailable.');
        return response()->download($path,$names[$index],['X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store']);
    }
    public function viewFile(Request $request){$data=$request->validate(['hash'=>'required|string|max:4096']);$file=app(DocumentLibrary::class)->locate($data['hash']);return $this->documentView($file['real'],$file['name']);}
    public function viewLinked(Request $request,int $id,int $file){$link=$this->link($id,$file);$path=app(DocumentLibrary::class)->resolve($link);abort_unless($path,404);return $this->documentView($path,basename($link->path),$request->boolean('display'));}
    private function documentView(string $path,string $name,bool $display=false){
        abort_unless(in_array(strtolower(pathinfo($name,PATHINFO_EXTENSION)),['doc','docx','rtf','odt','pptx','xls','xlsx','ods','csv','tsv','txt','md','markdown','log'],true),415,'An in-app content view is not available for this format.');
        abort_if(filesize($path)>20*1024*1024,413,'This file is too large for an in-app content view.');
        $source=new \Illuminate\Http\UploadedFile($path,$name,mime_content_type($path),null,true);$result=app(\App\Services\DocumentContentRecognition::class)->recognize($source,false);
        foreach($result['sections'] as &$section)$section['html']=app(\App\Services\DocumentContentRecognition::class)->safeMarkup($section['html']??'');unset($section);
        $preview = ['name'=>$name,'sections'=>$result['sections'],'note'=>'Content view preserves readable text and tables. Original page layout, drawings and embedded objects may differ.','available'=>(bool)$result['sections']];
        return ($display
            ? response()->view('user.document.file-preview', $preview)
            : response()->json($preview))->header('Cache-Control','private, no-store');
    }
    private function link(int $id,int $file){\App\Masterdoc::findOrFail($id);abort_unless(app(DocumentLibrary::class)->ready(),404);$link=DB::table('document_library_links')->where('masterdoc_id',$id)->where('id',$file)->first();abort_unless($link,404);return $link;}
}
