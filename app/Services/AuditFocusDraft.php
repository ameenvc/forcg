<?php
namespace App\Services;
/** Short planning references, never a replacement for the organization's controlled standards. */
class AuditFocusDraft
{
 public function guided(string $department,array $standards,string $brief=''):array{
  $references=[];foreach($standards as $standard){$clauses=null;
   foreach(['9001'=>'4.4, 6.1, 7.5, 8.1, 9.1, 10.2','14001'=>'6.1, 6.2, 8.1, 9.1, 10.2','45001'=>'6.1, 8.1, 9.1, 10.2','50001'=>'6.3, 6.4, 6.5, 6.6, 8.1, 9.1','27001'=>'6.1, 8.1, 9.1'] as $number=>$mapping)if(preg_match('/(?<!\d)'.$number.'(?!\d)/',$standard)){$clauses=$mapping;break;}
   $references[]=$standard.($clauses?' — indicative clause references: '.$clauses:' — map the applicable requirements using the controlled standard.');
  }
  $focus='Department: '.$department."\nScope: ".implode('; ',$standards)."\n\n".($brief?trim($brief)."\n\n":'')."Audit process responsibilities, operating controls, performance records and follow-up of previous findings. Sample current records, interview process owners and trace requirements through objective evidence.\n\nPlanning references — verify applicability and numbering against the controlled edition:\n".implode("\n",$references)."\n\nAcceptance criteria: objective evidence meets the selected applicable requirements and approved procedures; record and follow up any nonconformities.";
  return ['focus'=>$focus,'checks'=>['Confirm the applicable standard edition and clause mapping.','Prioritize processes using risks, changes and previous audit results.','Agree the sample, evidence and acceptance criteria before the audit.']];
 }
}
