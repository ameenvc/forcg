<?php
namespace App\Services;

use App\Document;
use App\Masterdoc;
use App\GovernanceHub;
use App\GovernanceHubDraft;

class DocumentNotificationLinks
{
    public function url(array $data,string $kind): string
    {
        if($kind==='draft'){
            if(!empty($data['hub_id']))return route('doc.procedures',['id'=>$data['hub_id']]);
            if(!empty($data['draft_id']))return route('doc.procedures_draft',['id'=>$data['draft_id']]);
            $matches=GovernanceHubDraft::where('is_deleted',false)->where('document_name',$data['docname']??'')->limit(2)->pluck('id');
            return $matches->count()===1?route('doc.procedures_draft',['id'=>$matches->first()]):route('doc.document_draft');
        }
        if($kind==='hub'){
            $id=$data['document_id']??$data['hub_id']??$data['id']??null;
            if($id)return route('doc.procedures',['id'=>$id]);
            return route('doc.governancehub');
        }
        if($kind==='request'){
            if(!empty($data['request_id']))return route('doc.open',$data['request_id']);
            $number=$data['ndocnumber']??null;
            $matches=$number?Document::where('ndocnumber',$number)->distinct()->limit(2)->pluck('dcrs_id'):collect();
            return $matches->count()===1?route('doc.open',$matches->first()):route('doc.register');
        }
        if(!empty($data['master_id']))return route('doc.record',['master',$data['master_id']]);
        $number=$data['docnumber']??$data['edocnumber']??null;
        $matches=$number?Masterdoc::where('docnumber',$number)->limit(2)->pluck('id'):collect();
        return $matches->count()===1?route('doc.record',['master',$matches->first()]):route('doc.home');
    }
}
