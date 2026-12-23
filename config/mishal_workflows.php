<?php

// Each entry contains the question pattern, optional destination, link label,
// and ordered instructions. A null destination uses the module's landing page.
return [
    'energyperformance' => [
        ['baseline|reading|meter|verify|approve', 'energy.index', 'Energy Management', [
            'Open the energy performance indicator (EnPI) in Energy Management.',
            'For a baseline, record the reference period and method from its baseline section. For a reading, enter the measured energy and the reporting period in the indicator record.',
            'Use the review or approval action shown to the assigned reviewer or approver. Check evidence, comparability and units before making a decision.',
        ]],
        ['trend|analysis|compare', 'energy.analysis', 'Energy analysis', [
            'Open Energy Management → Analysis. Choose the relevant reporting period and indicator.',
            'Compare verified, comparable results and check data quality before interpreting a trend.',
        ], ['energy-analysis']],
        ['add|create|indicator|enpi', 'energy.create', 'Add energy indicator', [
            'Open the new EnPI form and define its name, scope, energy source, units and measurement method.',
            'Assign the owner and reviewers as prompted. Save the indicator, then open its record to add the baseline or readings.',
        ], ['energy-edit']],
    ],
    'riskmanagement' => [
        ['(?:see|view|find|open|browse|locate)\b.*\bmitigation', 'mitigations.index', 'Mitigation actions', [
            'Open Mitigation actions from the Risk module. Use the available year, owner and status filters to narrow the list.',
            'Open an action to see its linked risk, owner, due date and progress.',
        ]],
        ['mitigation|treat|reduce', 'risk.index', 'Risk register', [
            'Find the risk in Register and open its record. Check the current rating and existing controls.',
            'Use the available mitigation action on the risk. Define the treatment, owner, due date and evidence expected.',
            'Track the treatment in Mitigation actions. Check residual exposure at the next risk review.',
        ]],
        ['monitor|indicator|kri|threshold', 'risk.kri.index', 'Risk indicators', [
            'Open Risk indicators and select the indicator linked to the relevant risk.',
            'Check the threshold and latest recorded value. Record a reading or escalate the breach using the options available to your role.',
        ]],
        ['review|approve|close|reopen', 'risk.index', 'Risk register', [
            'Open the matching risk and check its stage, assessment and current controls.',
            'Use the review or closure action shown on that record if it is assigned to you. Record the rationale and any remaining exposure.',
        ]],
        ['analysis|trend|dashboard|overview', 'risk.analysis', 'Risk analysis', [
            'Open Risk Overview and apply the relevant scope. Open the chart or metric link to inspect the underlying risks.',
        ], ['risk-analysis-page']],
    ],
    'correctiveaction' => [
        ['root cause|why analysis|investigat|corrective plan', null, '', [
            'Open the NCR in the register and review the original requirement, observation and evidence.',
            'Use the action section available at the current stage. Record the immediate correction separately from the root cause and the action that prevents recurrence.',
            'Attach evidence and submit for the configured review. Check the implementation and effectiveness before closure.',
        ]],
        ['review|approve|verify|close|reopen|respond', null, '', [
            'Open the matching NCR and use its workflow status to locate the current step.',
            'If assigned, open the available review or response action, examine the evidence and record your decision or requested changes.',
            'For closure, confirm implementation and document how effectiveness was verified.',
        ]],
    ],
    'auditmanagement' => [
        ['checklist|audit execution|conduct|evidence', 'audit.workspace', 'Audit workspace', [
            'Open the Audit workspace, find the scheduled audit and open it.',
            'Check the scope and auditors. In the audit execution area, open or link the applicable checklist and record responses and evidence during the audit.',
        ]],
        ['finding|nonconform|follow.up|close|review', 'audit.workspace', 'Audit workspace', [
            'Open the audit and find its linked findings, or use the audit findings register.',
            'Open the finding to review the observation, requirement, owner, due date and evidence. Use the workflow action visible to your role to submit, review or close the response.',
        ]],
        ['overview|analysis|trend', 'audit.analysis', 'Audit overview', [
            'Open Audit overview, choose the reporting scope and open a linked metric to review matching schedules or findings.',
        ], ['audit-analysis-page']],
    ],
    'compliance' => [
        ['licen[cs]e|permit|renew', 'user.compliance.viewlicensepermit', 'Licences and permits', [
            'Open the licences and permits list and find the record by permit or licence identifier.',
            'Check the expiry date, responsibility and renewal status. Use the record’s available renewal or update option and retain supporting evidence.',
        ]],
        ['add|create|record', '/user/compliance/add', 'Add compliance requirement', [
            'Open the compliance add form. Record the requirement, its source and the scope where it applies.',
            'Complete the ownership and review fields displayed, then save. Locate it in the Compliance register.',
        ]],
        ['review|assess|evaluate|complied|evidence', null, '', [
            'Find the obligation in the Compliance register and open it. Read the requirement and confirm whether it applies to the process or site.',
            'Record the compliance status with supporting evidence where you own the evaluation. Assign action for any gap using your local process.',
        ]],
    ],
    'documentmanagement' => [
        ['pin|master list|issued|find|download', 'doc.home', 'Document master list', [
            'Open Master list and use search or the document Type filter to find the record. Select a pinned type to view that type only.',
            'Open the issued record to check the document number and revision. Use its file or export action when available.',
        ]],
        ['request|revision|add|create|upload', 'doc.add', 'Document request form', [
            'Open Document Management and start the applicable document request. Identify the document and describe what is new or changing.',
            'Complete the fields shown and submit through the request workflow. Track its review in the request register.',
        ]],
        ['review|approve|publish|release', null, '', [
            'Open the matching document request or Governance Hub draft. Compare the proposed revision and the current issued document.',
            'Use the review or approval action shown to your assigned role. Check the master list after issue to verify the approved revision.',
        ]],
    ],
    'managementreview' => [
        ['brief|esg|agenda|directly|review inputs', 'management.brief', 'Review Brief', [
            'Open Review Brief and find the relevant live indicator. Open the source link to inspect the matching records.',
            'Select the item. Use Add to agenda and choose a meeting, or use Review directly if available to record a comment and assign follow-up.',
        ]],
        ['minutes|decision|attendance|conclusion|complete|close', 'management.meetings', 'Meetings and minutes', [
            'Open Meetings and minutes and select the meeting. Record notes under the standing agenda and decisions for added items.',
            'Assign owners and due dates for commitments and complete the applicable ISO conclusions.',
            'When the closeout checks are clear, enter actual attendance and approve the minutes if authorized.',
        ]],
        ['action|effectiveness|follow.up', 'management.actions', 'Action follow-up', [
            'Open Action follow-up. Filter by source and year, including earlier open items if needed.',
            'Open the action, record completion evidence and complete it if assigned. Record the effectiveness outcome when the planned check is due.',
        ]],
        ['analysis|chart|trend', 'management.analysis', 'Management Review analysis', [
            'Choose the reporting year and open a chart bar to see the matching meetings, decisions or actions. The overdue backlog reflects the current open position.',
        ], ['management-analysis-page']],
    ],
    'objectives' => [
        ['add|create|set up', '/user/objectives/addobjectives', 'Add objective', [
            'Open the objective form and select the accountable department or owner as prompted.',
            'Define what is measured, the baseline and target, and the reporting frequency. Submit through the displayed workflow.',
        ]],
        ['report|result|update|measure|review|approve', 'user.objectives.folders', 'Objectives', [
            'Open the relevant department folder and find the objective. Check its cycle, measurement criteria and target.',
            'Use the available report or review action for the relevant period. Enter the actual result with its evidence, or review it if assigned.',
        ]],
        ['target|analysis|trend|performance', 'objectives.analysis', 'Objective analysis', [
            'Choose the scope and reporting cycle. Open the relevant metric to inspect the objectives and their latest results.',
        ]],
    ],
    'opportunity' => [
        ['add|raise|create|log', 'opportunity.addopp', 'Add opportunity', [
            'Open the opportunity form and describe the improvement, its expected benefits and the responsible owner.',
            'Complete the evaluation fields shown and submit. Open the opportunity register to follow review and implementation.',
        ]],
        ['review|approve|implement|evaluate|close|benefit', null, '', [
            'Open Opportunities and select the record. Review the expected benefits, effort and ownership.',
            'Use the actions shown for its stage to record the evaluation or implementation progress. Compare actual benefits with the original estimate when closing.',
        ]],
    ],
    'ohsrisk' => [
        ['add|create|assess|hazard', 'addohsrisk', 'Add health and safety risk', [
            'Start the assessment and identify the activity, hazard, people exposed and potential consequence.',
            'Record existing controls and use the assessment criteria shown. Add further controls with ownership where needed and send for review.',
        ]],
        ['review|approve|control|update', null, '', [
            'Open the assessment in the OHS risk register. Check the activity, hazard, current controls and residual risk.',
            'If the assessment is assigned to you, use its available review action and record any changes needed to the controls.',
        ]],
    ],
    'enviaspects' => [
        ['add|create|identify|assess', '/user/enviaspects/add', 'Add environmental assessment', [
            'Start the assessment and identify the activity, environmental aspect and resulting impact.',
            'Enter the criteria shown, controls and any additional actions. Save and use the register to follow review.',
        ]],
        ['review|approve|significant|control|update', null, '', [
            'Open the assessment in the environmental aspects register. Review the aspect, impact, controls and significance rationale.',
            'Use the review option available at its current stage. Record how any change affects the controls and monitoring.',
        ]],
    ],
    'contextmanagement' => [
        ['interested party|stakeholder', 'user.context.parties', 'Interested Party Register', [
            'Open Interested Party Register and find or add the party.',
            'Record the relevant needs and expectations and their implications. Review the entry when the party’s needs change.',
        ]],
        ['add|create|issue|internal|external|context', 'user.context.overview', 'Issue Register', [
            'Open Enterprise Profile & Scope → Issue Register. Find the existing issue or choose Add issue.',
            'Record the internal or external issue and its relevance to the management system. Revisit it when conditions or evidence change.',
        ]],
    ],
    'change_log' => [
        ['review|approve|impact|implement|verify|close', 'change-log.index', 'Change Management register', [
            'Open Change Management and find the request. Check its current stage, affected areas and impact assessments.',
            'Use the action available to your role to review, approve or record implementation progress. Check the evidence and outstanding actions before closure.',
        ]],
        ['analysis|trend', 'change-log.analysis', 'Change Management analysis', [
            'Open Analysis and select the relevant scope. Check the source request before acting on an aggregate.',
        ]],
    ],
    'customer_satisfaction' => [
        ['survey|feedback|send|respond|questionnaire|evaluation', null, '', [
            'Find the customer in Customer Satisfaction and open its available evaluation or questionnaire.',
            'Check the customer and period before entering feedback or sharing the survey via the available sending option. Review submitted responses in the customer history.',
        ]],
        ['analysis|trend|score', 'customer.analysis', 'Customer satisfaction analysis', [
            'Open Customer satisfaction analysis and review the results. Check the response coverage before comparing periods or drawing conclusions.',
        ]],
    ],
    'elearning' => [
        ['assigned|lesson|due|continue|complete|training|quiz', 'elearning.micro.assigned', 'Assigned learning', [
            'Open Assigned learning and choose a course or lesson assigned to you.',
            'Follow the content in order and complete the activity or assessment shown. Return to Assigned learning to check progress.',
        ]],
        ['find|browse|course', 'elearning.courses', 'Course catalog', [
            'Open Courses to find the course. Use Assigned learning to continue any course already assigned to you.',
        ]],
    ],
    'complaintmanagement' => [
        ['review|investigat|respond|resolution|close|overdue', null, '', [
            'Open the complaint in the register and check the response owner, target date and available actions.',
            'Record the investigation, resolution and customer communication where assigned. Confirm evidence before closing the complaint.',
        ]],
    ],
    'vendormanagement' => [
        ['review|approve|approval', 'vendor.approvals', 'Vendor approvals', [
            'Open Vendor approvals and select the relevant review or approval queue.',
            'Open the assigned vendor and check its details, evidence and current stage before recording your decision.',
        ], ['review-vendor', 'approve-vendor']],
        ['evaluat|scorecard|reevaluat|performance', 'vendor.index', 'Vendor register', [
            'Open the Vendor register. Filter by evaluation status or search for the supplier.',
            'Open the supplier and inspect its last evaluation and next due date. Use the evaluation option when available to your role.',
        ]],
        ['analysis|performance trend|dashboard', 'vendor.analysis', 'Vendor analysis', [
            'Open Vendor analysis and choose the relevant filters. Check the supplier records behind the metrics before assigning follow-up.',
        ], ['vendor-analysis-page', 'enable-all']],
        ['add|create|register a vendor|register a supplier', '/user/vendor/addvendor', 'Add vendor', [
            'Start Add vendor, complete the supplier identity and relevant classifications, then submit. Check the vendor register for its current review status.',
        ]],
    ],
    'incidentreport' => [
        ['investigat|review|approve|close|corrective', 'incidentregister', 'Incident register', [
            'Find the incident in the register and open its record. Check the investigation assignment and current stage.',
            'If assigned, use the visible investigation or review action. Document facts, findings and follow-up, then submit through the record’s workflow.',
        ]],
    ],
    'hr' => [
        ['training|competenc|training need', '/user/hr/trainingregister', 'Training register', [
            'Open the HR training register and find the applicable record. Review the requirement, people and completion evidence.',
            'Use the available form to enter training information if your role permits it.',
        ]],
        ['job|role|description', 'hr.register', 'HR register', [
            'Open the HR register and select the relevant job record. Check its current details and use the edit option if authorized.',
        ]],
    ],
    'maintainance' => [
        ['request|repair|breakdown|work order', 'maintenance', 'Maintenance requests', [
            'Open Maintenance Requests. Select the equipment or enter the asset details the form asks for.',
            'Describe the fault, location and impact, then submit the request or open the existing one to check its status.',
        ]],
        ['preventive|schedule|plan|equipment', 'maintenance.total', 'Maintenance register', [
            'Open the Maintenance register, find the equipment, and check its plans or history.',
            'Use the available plan or equipment action for your role. Check responsibility and the next scheduled date.',
        ]],
    ],
    'hse' => [
        ['review|approve|verify|close|reopen', 'hseobservation.index', 'HSE observations', [
            'Open the observation and check its action status and supporting evidence.',
            'If the review is assigned to you, use the review action shown for that stage and record whether the action is acceptable.',
            'Use closure only after the action is complete and its evidence has been checked.',
        ]],
        ['analysis|trend', 'hseobservation.analysis', 'HSE analysis', [
            'Open HSE analysis and choose the relevant scope. Use the linked register view to inspect the observations behind the totals.',
        ], ['hse-analysis-page']],
    ],
    'emergencyresponse' => [
        ['add|create|plan|schedule', 'emergency.addemergencyresponse', 'Add emergency response', [
            'Open Emergency Response and start a new entry. Enter the scenario, location and response arrangements requested on the form, then save.',
        ]],
        ['drill|report|corrective|follow.up', 'emergency.register', 'Emergency response register', [
            'Open the relevant emergency response entry and locate the drill.',
            'Use the drill report option to record what occurred, lessons and evidence. Link corrective follow-up where needed.',
        ]],
    ],
    'calibration' => [
        ['due|overdue|expired|status', 'calibration.viewlist', 'Calibration status list', [
            'Open the calibration status list and filter by the instrument or its calibration status.',
            'Open the instrument to confirm the recorded due date and evidence before planning or updating calibration.',
        ]],
        ['record|perform|certificate|external|internal|update|review', 'calibration.viewlist', 'Calibration status list', [
            'Find the instrument, open its record and confirm its calibration method.',
            'Use the available internal or external calibration action. Enter the result and applicable dates and attach the supporting certificate or evidence.',
        ]],
    ],
    'occhealth' => [
        ['assessment|record|find|review|update', 'employeehealthrecords', 'Occupational health register', [
            'Open the Occupational Health register with an authorized account. Find the relevant record within your assigned access.',
            'Use the available record actions and record only the information required by the authorized workflow.',
        ]],
    ],
    'wastemanagement' => [
        ['transfer|dispose|disposal|approval|approve|review', 'waste.register', 'Waste register', [
            'Find the waste item in the register and check its current process stage.',
            'For an eligible item, choose Transfer Request from Actions. Open the subsequent approval or disposal action when it is available to your role and record the supporting evidence.',
        ]],
        ['add|record|create|quantity', 'waste.register', 'Waste register', [
            'Open the Waste register and start the available entry. Select the waste type, record the quantity and unit, and identify where it originated.',
            'Save and check the item’s current stage before requesting transfer or disposal.',
        ]],
    ],
    'nearmiss' => [
        ['respond|propose|investigat|review|close|follow.up', 'nearmiss.index', 'Near Miss register', [
            'Open the near miss and check the assigned owner and current stage.',
            'Record what could have led to harm and what can prevent recurrence. Use the response or review action displayed for your role, and attach evidence where available.',
        ]],
        ['trend|analysis', 'nearmiss.analysis', 'Near Miss analysis', [
            'Open Near Miss analysis to review patterns. Open the source register to check individual reports before assigning follow-up.',
        ], ['nearmiss-analysis-page']],
    ],
    'esg_scoring' => [
        ['evidence|emission|upload|review|verify', 'esg.evidence.index', 'ESG evidence register', [
            'Open Evidence & emissions from the ESG scorecard. Choose the applicable evidence type and reporting period and attach the source document.',
            'After submission, a different authorized reviewer can accept or reject the evidence. Check its status and coverage in the register.',
        ]],
        ['score|coverage|material|analysis', 'user.score', 'ESG scorecard', [
            'Open the ESG scorecard and inspect indicator coverage and supporting sources before interpreting the score. Check the evidence register for emissions records.',
        ]],
    ],
    'audit_readiness' => [
        ['assess|review|evidence|gap|create|update', 'audit.readiness.index', 'Audit Readiness', [
            'Open Audit Readiness and choose the relevant assessment or start one. Set its scope and select the applicable standard.',
            'Work through the assessment, recording evidence and gaps. Use the linked modules to follow up on the gaps identified.',
        ]],
    ],
];
