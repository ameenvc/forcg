<?php
namespace App\Services;

class ObjectiveWorkflow
{
    public function present($record): array
    {
        if (($record->closetype ?? '') === 'Closed' || ($record->status ?? '') === 'Closed') {
            return ['title'=>'Objective closed','person'=>'none','action'=>null,'label'=>null,'hint'=>'Review the history or repeat this objective for a new cycle.'];
        }
        switch ($record->status ?? '') {
            case 'Review Pending':
            case 'Resubmit':
                return ['title'=>'Waiting for review','person'=>'reviewers','action'=>'review','label'=>'Review objective','hint'=>'The assigned reviewer checks the definition, measurement and accountability.'];
            case 'Reviewed':
                return ['title'=>'Waiting for approval','person'=>'approver','action'=>'approve','label'=>'Approve objective','hint'=>'The assigned approver makes the next decision.'];
            case 'Rejected':
                return ['title'=>'Changes requested','person'=>'creator','action'=>'resubmit','label'=>'Revise and resubmit','hint'=>'Address the recorded feedback before submitting the objective again.'];
            case 'Approved':
                return ['title'=>'Measure and report results','person'=>'owners','action'=>'report','label'=>'Record results','hint'=>'Responsible persons record measured actuals against the reporting schedule.'];
            default:
                return ['title'=>'Check workflow status','person'=>'creator','action'=>null,'label'=>null,'hint'=>'This record has a legacy or missing status. Check its history before proceeding.'];
        }
    }
}
