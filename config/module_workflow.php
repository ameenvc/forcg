<?php
return [
 'queued_document_notifications'=>(bool)env('QUEUED_DOCUMENT_NOTIFICATIONS',false),
 'reminders'=>[
  'initial_days'=>(int)env('RISK_MISSING_ACTION_REMINDER_DAYS',6),
  'repeat_days'=>(int)env('MODULE_REMINDER_REPEAT_DAYS',7),
  'max_attempts'=>(int)env('MODULE_REMINDER_MAX_ATTEMPTS',3),
 ],
 'report_grace_days'=>(int)env('OBJECTIVE_REPORT_GRACE_DAYS',7),
 'draft_retention_days'=>(int)env('MODULE_DRAFT_RETENTION_DAYS',30),
];
