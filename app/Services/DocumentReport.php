<?php
namespace App\Services;

use App\Masterdoc;
use App\Helpers\DocumentDate;
use App\Dcr;
use App\Document;
use App\GovernanceHub;
use App\GovernanceHubDraft;
use App\GovernanceHubDocumentContent;
use App\GovernanceHubDraftContent;
use App\Departments;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DocumentReport
{
    public function build(string $kind,int $id,bool $forExport = false): array
    {
        $models=['master'=>Masterdoc::class,'request'=>Dcr::class,'hub'=>GovernanceHub::class,'draft'=>GovernanceHubDraft::class];
        abort_unless(isset($models[$kind]),404);$record=$models[$kind]::findOrFail($id);
        if(in_array($kind,['hub','draft'],true))abort_if($record->is_deleted,404);
        $facts=[];
        if(in_array($kind,['draft','hub'],true)&&\Illuminate\Support\Facades\Schema::hasTable('governance_generations')){
            $generation=\Illuminate\Support\Facades\DB::table('governance_generations')->where($kind==='hub'?'hub_id':'draft_id',$id)->first();
            if($generation){$facts['Template source']=$generation->template_key==='custom-procedure'?'User-reviewed procedure draft':(!empty($generation->sample_key)?'CG sample procedure library':'CG standard documentation library');$facts['Template version']=$generation->template_version;$facts['Generated on']=$generation->created_at;if($kind==='draft')$facts['Release requirement']='Review and approval of the current content required';if(!empty($generation->author_review_allowed)){$facts['Review policy']='Controller-authorized author review / approval';$facts['Exception reason']=$generation->author_review_reason;$facts['Authorized by']=$generation->author_review_authorized_by;}}
        }

        $fields=['docnumber'=>'Document number','doc_id'=>'Request reference','document_number'=>'Document number','document'=>'Document name','document_name'=>'Document name','type'=>'Document type','department'=>'Department','owner'=>'Department','status'=>'Status','revision'=>'Revision','revnumber'=>'Revision','erevdate'=>'Revision date','date'=>'Recorded date','drafted_by'=>'Drafted by','prepared_by'=>'Prepared by','reviewed_by'=>'Reviewed by','reviewed_at'=>'Reviewed at','reviewedat'=>'Reviewed at','name'=>'Requester','rid'=>'Requester ID','views'=>'Views','change_reason'=>'Change reason','proposed_changes'=>'Proposed changes','document_effects'=>'Document effects','priority_level'=>'Priority','change_request_submitted_date'=>'Change requested','change_request_submitted_by'=>'Change requester','reviewed_rejection_reason'=>'Review rejection reason','approve_rejection_reason'=>'Approval rejection reason','nrevnumber'=>'Next revision','nrevdate'=>'Next revision date','reviewer'=>'Reviewers','approvers'=>'Approver','approved_by'=>'Approved by','approved_date'=>'Approval date','hod'=>'Department head','postedby'=>'Recorded by','reason'=>'Reason','affected'=>'Affected documents','created_at'=>'Created','updated_at'=>'Last updated'];
        if ($kind === 'master') {
            unset($fields['revision'], $fields['revnumber'], $fields['erevdate'], $fields['nrevnumber'], $fields['nrevdate']);
            $fields['reason'] = $record->requestReasonLabel();
        }
        $dateFields = ['erevdate', 'nrevdate', 'date', 'reviewed_at', 'reviewedat', 'change_request_submitted_date', 'approved_date', 'created_at', 'updated_at'];
        foreach($fields as $field=>$label){if(!array_key_exists($field,$record->getAttributes()))continue;$value=$record->getAttribute($field);if($value===null||$value==='')continue;if(in_array($field,['department','owner'])&&is_numeric($value))$value=Departments::where('id',$value)->value('departmentname')?:$value;$facts[$label]=in_array($field, $dateFields, true) ? DocumentDate::display($value) : (string)$value;}
        if ($forExport && in_array($kind, ['hub', 'draft'], true)) {
            if ($kind === 'draft') {
                foreach (['Reviewed by', 'Approved by'] as $label) {
                    if (in_array(strtolower($facts[$label] ?? ''), ['yes', 'no'], true)) {
                        unset($facts[$label]);
                    }
                }
                if ($record->approved_by_user) {
                    $facts['Approved by'] = (string) $record->approved_by_user;
                }
            }
            $personLabels = ['Drafted by', 'Prepared by', 'Reviewed by', 'Reviewers', 'Approver',
                'Approved by', 'Change requester', 'Authorized by', 'Recorded by', 'Requester', 'Department head'];
            $people = array_intersect_key($facts, array_flip($personLabels));
            foreach (['Change requester', 'Approved by'] as $label) {
                if (isset($people[$label]) && ctype_digit($people[$label])) {
                    $people[$label] = DB::table('users')->where('id', $people[$label])->value('name') ?: 'Name unavailable';
                }
            }
            $facts = array_replace($facts, $this->displayPeople($people));
        }
        if ($kind === 'master') {
            $revision = $record->approvedRevision();
            $facts['Revision number'] = (string) ($revision['number'] ?? '—');
            $facts['Revision date'] = DocumentDate::display($revision['date']);
            if ($record->effective_date) {
                $facts['Effective date at registration'] = DocumentDate::display($record->effective_date);
            }
        }
        $sections=[];
        if($kind==='request'){
            $rows=Document::where('dcrs_id',$id)->get()->map(function($item){return [$item->edocnumber,$item->edocname,$item->ndocnumber,$item->ndocname,$item->nrevnumber,DocumentDate::display($item->nrevdate),$item->status];})->all();
            $sections[]=['title'=>'Requested documents','headings'=>['Existing number','Existing name','New number','New name','Revision','Revision date','Status'],'rows'=>$rows];
            $files=array_filter(explode(',',(string)$record->documents),function($file){return trim($file)!==''&&$file!=='NULL';});
            if($files)$sections[]=['title'=>'Attachment references','headings'=>['File'],'rows'=>array_map(function($file){return [$file];},$files)];
        }
        if(in_array($kind,['hub','draft'],true)){
            $contentClass=$kind==='hub'?GovernanceHubDocumentContent::class:GovernanceHubDraftContent::class;
            $contents = $contentClass::with(['contentId' => function ($query) {
                $query->where('is_deleted', false)->orderBy('position')->orderBy('id');
            }])->where('document_id', $id)->where('is_deleted', false)->orderBy('position')->orderBy('id')->get();

            foreach ($contents as $index => $content) {
                $clause = $index + 1;
                $rows = [];
                $parts = $content->contentId;
                if (trim((string) $content->rich_text) !== '' || ($parts->isEmpty() && $content->responsibility)) {
                    $rows[] = [$content->responsibility, $content->rich_text];
                }
                foreach ($parts as $part) {
                    $rows[] = [$part->responsibility ?: $content->responsibility, $part->rich_text];
                }

                $html = '';
                if ($rows) {
                    $responsibilities = array_column($rows, 0);
                    if ($forExport) {
                        $responsibilities = $this->displayPeople($responsibilities);
                    }
                    $html = '<table><thead><tr><th>Clause</th><th>Responsibility</th><th>Procedure / instruction</th></tr></thead><tbody>';
                    foreach ($rows as $rowIndex => [, $instruction]) {
                        $number = $clause . '.' . ($rowIndex + 1);
                        $html .= '<tr><td>' . $number . '</td><td>' . e($responsibilities[$rowIndex] ?: '—') . '</td><td>' . $instruction . '</td></tr>';
                    }
                    $html .= '</tbody></table>';
                }
                $sections[] = [
                    'title' => $clause . '.0 ' . ($content->title ?: 'Document content'),
                    'text' => $html,
                    'html' => $html,
                    'instruction_table' => true,
                ];
            }
        }
        if(in_array($kind,['hub','draft'],true)&&\Illuminate\Support\Facades\Schema::hasTable('document_content_imports')){
            $imports=\Illuminate\Support\Facades\DB::table('document_content_imports')->where($kind==='hub'?'hub_id':'draft_id',$id)->where('status','applied')->get();
            if($imports->count())$sections[]=['title'=>'Retained source attachments','headings'=>['Original file','Size','Download reference'],'rows'=>$imports->map(function($file){return [$file->original_name,number_format($file->size/1024,1).' KB',route('doc.import.download',$file->id)];})->all()];
        }
        if($kind==='hub'){
            foreach([\App\GovernanceHubDocumentReferenceDetail::class=>['References',['reference_doc_number','reference_doc_name'],['Document number','Document name']],\App\GovernanceHubDocumentDefinitionDetail::class=>['Definitions',['term','definition'],['Term','Definition']]] as $class=>$part){
                $rows=$class::where('document_id',$id)->get()->map(function($item)use($part){return array_map(function($field)use($item){return (string)$item->getAttribute($field);},$part[1]);})->all();
                $sections[]=['title'=>$part[0],'headings'=>$part[2],'rows'=>$rows];
            }
            $reviews = \App\GovernanceHubDocumentReview::where('document_id', $id)->get();
            $reviewers = $reviews->pluck('email')->all();
            if ($forExport) {
                $reviewers = $this->displayPeople($reviewers);
            }
            $sections[] = [
                'title' => 'Read & rate reviews',
                'headings' => ['Reviewer', 'Score', 'Recorded'],
                'rows' => $reviews->map(function ($review, $index) use ($reviewers) {
                    return [(string) $reviewers[$index], (string) $review->score, (string) $review->created_at];
                })->all(),
            ];
        }
        if($kind==='master'){
            $fileRows=array_map(function($file){return [$file['name'],$file['path'],$file['available']?'Available':'Missing'];},app(DocumentLibrary::class)->files($id));
            $sections[]=['title'=>'Document files','headings'=>['File','Library path','Availability'],'rows'=>$fileRows];
            $rows=\App\Dochistory::where('docno',$record->docnumber)->orderBy('id')->get()->map(function($item){return [$item->request,$item->erevnumber,$item->nrevnumber,DocumentDate::display($item->reqdate),DocumentDate::display($item->approvedate),$item->reason];})->all();
            $sections[]=['title'=>'Document history','headings'=>['Request','Previous revision','New revision','Requested','Approved','Reason'],'rows'=>$rows];
        }
        $documentName=trim((string)($record->document_name?:$record->document?:''));
        $namedDocument=$kind!=='request'&&$documentName!=='';
        return ['title'=>$namedDocument?$documentName:['master'=>'Controlled document','request'=>'Document request','hub'=>'Governance document','draft'=>'Document draft'][$kind],'reference'=>(string)($record->document_number?:$record->docnumber?:$record->doc_id?:$id),'subtitle'=>$namedDocument?'':$documentName,'facts'=>$facts,'sections'=>$sections];
    }

    private function displayPeople(array $values): array
    {
        $emailPattern = '~[^\s,;<>@]+@[^\s,;<>@]+~u';
        $emails = [];
        foreach ($values as $value) {
            preg_match_all($emailPattern, (string) $value, $matches);
            foreach ($matches[0] as $email) {
                $emails[strtolower($email)] = true;
            }
        }
        if (!$emails) {
            return $values;
        }

        $names = [];
        foreach (['users', 'admins'] as $table) {
            $remaining = array_diff_key($emails, $names);
            if (!$remaining || !Schema::hasTable($table)) {
                continue;
            }
            $accounts = DB::table($table)->whereIn(DB::raw('LOWER(email)'), array_keys($remaining))->get(['email', 'name']);
            foreach ($accounts as $account) {
                $name = trim((string) $account->name);
                if ($name !== '' && strpos($name, '@') === false) {
                    $names[strtolower($account->email)] = $name;
                }
            }
        }

        return array_map(function ($value) use ($emailPattern, $names) {
            return preg_replace_callback($emailPattern, function ($match) use ($names) {
                return $names[strtolower($match[0])] ?? 'Name unavailable';
            }, (string) $value);
        }, $values);
    }
}
