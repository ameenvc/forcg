<?php
namespace App\Http\Controllers;

use App\Services\DocumentReport;
use App\Services\AuditDocument;
use App\Services\DocumentWorkspace;
use App\Services\GovernanceImages;
use App\ModenaDisable;
use Illuminate\Http\Request;

class DocumentWorkspaceController extends Controller
{
    public function __construct(){
        $this->middleware(['auth:web,admin','mfa']);
        $this->middleware(function($request,$next){abort_unless(app(DocumentWorkspace::class)->canAccess($request->user()),403);return $next($request);});
    }
    public function show(Request $request,string $kind,int $id){
        $report=app(DocumentReport::class)->build($kind,$id);$workflowAction=null;
        if($kind==='draft'){
            $draft=\App\GovernanceHubDraft::findOrFail($id);$access=app(DocumentWorkspace::class);$user=$request->user();
            $generated=\Illuminate\Support\Facades\Schema::hasTable('governance_generations')&&\Illuminate\Support\Facades\DB::table('governance_generations')->where('draft_id',$id)->exists();
            $authorAllowed=!$generated||$draft->drafted_by!==$user->email||$access->authorReviewAllowed($draft);
            if($authorAllowed&&$draft->status==='Review Requested'&&$access->canReviewDraft($user,$draft)){
                $reviewed=\App\GovernanceHubDraftReviewerDetail::where('draft_id',$id)->where('reviewer_id',$user->id)->where('reviewed_status',true)->exists();
                if(!$reviewed)$workflowAction=['label'=>'Review','url'=>route('doc.review_draft',$id)];
            }elseif($authorAllowed&&$draft->status==='Draft Reviewed'&&$access->canReviewDraft($user,$draft,true)){
                $workflowAction=['label'=>'Approve','url'=>route('doc.approve_draft_details',$id)];
            }
        }
        return view('user.document.detail',['report'=>$report,'kind'=>$kind,'id'=>$id,'workflowAction'=>$workflowAction,'model'=>ModenaDisable::first()]);
    }
    public function export(string $kind,int $id,string $format){return app(\App\Services\DocumentExport::class)->download(app(DocumentReport::class)->build($kind,$id,true),$format);}

    public function legacyHubPdf($id){session()->put('pdf_download_in_progress',false);return $this->export('hub',(int)$id,'pdf');}
    public function legacyDraftPdf($id){session()->put('pdf_download_in_progress',false);return $this->export('draft',(int)$id,'pdf');}

    public function image(string $filename, GovernanceImages $images)
    {
        $path = $images->path($filename);
        abort_unless($path, 404);

        return response()->file($path, [
            'Content-Type' => getimagesize($path)['mime'],
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function registerExport(Request $request){
        $data=$request->validate(['kind'=>'required|in:master,request,hub,draft','format'=>'required|in:pdf,word,excel,print','ids'=>'required_unless:filtered_master,1|array|min:1|max:1000','ids.*'=>'required|integer|min:1','filtered_master'=>'nullable|boolean','master_filters'=>'nullable|array']);
        if($request->boolean('filtered_master')){
            abort_unless($data['kind']==='master',422,'Filtered exports are supported for the master register.');
            $register=app(\App\Services\DocumentMasterRegister::class);$filters=$register->filters($data['master_filters']??[]);
            $data['ids']=$register->query($filters)->limit(1001)->pluck('id')->all();
            abort_unless(count($data['ids'])>0&&count($data['ids'])<=1000,422,'Filter the register to between 1 and 1,000 records before exporting.');
        }
        $reports=[];foreach(array_unique($data['ids']) as $id)$reports[]=app(DocumentReport::class)->build($data['kind'],(int)$id,true);
        $sections=[];$rows=[['Record reference','Document / request','Field','Recorded value']];
        foreach($reports as $report){$sections[]=['title'=>$report['reference'].' · '.($report['subtitle'] ?: $report['title']),'headings'=>['Item','Recorded value'],'rows'=>array_map(function($label,$value){return [$label,$value];},array_keys($report['facts']),array_values($report['facts']))];foreach($report['facts'] as $label=>$value)$rows[]=[$report['reference'],$report['subtitle'],$label,(string)$value];foreach($report['sections'] as $section){$section['title']=$report['reference'].' · '.$section['title'];$sections[]=$section;if(isset($section['text']))$rows[]=[$report['reference'],$report['subtitle'],$section['title'],strip_tags($section['text'])];foreach($section['rows']??[] as $row)$rows[]=[$report['reference'],$report['subtitle'],$section['title'],implode(' | ',array_map('strval',$row))];}}
        return app(\App\Services\DocumentExport::class)->download(['title'=>'Document register','subtitle'=>count($reports).' filtered records','sections'=>$sections],$data['format']);
    }
}
