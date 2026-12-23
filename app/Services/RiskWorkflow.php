<?php
namespace App\Services;

class RiskWorkflow
{
    public function present($risk, int $actions): array
    {
        $stage=$risk->action_status??'';
        if($stage==='Closed')return ['title'=>'Risk closed','hint'=>'Retain the evidence and review history. Reopen only when the exposure returns.','reviewer'=>false,'review'=>false];
        $scheduled=app(RiskReviewStatus::class)->date($risk->next_review_date??null);
        if($stage==='Active Risk'&&$scheduled&&$scheduled->lte(\Carbon\Carbon::today()))return ['title'=>'Scheduled risk review required','hint'=>'The assigned reviewer should reassess the exposure and set the next review deadline.','reviewer'=>true,'review'=>true];
        if(in_array($stage,['Under review','Awaiting Periodic Review'],true))return ['title'=>'Risk review required','hint'=>'The assigned reviewer confirms the assessment and response before the next decision.','reviewer'=>true,'review'=>true];
        if($stage==='Rejected')return ['title'=>'Assessment changes requested','hint'=>'Risk owners should address the recorded feedback and resubmit the assessment.','reviewer'=>false,'review'=>false];
        if($stage==='Action under review')return ['title'=>'Check mitigation effectiveness','hint'=>'The reviewer should verify completed work and supporting evidence before accepting risk reduction.','reviewer'=>true,'review'=>false];
        return ['title'=>$actions?'Keep mitigation actions up to date':'Confirm the risk response','hint'=>$actions?'Owners should update progress and due dates. Open mitigation actions to see the individual next steps.':'Risk owners should confirm whether treatment is needed and record the appropriate actions.','reviewer'=>false,'review'=>false];
    }
}
