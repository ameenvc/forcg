<?php
// Original CG guidance. No copyrighted standards text is embedded.
return [
 'version'=>'2026.11.17.2',
 'standards'=>[
  'ISO 9001:2015'=>['name'=>'ISO 9001:2015','code'=>'ISO 9001','domain'=>'Quality management','edition'=>'2015','purpose'=>'Quality management — consistent products and services, customer requirements and customer satisfaction.','manual'=>'Quality Manual, or part of an IMS Manual','module_usage'=>['Risk management'=>'Quality and process risks and opportunities','Compliance'=>'Applicable statutory and regulatory product/service requirements','Objectives'=>'Quality targets and customer/process performance','Internal audit'=>'Quality management-system audit criteria','NCR / corrective action'=>'Product, service and process nonconformities','Document Management'=>'Controlled quality procedures and evidence'],'themes'=>'Customer requirements, process performance, quality controls, customer feedback and improvement.','clauses'=>['context'=>'4','leadership'=>'5','planning'=>'6','support'=>'7','operations'=>'8','evaluation'=>'9','improvement'=>'10']],
  'ISO 14001:2015'=>['name'=>'ISO 14001:2015','code'=>'ISO 14001','domain'=>'Environmental management','edition'=>'2015','purpose'=>'Environmental management — environmental aspects and impacts, obligations and environmental performance.','manual'=>'Environmental coverage within an IMS Manual','module_usage'=>['Risk management'=>'Environmental aspects, impacts, risks and opportunities','Compliance'=>'Environmental legal and other obligations and evaluations','Objectives'=>'Environmental objectives and performance','Internal audit'=>'Environmental management-system audit criteria','NCR / corrective action'=>'Environmental nonconformities and corrective actions','Document Management'=>'Controlled environmental procedures and records'],'themes'=>'Environmental aspects and impacts, compliance obligations, operational controls, emergency preparedness and environmental performance.','clauses'=>['context'=>'4','leadership'=>'5','planning'=>'6','support'=>'7','operations'=>'8','evaluation'=>'9','improvement'=>'10']],
  'ISO 45001:2018'=>['name'=>'ISO 45001:2018','code'=>'ISO 45001','domain'=>'Occupational health and safety','edition'=>'2018','purpose'=>'Occupational health and safety management — hazards, OH&S risks, worker participation and safe working conditions.','manual'=>'Occupational health and safety coverage within an IMS Manual','module_usage'=>['Risk management'=>'OH&S hazards, risks and opportunities','Compliance'=>'OH&S legal and other obligations and evaluations','Objectives'=>'OH&S objectives and performance','Internal audit'=>'OH&S management-system audit criteria','NCR / corrective action'=>'OH&S incidents and nonconformities where applicable','Document Management'=>'Controlled OH&S procedures and evidence'],'themes'=>'Worker consultation and participation, hazards and OH&S risks, legal obligations, operational controls, incident investigation and OH&S performance.','clauses'=>['context'=>'4','leadership'=>'5','planning'=>'6','support'=>'7','operations'=>'8','evaluation'=>'9','improvement'=>'10']],
 ],
 'procedures'=>[
  'document-control'=>['title'=>'Document Control Procedure','route'=>'doc.home','clauses'=>'7.5',
   'purpose'=>'Control the creation, review, approval, availability, revision and retention of documented information.',
   'roles'=>'Document controller coordinates numbering, access and release. The document owner maintains technical content. Assigned reviewers and approvers check suitability before release. Users consult the current approved version.',
   'steps'=>[
    'Identify the need and responsible department. Check existing controlled documents before creating a new master-list record or raising an addition request.',
    'Prepare document content in Governance Hub drafts, assign the owner and document type, and attach supporting information through the document workflow. Classify confidentiality and access before distribution.',
    'Select authorized reviewers and approvers using the existing draft workflow. Resolve comments and rejected changes. A generated template is not an approval and must not be released until review and approval are complete.',
    'Release through the existing controlled release action. Verify document number, revision, effective date and approved content before making the document available to intended users.',
    'Raise change or removal requests against the correct existing document. Record the reason and proposed changes; retain prior revision and approval history. Identify obsolete documents and prevent unintended use using the organization’s approved retention arrangements.',
    'Review access, external documents, backups and retention periodically. Retain client-uploaded originals; remove a file link only when appropriate. Physical file deletion and retention periods require the organization’s approved controls.'
   ],'records'=>'Master list, controlled documents, addition/change/removal requests, reviewer decisions, revision history, attachments and access/retention arrangements.'],
  'risk-management'=>['title'=>'Risk and Opportunity Management Procedure','route'=>'risk.index','clauses'=>'6.1',
   'purpose'=>'Identify, assess, treat and monitor risks and opportunities affecting intended management-system results.',
   'roles'=>'Process owners identify and maintain risks. Assigned risk owners manage responses. Authorized reviewers review assessments and closure decisions. Management supplies resources and evaluates significant residual exposure.',
   'steps'=>[
    'Identify the process, context, interested parties, event, causes and consequences. Record relevant opportunities and applicable obligations. Select the responsible department and owner.',
    'Use the configured assessment criteria and risk matrix. Record the basis for likelihood and impact, existing controls and evidence. Do not substitute generated guidance for a verified assessment.',
    'Submit the assessment through the system review workflow. Address requested changes and record the agreed response, resources, target date and responsible people.',
    'Create mitigation actions against the correct risk, with measurable completion criteria and supporting evidence. Track due dates and escalate overdue or significant exposure through authorized roles.',
    'Review residual exposure and control effectiveness, using configured monitoring indicators and periodic reviews where enabled. Record changes to assumptions and emerging opportunities.',
    'Use authorized closure review with supporting evidence. Reopen or revise the record when circumstances change; retain the assessment, decisions and action history.'
   ],'records'=>'Risk register, assessment criteria, reviews, mitigation actions, monitoring records, evidence and closure decisions.'],
  'compliance-management'=>['title'=>'Legal and Other Requirements Procedure','route'=>'compliance.register','clauses'=>'ISO 14001: 6.1.3, 9.1.2; ISO 45001: 6.1.3, 9.1.2; ISO 9001: relevant statutory and regulatory product/service requirements',
   'purpose'=>'Identify applicable obligations, assign responsibility and evaluate fulfillment using verified evidence.',
   'roles'=>'Legal/compliance coordinator maintains the register. Responsible people gather evidence and implement obligations. Authorized evaluators verify outcomes. Management addresses gaps and resources.',
   'steps'=>[
    'Identify authoritative sources of applicable legal and other requirements. Confirm jurisdiction, site, process, regulator and applicability before entering the legal register.',
    'Record the requirement, supporting document, responsible person, department and evaluation frequency. Keep source and edition details current; do not treat a subscribed ISO standard as a law.',
    'Submit entries through the configured review workflow. Evaluate compliance using current records and evidence, recording the rationale and any limits to the evaluation.',
    'Register linked licences and permits with verified issue/expiry dates and ownership. Plan renewals before expiry and keep evidence of the authority’s decision.',
    'Address partial or noncompliance through assigned actions and appropriate escalation. Use corrective-action records when warranted; independently verify effectiveness where required.',
    'Monitor regulatory changes and update applicability and evaluation plans. Retain previous evaluations, sources, approvals and renewal records.'
   ],'records'=>'Legal requirements register, source documents, evaluations, licences/permits, renewal evidence and corrective actions.'],
  'objectives-management'=>['title'=>'Objectives and Performance Management Procedure','route'=>'objectives.portfolio','clauses'=>'6.2, 9.1',
   'purpose'=>'Set measurable objectives aligned with policy, evaluate performance and address gaps.',
   'roles'=>'Management approves priorities and resources. Objective owners define targets and collect results. Assigned reviewers verify performance and decisions. Process owners implement agreed actions.',
   'steps'=>[
    'Define the objective, relevant policy/process, responsible owner, reporting unit and baseline. Consider significant risks, obligations and stakeholder needs.',
    'Set a measurable target, reporting period, due date, resources and measurement method. Use the configured lifecycle and reporting periods rather than assuming annual closure.',
    'Submit through the objective review workflow. Resolve feedback and record approval before treating the target as committed.',
    'Record actual results with source-backed evidence for each reporting period. Verify units, calculation method and data quality before review.',
    'Compare actual performance with the target. Investigate deviations, assign corrective or improvement actions, and monitor completion.',
    'Review continuing suitability, carry forward or close through authorized decisions, and retain result history and supporting records.'
   ],'records'=>'Objectives, approved targets, period results, evidence, review decisions, improvement actions and lifecycle history.'],
  'internal-audit'=>['title'=>'Internal Audit Procedure','route'=>'audit.workspace','clauses'=>'9.2',
   'purpose'=>'Plan and conduct evidence-based internal audits and follow up findings independently.',
   'roles'=>'Audit coordinator maintains the program and schedules. Competent auditors preserve objectivity. Auditees provide access and evidence. Finding owners investigate and act. Authorized reviewers verify responses and closure.',
   'steps'=>[
    'Plan an audit program considering process importance, risks, changes and previous results. Select standards from the central register and define scope, criteria and audit objectives.',
    'Create the corresponding schedule with department, dates, auditors, auditees, budgeted time and focus. Check competence, availability and independence; communicate the arrangements.',
    'Prepare or link suitable checklists and review current controlled documents. During the audit, sample objective evidence and record what was examined.',
    'Record findings against the corresponding schedule and relevant requirement, supported by factual evidence. Distinguish conformity, observations and nonconformities; do not fabricate outcomes.',
    'Generate and review the audit report, confirm factual accuracy and distribute to authorized recipients. Keep findings linked to the schedule for traceability.',
    'Follow corrective actions through investigation, response review, implementation and effectiveness verification. Report outstanding findings and retain the program, schedules, checklists, reports and closure decisions.'
   ],'records'=>'Audit program, schedules, competence records, completed checklists, evidence, reports, linked findings and follow-up decisions.'],
  'corrective-action'=>['title'=>'Nonconformity and Corrective Action Procedure','route'=>'action.viewlist','clauses'=>'ISO 9001 / ISO 14001: 10.2; ISO 45001: 10.2',
   'purpose'=>'Contain nonconformity, determine causes, implement corrective action and verify effectiveness.',
   'roles'=>'Reporter records factual evidence. Responsible owner investigates and implements actions. Department-head review applies where configured. Authorized plan and closure reviewers make the required independent decisions.',
   'steps'=>[
    'Open an NCR against the correct source or audit schedule. Record the unmet requirement, factual finding, evidence, owner and due date. Address immediate consequences and any necessary containment.',
    'Investigate causes with appropriate people, consider similar issues elsewhere, and record verified root cause rather than restating the symptom.',
    'Propose correction and corrective action with responsibilities, due dates and effectiveness criteria. Submit through department-head review where configured and authorized action-plan review.',
    'Resolve requested changes before implementation. Record progress accurately, upload evidence or references as required by the workflow, and report completion only when actions are implemented.',
    'An authorized closure reviewer independently verifies evidence and effectiveness. Completion percentage alone does not demonstrate effectiveness or authorize closure.',
    'Close only after the required decision. Request further work when evidence is insufficient, update relevant risks or controls, and retain investigation, decisions and implementation records.'
   ],'records'=>'NCR, containment, cause analysis, action plan, review decisions, implementation evidence and effectiveness/closure records.'],
 ],
];
