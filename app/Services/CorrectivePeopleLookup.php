<?php
namespace App\Services;

class CorrectivePeopleLookup
{
    public function load(array $departmentIds,array $emails): array
    {
        $departments=collect();$people=collect();
        foreach(array_chunk(array_values(array_unique(array_filter($departmentIds))),500) as $ids)$departments=$departments->concat(\App\Departments::whereIn('id',$ids)->get(['id','departmentname']));
        foreach(array_chunk(array_values(array_unique(array_filter($emails))),500) as $batch)$people=$people->concat(\App\User::whereIn('email',$batch)->get(['id','email','name','profile_picture']));
        return ['departments'=>$departments->keyBy('id'),'people'=>$people->groupBy('email')->map(function($matches){return $matches->first();})];
    }
}
