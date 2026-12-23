<?php
namespace App\Services;

use App\Risk;
use App\Mitigation;
use App\MitigationHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class MitigationClosure
{
    public function close(int $id,array $factors,int $actor): void
    {
        DB::transaction(function()use($id,$factors,$actor){
            $action=Mitigation::whereKey($id)->lockForUpdate()->firstOrFail();
            if($action->status===config('constants.risk_management.mitigation.closed'))return;
            if((int)$action->progress!==100)throw ValidationException::withMessages(['progress'=>'Implementation must be 100% complete before closure review.']);
            if(isset($factors['closure_review_notes'])&&!is_string($factors['closure_review_notes']))throw ValidationException::withMessages(['closure_review_notes'=>'Enter a text explanation of the effectiveness check.']);
            $notes=trim((string)($factors['closure_review_notes']??''));
            if(Schema::hasColumn('mitigations','closure_review_notes')&&(mb_strlen($notes)<10||mb_strlen($notes)>5000))throw ValidationException::withMessages(['closure_review_notes'=>'Record 10–5000 characters explaining the effectiveness check and evidence.']);
            $allowed=array_map('strval',array_keys(json_decode($action->link_other_risk??'[]',true)?:[]));
            $allowed[]=(string)$action->risk_id;
            $likelihoods=$factors['likelihoods']??[];$impacts=$factors['impacts']??[];
            if(!$likelihoods||array_diff(array_keys($likelihoods),array_keys($impacts))||array_diff(array_keys($impacts),array_keys($likelihoods)))throw ValidationException::withMessages(['likelihoods'=>'Provide impact and likelihood for every risk being reviewed.']);
            $required=Risk::whereIn('Rid',$allowed)->pluck('Rid')->map(function($id){return (string)$id;})->all();
            if(!in_array((string)$action->risk_id,$required,true)||array_diff($required,array_map('strval',array_keys($likelihoods))))throw ValidationException::withMessages(['likelihoods'=>'Reassess every active linked risk, including the primary risk, before closing.']);
            ksort($likelihoods,SORT_NUMERIC);
            foreach($likelihoods as $riskId=>$value){
                if(!in_array((string)$riskId,$allowed,true))throw ValidationException::withMessages(['likelihoods'=>'Only risks linked to this action can be reassessed.']);
                $risk=Risk::where('Rid',$riskId)->lockForUpdate()->firstOrFail();
                if(isset($factors['assessment_versions'])&&!hash_equals(app(RiskAssessment::class)->version($risk),(string)($factors['assessment_versions'][$riskId]??'')))throw ValidationException::withMessages(['likelihoods'=>'A linked risk assessment changed while this review was open. Review the current values before closing.']);
                $assessment=app(RiskAssessment::class)->assess($impacts[$riskId],$value,'impacts.'.$riskId,'likelihoods.'.$riskId);
                $oldImpact=app(RiskAssessment::class)->factor($risk->impa,'impacts.'.$riskId);
                $oldLikelihood=app(RiskAssessment::class)->factor($risk->like,'likelihoods.'.$riskId);
                MitigationHistory::create(['risk_id'=>$riskId,'mitigation_id'=>$id,'existing_likelihood'=>$oldLikelihood['value'],'existing_impact'=>$oldImpact['value'],'existing_risk'=>$risk->rank,'new_likelihood'=>app(RiskAssessment::class)->factor($assessment['like'],'like')['value'],'new_impact'=>app(RiskAssessment::class)->factor($assessment['impa'],'impa')['value'],'new_risk'=>$assessment['rank']]);
                Risk::where('Rid',$riskId)->update(['impa'=>$assessment['impa'],'like'=>$assessment['like'],'rank'=>$assessment['rank']]);
                app(ModuleRegisterIndex::class)->refresh('risk',[(int)$riskId]);
            }
            if(Schema::hasColumn('mitigations','closure_review_notes'))$action->closure_review_notes=$notes;
            $action->update(['status'=>config('constants.risk_management.mitigation.closed'),'reviewed_by'=>$actor,'reviewed_date'=>now()]);
        });
    }
}
