<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class ModuleHistory
{
 public function forRecord(string $module,int $id){
  if(!Schema::hasTable('module_workflow_events'))return collect();
  $events=DB::table('module_workflow_events')->where(['module'=>$module,'record_id'=>$id])->orderByDesc('id');
  $events=($module==='objectives' ? $events : $events->limit(50))->get();
  $names=[];
  foreach(['user'=>'users','admin'=>'admins'] as $type=>$table){$ids=$events->where('actor_type',$type)->pluck('actor_id');if($ids->count()&&Schema::hasTable($table)&&Schema::hasColumn($table,'name'))foreach(DB::table($table)->whereIn('id',$ids)->pluck('name','id') as $actor=>$name)$names[$type.':'.$actor]=$name;}
  $departments=$module==='corrective'&&$events->isNotEmpty()&&Schema::hasTable('departments')
      ? DB::table('departments')->pluck('departmentname','id') : collect();
  $objectivePeople = collect();
  $objectiveFields = [
      'reviewers' => 'assigned_reviewers', 'approver' => 'assigned_approver',
      'new_reviewedby' => 'reviewed_by', 'new_approvedby' => 'approved_by',
  ];
  if ($module === 'objectives' && Schema::hasTable('users')) {
      $ids = [];
      foreach ($events as $event) {
          $fields = array_intersect_key(json_decode($event->changes, true) ?: [], $objectiveFields);
          foreach ($fields as $change) {
              foreach ($change as $value) {
                  foreach (explode(',', (string) $value) as $token) {
                      $token = trim($token);
                      if (ctype_digit($token)) $ids[$token] = $token;
                  }
              }
          }
      }
      foreach (array_chunk($ids, 500) as $batch) {
          foreach (DB::table('users')->whereIn('id', $batch)->pluck('name', 'id') as $id => $name) {
              $objectivePeople->put($id, $name);
          }
      }
  }
  $presented = $events->map(function($event) use ($names,$module,$departments,$objectiveFields,$objectivePeople) {
      $event->actor=$names[$event->actor_type.':'.$event->actor_id]??ucfirst($event->actor_type).' #'.$event->actor_id;
      $event->fields=json_decode($event->changes,true)?:[];
      unset($event->fields['updated_at']);
      if ($module === 'corrective') {
          foreach (['department', 'correction_department', 'dept'] as $key) {
              if (!isset($event->fields[$key])) continue;
              foreach (['before', 'after'] as $side) {
                  $value=$event->fields[$key][$side]??null;
                  if ($value===null || $value==='') continue;
                  $event->fields[$key][$side]=implode(', ', array_map(function ($id) use ($departments) {
                      $id=trim((string) $id);
                      return $departments[$id]??(ctype_digit($id)?'Department unavailable':$id);
                  }, is_array($value)?$value:explode(',',(string)$value)));
              }
          }
          if (isset($event->fields['responsibility'], $event->fields['correction_responsibility'])
              && $event->fields['responsibility']===$event->fields['correction_responsibility']) {
              unset($event->fields['responsibility']);
          }
          $event->fields=array_filter($event->fields, function ($change) {
              return ($change['before']??null)!==($change['after']??null);
          });
      }
      if ($module === 'objectives') {
          $event->action = [
              'updateobjectives' => 'objective_reviewed',
              'updateapprove' => 'objective_approval_decision',
              'rejecting' => (($event->fields['status']['before'] ?? null) === 'Reviewed'
                  || isset($event->fields['approved_at'])) ? 'objective_approval_decision' : 'objective_reviewed',
              'resubmitobjectives' => 'objective_resubmitted',
              'changeReviewer' => 'objective_reviewer_changed',
              'changeApprover' => 'objective_approver_changed',
              'updateresponsibleperson' => 'objective_responsibility_changed',
          ][$event->action] ?? $event->action;
          foreach (['reviewed_at', 'approved_at'] as $field) {
              foreach (['before', 'after'] as $side) {
                  $value = $event->fields[$field][$side] ?? null;
                  if ($value !== null && $value !== '') {
                      $event->fields[$field][$side] = implode(', ', array_map([ObjectiveViewData::class, 'historyDate'], explode(',', (string) $value)));
                  }
              }
          }
          foreach ($objectiveFields as $field => $label) {
              if (!isset($event->fields[$field])) continue;
              $change = $event->fields[$field];
              foreach ($change as $side => $value) {
                  $change[$side] = $value ? implode(', ', array_map(function ($token) use ($objectivePeople) {
                      $token = trim($token);
                      return $objectivePeople[$token] ?? (ctype_digit($token) ? 'User unavailable' : $token);
                  }, explode(',', $value))) : null;
              }
              $event->fields[$label] = $change;
              unset($event->fields[$field]);
          }
          if (in_array($event->action, ['objective_reviewed', 'objective_approval_decision'], true)) {
              $review = $event->action === 'objective_reviewed';
              $field = $review ? 'reviewed_by' : 'approved_by';
              $credit = $event->fields[$field]['after'] ?? null;
              if ($review && $credit && $credit !== $event->actor && $event->actor_type !== 'admin') {
                  $event->fields['credited_reviewers'] = $event->fields[$field];
              }
              $event->fields[$field]['after'] = $event->actor;
              $event->fields[$field]['before'] = null;
              $event->fields['decision'] = [
                  'before' => null,
                  'after' => ($event->fields['status']['after'] ?? null) === 'Rejected'
                      ? 'Changes requested' : ($review ? 'Review accepted' : 'Approved'),
              ];
          }
      }
      return $event;
  });
  if ($module !== 'objectives') return $presented;

  $lastDecision = [];
  foreach ($presented->reverse() as $event) {
      foreach (['reviewed_by' => 'objective_reviewed', 'approved_by' => 'objective_approval_decision'] as $field => $action) {
          if (isset($event->fields[$field]) && isset($lastDecision[$field])
              && ($event->action === $action || $event->fields[$field]['before'] !== null)) {
              $event->fields[$field]['before'] = $lastDecision[$field];
          }
          if ($event->action === $action) {
              $lastDecision[$field] = $event->actor;
          } elseif ($event->action === 'objective_resubmitted' || (($event->fields['status']['after'] ?? null) === 'Review Pending'
              && ($event->fields['status']['before'] ?? null) !== 'Review Pending' && $event->action !== 'objective_reviewed')) {
              unset($lastDecision[$field]);
          }
      }
  }

  return $presented;
 }
}
