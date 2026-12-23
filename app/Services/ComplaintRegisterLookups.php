<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;

/** Data already rendered by the complaint register, loaded in bounded batches. */
class ComplaintRegisterLookups
{
    public function forIds(array $ids): array
    {
        $sets=['investigators'=>collect(),'rootActions'=>collect(),'issueFiles'=>collect(),'actionFiles'=>collect(),'legacyFiles'=>collect()];
        foreach(array_chunk(array_values(array_unique($ids)),500) as $batch){
            $sets['investigators']=$sets['investigators']->concat(\App\ComplaintInvestigator::whereIn('complaint_id',$batch)->get());
            $sets['rootActions']=$sets['rootActions']->concat(DB::table('complaint_root_cause_corrective_action_details')->whereIn('complaint_id',$batch)->get());
            $sets['issueFiles']=$sets['issueFiles']->concat(\App\ComplaintIssueFile::whereIn('complaint_id',$batch)->where('is_deleted',false)->get());
            $sets['actionFiles']=$sets['actionFiles']->concat(\App\ComplaintActionFile::whereIn('complaint_id',$batch)->where('is_deleted',false)->get());
            $sets['legacyFiles']=$sets['legacyFiles']->concat(DB::table('complaintfiles')->whereIn('id',$batch)->get());
        }
        foreach($sets as $name=>$rows)$sets[$name]=$rows->groupBy($name==='legacyFiles'?'id':'complaint_id');
        return $sets;
    }
}
