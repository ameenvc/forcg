<?php
namespace App\Services;
use Carbon\Carbon;

class ObjectiveSchedule
{
 public function present($objective,$reports): array{
  $empty=['available'=>false,'periods'=>collect(),'next'=>null,'overdue'=>0,'reported'=>0,'total'=>0];
  $cycles=app(ObjectiveCycleService::class);$start=$cycles->date($objective->fromdate??null);$end=$cycles->date($objective->todate??null);
  $steps=['Monthly'=>1,'Quarterly'=>3,'Half yearly'=>6,'Yearly'=>12];$step=$steps[$objective->frequency??'']??null;
  if(!$start||!$end||$start>$end||!$step)return $empty;
  $from=Carbon::parse($start)->startOfDay();$to=Carbon::parse($end)->startOfDay();if((int)abs($from->diffInMonths($to))>240)return $empty;
  $month=max(1,min(12,(int)config('objective_cycles.start_month',1)));
  if($step<12&&($month-1)%$step!==0)return $empty;
  if($step===12&&$month!==1&&empty($objective->objective_cycle_year))return $empty;
  $anchor=Carbon::create($from->year-($from->month<$month?1:0),$month,1)->startOfDay();
  while($anchor->copy()->addMonths($step)->lte($from))$anchor->addMonths($step);
  $reported=[];
  foreach(app(ObjectiveReportingPeriod::class)->ordered($reports) as $report){
   if(!is_numeric($report->achieved??null)||!is_finite((float)$report->achieved))continue;
   $key=$step===12?trim((string)($report->year??'')).'-annual':substr(app(ObjectiveReportingPeriod::class)->key($report),0,7);$reported[$key]=true;
  }
  $today=Carbon::now()->startOfDay();$periods=collect();
  while($anchor->lte($to)){
   $periodEnd=$anchor->copy()->addMonths($step)->subDay()->min($to);$key=$step===12?$anchor->year.'-annual':$anchor->format('Y-m');
   $due=$periodEnd->copy()->addDays(max(0,(int)config('module_workflow.report_grace_days',7)));
   $periods->push(['key'=>$key,'start'=>$anchor->copy()->max($from)->toDateString(),'end'=>$periodEnd->toDateString(),'due'=>$due->toDateString(),'label'=>$anchor->format('M Y').' – '.$periodEnd->format('M Y'),'status'=>isset($reported[$key])?'reported':($due->lt($today)?'overdue':'upcoming')]);
   $anchor->addMonths($step);
  }
  $next=$periods->first(function($period){return $period['status']!=='reported';});
  return ['available'=>true,'periods'=>$periods,'next'=>$next,'overdue'=>$periods->where('status','overdue')->count(),'reported'=>$periods->where('status','reported')->count(),'total'=>$periods->count()];
 }
 public function entry($objective,$reports): ?array{
  $schedule=$this->present($objective,$reports);$next=$schedule['next'];if(!$next)return null;
  $year=substr($next['key'],0,4);$month=(int)substr($next['key'],5,2);
  switch($objective->frequency){
   case 'Quarterly':$index=(int)floor(($month-1)/3);$period=$year.' / '.['Jan-Mar','Apr-Jun','Jul-Sep','Oct-Dec'][$index];$state=['First Quarter','Second Quarter','Third Quarter','Forth Quarter'][$index];$field='db_quarter';$yearField='quarter_year_db';break;
   case 'Half yearly':$period=$month<=6?'Jan '.$year.' - Jun '.$year:'Jul '.$year.' - Dec '.$year;$state=$month<=6?'First Half':'Second Half';$field='db_half_year';$yearField='half_year_db';break;
   case 'Monthly':$period=$year.' / '.Carbon::create((int)$year,$month,1)->format('M');$state='Monthly';$field='db_month';$yearField='month_year_db';break;
   case 'Yearly':$period=$year;$state='Yearly';$field='db_year';$yearField=null;break;
   default:return null;
  }
  return array_merge($next,['period'=>$period,'year'=>$year,'state'=>$state,'field'=>$field,'yearField'=>$yearField]);
 }
 public function forRecord($objective): array{return $this->present($objective,\Illuminate\Support\Facades\DB::table('objreport')->where('Oid',$objective->Oid)->get());}
}
