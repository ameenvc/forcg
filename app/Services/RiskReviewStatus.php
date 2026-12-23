<?php
namespace App\Services;
use Carbon\Carbon;
class RiskReviewStatus
{
 public function date($value): ?Carbon{
  if(!$value)return null;
  foreach(['Y-m-d','Y-m-d H:i:s','d-m-Y','d/m/Y'] as $format){try{$date=Carbon::createFromFormat('!'.$format,(string)$value);if($date&&$date->format($format)===(string)$value)return $date;}catch(\Exception $e){}}
  return null;
 }
 public function scheduleInput($request): array{
  if(!$request->exists('next_review_date'))return [];
  $request->validate(['next_review_date'=>'nullable|date_format:Y-m-d|after_or_equal:today']);
  if(!\Illuminate\Support\Facades\Schema::hasColumn('risks','next_review_date'))throw \Illuminate\Validation\ValidationException::withMessages(['next_review_date'=>'The risk review schedule migration must be applied before saving this date.']);
  return ['next_review_date'=>$request->input('next_review_date')?:null];
 }
 public function present($risk,$actions): array{
  $closed=($risk->action_status??'')==='Closed';$due=$this->date($risk->next_review_date??null);$today=Carbon::today();
  $overdue=collect($actions)->filter(function($action)use($today){$date=$this->date($action->due_date??null);return ($action->status??'')!==config('constants.risk_management.mitigation.closed')&&$date&&$date->lt($today);});
  return ['due'=>$due?$due->toDateString():null,'state'=>$closed?'closed':(!$due?'unscheduled':($due->lt($today)?'overdue':($due->lte($today->copy()->addDays(30))?'due soon':'scheduled'))),'overdue_actions'=>$closed?0:$overdue->count()];
 }
}
