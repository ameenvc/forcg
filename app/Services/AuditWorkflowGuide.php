<?php
namespace App\Services;
/** Shared by action guards and the user guide; NCR steps come from its live workflow presenter. */
class AuditWorkflowGuide
{
 const ACTION_LABELS=['delete_auditor'=>'Remove auditor from roster','delete_certificate'=>'Remove auditor certificate','accept'=>'Accept audit schedule','request_changes'=>'Request schedule changes','complete'=>'Mark audit complete','close'=>'Close audit','archive'=>'Archive audit','delete'=>'Archive audit','reschedule'=>'Reschedule audit','progress100'=>'Complete finding actions','progress50'=>'Update action progress to 50%','progress25'=>'Update action progress to 25%','progress0'=>'Reset action progress','delete_finding'=>'Delete audit finding'];
 const COMPLETION_RULE='Complete an execution record for every linked checklist, and finish all remaining checkpoint answers before marking the audit complete.';
 const CLOSURE_RULE='Resolve and close the linked findings before final audit closure.';
 const EXPECTED_STATUS=['accept'=>'Planned','request_changes'=>'Planned','complete'=>'Accepted','reschedule'=>'Accepted','close'=>'Completed'];
 public static function expectedStatus($action){return self::EXPECTED_STATUS[$action]??null;}
 public function steps():array{return [
  ['title'=>'Plan','role'=>'Audit coordinator','method'=>'Create one schedule or prepare all departments together. Confirm scope, ISO clauses, dates, auditor independence and auditees. Saved schedules await acceptance.'],
  ['title'=>self::ACTION_LABELS['accept'],'role'=>'Department head / assigned auditee','method'=>'Review a '.self::EXPECTED_STATUS['accept'].' schedule. Accept it or request changes. The coordinator corrects and resubmits a rejected schedule.'],
  ['title'=>'Record the audit','role'=>'Assigned auditor','method'=>'Open My audits to find your assignments. After acceptance, Fill checklist opens the first ready checklist and Continue checklist resumes saved answers. Each checkpoint has Evidence checked, Result and Remarks fields. Use Next unanswered and Save draft; Continue audit then opens the next checklist or the submission review. Unapproved templates show a setup message instead of an answer-entry button. Conforming, Nonconforming and Not applicable are recorded separately.'],
  ['title'=>self::ACTION_LABELS['complete'],'role'=>'Assigned auditor','method'=>self::COMPLETION_RULE.' Completion moves the audit to '.self::EXPECTED_STATUS['close'].'. Finding actions may continue after audit completion.'],
  ['title'=>'Resolve findings (if any)','role'=>'Finding owner / reviewer','method'=>'NCRs can be raised while recording the audit and run alongside audit completion. Record correction, root cause and corrective action, obtain required reviews, implement actions and verify effectiveness before final audit closure.'],
  ['title'=>self::ACTION_LABELS['close'],'role'=>'Audit coordinator','method'=>self::CLOSURE_RULE.' Final closure retains the audit, records and evidence for reference.']
 ];}
 public function findingSteps():array{return app(AuditNcrWorkflow::class)->describe()['steps'];}
}
