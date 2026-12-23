<?php
namespace App\Http\Middleware;

use App\Services\DocumentWorkspace;
use App\Dcr;
use App\Masterdoc;
use App\GovernanceHubDraft;
use Closure;

class DocumentWorkspaceAccess
{
    public function handle($request, Closure $next)
    {
        $access=app(DocumentWorkspace::class);$user=$request->user();$action=$request->route()->getActionMethod();
        abort_unless($access->canAccess($user,$action==='analysis'),403,'Document management access is required.');
        if($request->hasFile('documents'))$request->validate(['documents'=>'nullable|array|max:20','documents.*'=>'file|max:20480|mimes:pdf,doc,docx,xls,xlsx,csv,txt,png,jpg,jpeg']);
        $controllers=['addss','hodreview','addmaster','addmasterlist','masterreview','approvemaster','disapprovemaster','removereview','approveremove','disapproveremove','approve','disapprove','saveDocument','saveDocumentDraft','modifydraftreviewers','updatemodifieddraftreviewer','modifydraftapprovers','updatemodifieddraftapprover','releasechangerequestdraft','releasenewdraftdocument','addContent','insertContent','documentuploadcontent','insertdocumentexcelcontent','updateContentText','deleteContent','updateContentPosition','storedocumentreference','storedocumentdefinition'];
        if(in_array($action,$controllers,true))abort_unless($access->canControl($user),403,'A document controller must perform this action.');
        if(in_array($action,['editreq','editrequest','editdocument','editdocumentrequest'],true))abort_unless($access->canEdit($user),403,'Document edit permission is required.');
        if(in_array($action,['trashdocument','deletedocument','restoredocument','restoredraft','deletedraft','dardelete','deletereq','trashdocumentlist','trashdraftlist'],true))abort_unless($access->canDelete($user),403,'Document delete permission is required.');
        if(in_array($action,['deletedraft','deletedocument'],true)&&\Illuminate\Support\Facades\Schema::hasColumn('governance_generations','sample_key')){
            abort_if(\Illuminate\Support\Facades\DB::table('governance_generations')->where($action==='deletedraft'?'draft_id':'hub_id',$request->input('id'))->exists(),409,'Library and assisted procedures remain restorable in Trash; permanent deletion is not available for these records.');
        }
        if(in_array($action,['deletedraft','deletedocument'],true)&&\Illuminate\Support\Facades\Schema::hasTable('document_content_imports'))abort_if(\Illuminate\Support\Facades\DB::table('document_content_imports')->where($action==='deletedraft'?'draft_id':'hub_id',$request->input('id'))->exists(),409,'Records with retained originals remain restorable in Trash; permanent deletion is not available.');
        $id=$request->route('id')??$request->input('id')??$request->input('main_draft_id');
        if(in_array($action,['changerequest','removalrequest'],true)){
            $validated=$request->validate(['sno'=>'required|array|min:1|max:100','sno.*'=>'required|integer|distinct|exists:masterdocs,id','reason'=>'required|string|max:10000','affected'=>'nullable|string|max:10000']);
            $active=['Change Request Raised','Change Request Reviewed OK','Removal Request Raised','Removal Request Reviewed OK'];
            abort_if(Masterdoc::whereIn('id',$validated['sno'])->whereIn('status',$active)->exists(),409,'A selected document already has a request awaiting review or approval. Complete that request first.');
        }
        if(in_array($action,['updatemodifieddraftreviewer','updatemodifieddraftapprover'],true)){
            $isReviewer=$action==='updatemodifieddraftreviewer';$draft=GovernanceHubDraft::findOrFail($request->input($isReviewer?'draft_rev_id':'draft_app_id'));
            $generated=\Illuminate\Support\Facades\Schema::hasTable('governance_generations')&&\Illuminate\Support\Facades\DB::table('governance_generations')->where('draft_id',$draft->id)->exists();
            $selected=$isReviewer?(array)$request->input('reviewer_value_modify'):[$request->input('approver_value_modify')];
            if($generated&&!$access->authorReviewAllowed($draft)&&in_array($draft->drafted_by,$selected,true))throw \Illuminate\Validation\ValidationException::withMessages([$isReviewer?'reviewer_value_modify':'approver_value_modify'=>'Authorize an author-review exception in Request review and approval before assigning the author.']);
        }
        // Enforce the same sequence as the visible workflow, including older notification links.
        $transitions=[
            'ok'=>['Pending'],'notok'=>['Pending'],
            'hodreview'=>['Reviewed OK'],'approve'=>['Reviewed OK'],'disapprove'=>['Reviewed OK'],
            'changeok'=>['Change Request Raised'],'changenotok'=>['Change Request Raised'],
            'approvemaster'=>['Change Request Reviewed OK'],'disapprovemaster'=>['Change Request Reviewed OK'],
            'removeok'=>['Removal Request Raised'],'removenotok'=>['Removal Request Raised'],
            'approveremove'=>['Removal Request Reviewed OK'],'disapproveremove'=>['Removal Request Reviewed OK'],
        ];
        if(isset($transitions[$action])){
            $transitionId = in_array($action, ['hodreview', 'approve', 'approvemaster'], true)
                ? $request->validate(['posted' => 'required|integer|min:1'])['posted']
                : $id;
            $record=in_array($action,['ok','notok','hodreview','approve','disapprove'],true)?Dcr::findOrFail($transitionId):Masterdoc::findOrFail($transitionId);
            if($action==='ok'&&$record->status==='Reviewed OK')return redirect()->route('doc.open',$record->id);
            abort_unless(in_array($record->status,$transitions[$action],true),409,'This request has already moved to another stage. Refresh the register to see its current status.');
        }

        if(in_array($action,['ok','notok'],true)){
            $record=Dcr::findOrFail($id??$request->input('posted'));
            abort_unless($access->canReviewDepartment($user,$record->department),403,'Only the assigned department head can review this request.');
        }
        if(in_array($action,['creview','changeok','changenotok','rreview','removeok','removenotok'],true)){
            $record=Masterdoc::findOrFail($id);
            abort_unless($access->canReviewDepartment($user,$record->department),403,'Only the assigned department head can review this request.');
        }
        if(in_array($action,['editDraft','editDraftContentText','storereviewerapprover','selectdraftreviewers','addContentDraft','insertContentDraft','draftuploadcontent','insertdraftexcelcontent','updateDraftContentText','deleteDraftContent','trashdraft'],true)){
            $draftId=$request->route('id')??$request->input('draft_id')??$request->input('document_id')??$request->input('id_value')??$request->input('main_data_id')??$request->input('content_id')??$request->input('id');
            if($action==='deleteDraftContent'||(in_array($action,['updateDraftContentText','editDraftContentText'],true)&&!$request->input('document_id'))){
                $content=\App\GovernanceHubDraftContent::findOrFail($draftId);$draftId=$content->document_id;
            }
            $draft=GovernanceHubDraft::findOrFail($draftId);
            abort_unless($access->canControl($user)||($draft->drafted_by===$user->email||($action!=='trashdraft'&&($access->canReviewDraft($user,$draft)||$access->canReviewDraft($user,$draft,true)))),403,'Only the draft author or document controller can edit this draft.');
        }
        $reviews=['reviewDraft','reviewRejectDraft','reviewAcceptDraft','reviewacceptremarksdraft','notok_addremarks'];
        $approvals=['approveDraftdetails','approveDraft','approveRejectDraft','approveacceptremarksdraft','notok_approve','approveDocument'];
        if(in_array($action,array_merge($reviews,$approvals),true)){
            $record=GovernanceHubDraft::findOrFail($id??$request->input('draft_id'));
            abort_unless($access->canReviewDraft($user,$record,in_array($action,$approvals,true)),403,'This action is restricted to the assigned reviewer or approver.');
            if(\Illuminate\Support\Facades\Schema::hasTable('governance_generations')&&\Illuminate\Support\Facades\DB::table('governance_generations')->where('draft_id',$record->id)->exists()){
                if($record->drafted_by===$user->email&&!$access->authorReviewAllowed($record)){
                    if($request->isMethod('GET'))return redirect()->route('doc.record',['draft',$record->id])->with('document_workflow_warning','This draft currently requires independent review. A document controller can authorize author review or approval for this draft with a recorded reason.');
                    abort(403,'This draft requires independent review unless a document controller authorizes an author-review exception.');
                }
                if(in_array($action,$approvals,true))abort_unless($record->status==='Draft Reviewed',409,'Complete the assigned reviews before approving this procedure draft.');
            }

        }
        if($action==='cancelchangerequesthub'){$record=\App\GovernanceHub::findOrFail($id);abort_unless($access->canControl($user)||$record->change_request_submitted_by===$user->email,403);}
        if(in_array($action,['deleteaddrequest','resubmit','resubmitdoc'],true)){$record=Dcr::findOrFail($request->route('id')??$request->input('posted'));abort_unless($access->canControl($user)||(string)$record->postedby===(string)$user->employeeid,403);}
        if(in_array($action,['editchangerequest','updatechangerequest','deletechangerequest','editremoverequest','updateremoverequest','deleteremoverequest'],true)){
            $record=Masterdoc::findOrFail($id);abort_unless($access->canEdit($user)||(string)$record->postedby===(string)$user->employeeid,403,'Only the requester or an authorized document editor can change this request.');
        }
        // Generated templates must complete the same review and approval workflow before release.
        if(in_array($action,['releasenewdraftdocument','releasechangerequestdraft'],true)&&\Illuminate\Support\Facades\Schema::hasTable('governance_generations')){
            $generatedId=$request->route('id')??$request->input('draft_release_id')??$request->input('id');
            if(\Illuminate\Support\Facades\DB::table('governance_generations')->where('draft_id',$generatedId)->exists()){
                $generated=GovernanceHubDraft::findOrFail($generatedId);
                $approval=\Illuminate\Support\Facades\DB::table('governance_generations')->where('draft_id',$generatedId)->value('approval_digest');
                abort_unless($generated->status==='Draft Approved'&&$generated->approved_by==='yes'&&$approval&&hash_equals($approval,app(\App\Services\GovernanceDocumentation::class)->digest($generatedId)),409,'This procedure draft must complete review and approval of its current content before release.');
            }
        }
        $response=$next($request);
        if(in_array($action,['approveDraft','approveacceptremarksdraft','approveDocument'],true)&&\Illuminate\Support\Facades\Schema::hasTable('governance_generations')){
            $approvalId=$id??$request->input('draft_id');
            if(\Illuminate\Support\Facades\DB::table('governance_generations')->where('draft_id',$approvalId)->exists()){
                $approved=GovernanceHubDraft::find($approvalId);
                if($approved&&$approved->status==='Draft Approved')\Illuminate\Support\Facades\DB::table('governance_generations')->where('draft_id',$approvalId)->update(['approval_digest'=>app(\App\Services\GovernanceDocumentation::class)->digest($approvalId),'updated_at'=>now()]);
            }
        }
        return $response;
    }
}
