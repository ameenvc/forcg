<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\DocumentWorkspace;
use App\Services\GovernanceSampleLibrary;
class GovernanceDocumentationController extends Controller
{
 public function __construct(){$this->middleware(['auth:web,admin','mfa']);$this->middleware(function($request,$next){abort_unless(app(DocumentWorkspace::class)->canAccess($request->user()),403);return $next($request);});}
 private function department(Request $request):int{$d=$request->validate(['department'=>'nullable|integer|exists:departments,id']);return (int)($d['department']??0);}
 private function control(Request $request){abort_unless(app(DocumentWorkspace::class)->canControl($request->user()),403,'A document controller must enable or create procedure drafts.');abort_unless(app(GovernanceSampleLibrary::class)->ready(),503,'Run the department-sample migration first.');}
 public function index(Request $request){$library=app(GovernanceSampleLibrary::class);$department=$this->department($request);$seed=$request->validate(['ai_sample'=>'nullable|string|max:80']);$aiSeed=!empty($seed['ai_sample'])?$library->document($seed['ai_sample']):null;return view('user.document.standard-library',['model'=>\App\ModenaDisable::first(),'catalog'=>$library->catalog(),'aiSeed'=>$aiSeed,'ready'=>$library->ready(),'copies'=>$library->copies($department),'department'=>$department,'departments'=>\App\Departments::orderBy('departmentname')->get(),'documentAccess'=>app(DocumentWorkspace::class)]);}
 public function sample(string $key,Request $request){$library=app(GovernanceSampleLibrary::class);$department=$this->department($request);return view('user.document.sample-detail',['model'=>\App\ModenaDisable::first(),'sample'=>$library->document($key),'key'=>$key,'department'=>$department,'copy'=>$library->copies($department)->get($key),'ready'=>$library->ready(),'documentAccess'=>app(DocumentWorkspace::class)]);}
 public function sampleExport(string $key,string $format){$sample=app(GovernanceSampleLibrary::class)->document($key);return app(\App\Services\DocumentExport::class)->download(['title'=>$sample['title'],'reference'=>'SAMPLE — not approved','subtitle'=>$sample['department'],'sections'=>$sample['sections']],$format);}
 public function generate(Request $request){
  $this->control($request);$d=$request->validate(['template'=>'required|string|max:80','department'=>'nullable|integer|exists:departments,id']);$target=app(GovernanceSampleLibrary::class)->enable($d['template'],(int)($d['department']??0),$request->user());
  return redirect()->to($target['kind']==='draft'?route('doc.editdraft',$target['id']):route('doc.record',$target))->with('msg','Sample draft enabled. Read and edit the procedure, then use the existing review and approval workflow.');
 }
 private function copy(Request $request){$this->control($request);$d=$request->validate(['copy'=>'required|integer|exists:governance_generations,id']);$copy=DB::table('governance_generations')->where('id',$d['copy'])->whereNotNull('sample_key')->first();abort_unless($copy&&!$copy->hub_id,404);return $copy;}
 public function trash(Request $request){$copy=$this->copy($request);abort_unless(app(DocumentWorkspace::class)->canDelete($request->user()),403);\App\GovernanceHubDraft::findOrFail($copy->draft_id)->update(['is_deleted'=>true]);return redirect()->route('doc.standard-library',$copy->department_key?['department'=>$copy->department_key]:[])->with('msg','Sample copy moved to Trash. Its content is retained and can be restored.');}
 public function restore(Request $request){$copy=$this->copy($request);abort_unless(app(DocumentWorkspace::class)->canDelete($request->user()),403);\App\GovernanceHubDraft::findOrFail($copy->draft_id)->update(['is_deleted'=>false]);return redirect()->route('doc.editdraft',$copy->draft_id)->with('msg','Sample copy restored with its previous edits intact.');}
}
