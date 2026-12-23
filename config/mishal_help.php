<?php

return [
    'hse' => [
        ['hse', 'hse observation', 'hse obervation', 'safety observation', 'safety obervation', 'observation', 'obervation'],
        'hseobservation.addissue',
        [
            'Open HSE Observations and choose Add observation.',
            'Select Category, Type and Responsible Department. Enter the area if known, a short Title and the facts in What was observed.',
            'Select the person responsible and set the Due date. Add a Recommended action and supporting files if available.',
            'Select Submit observation. The record enters Awaiting actions. The person assigned responsibility can then open it and propose an action.',
            'Example title: Blocked walkway near the warehouse entrance. Describe what was blocking it, where it was and who could be affected.',
        ],
    ],
    'nearmiss' => [
        ['near miss', 'near-miss'], 'nearmiss.addissue',
        ['Open Near Miss and add an issue.', 'Describe what occurred, where it happened and what could have happened. Add the information requested by the form and any available evidence.', 'Submit, then open the record in the Near Miss register to follow assigned actions.'],
    ],
    'incidentreport' => [
        ['incident', 'incident report'], '/user/report/add',
        ['Open Incident Reporting and start a new report.', 'Record the incident date and location, what happened, and the immediate response. Add available evidence and witness details where applicable.', 'Submit the report and track the review and investigation in the incident register.'],
    ],
    'correctiveaction' => [
        ['ncr', 'nonconformity', 'non-conformance', 'corrective action'], '/user/corrective/addcorrective',
        ['Open NCR & corrective actions and add an issue.', 'Describe the nonconformity and supporting evidence. Select the category, type and department requested by the form.', 'Assign the correction owner and due date where required, then submit. Track correction, corrective action and verification from the record.'],
    ],
    'auditmanagement' => [
        ['audit', 'internal audit', 'audit schedule'], 'audit.schedule.create',
        ['Open Internal Audit and choose the schedule option.', 'Select the department, planned date and auditors. Complete the scope and other fields shown.', 'Save the schedule. Open the audit record to prepare the checklist and, after execution, record findings.'],
    ],
    'riskmanagement' => [
        ['risk', 'enterprise risk'], 'risk.addrisk',
        ['Open Enterprise Risk, then Register and start a new risk.', 'Describe the risk, its causes and potential consequences. Record existing controls and assess it using your configured criteria.', 'Select the owner and submit. Use the risk record to track treatments and subsequent review.'],
    ],
    'complaintmanagement' => [
        ['complaint', 'customer complaint'], '/user/complaint/add',
        ['Open Customer Complaints and add a complaint.', 'Select the customer and enter the complaint details. Include dates, references and supporting evidence where available.', 'Submit and track investigation and follow-up from the complaint register.'],
    ],
    'change_log' => [
        ['change management', 'change request', 'change log', 'moc'], 'change-log.create',
        ['Open Change Management and choose Raise change request.', 'Describe the proposed change, reason and potential impacts. Fill in the ownership and review fields shown on the form.', 'Submit for the configured review and approval workflow. Check the request record before starting implementation.'],
    ],
    'managementreview' => [
        ['management review', 'review meeting'], 'management.addmanagementreview',
        ['Open Management Review and choose Schedule meeting.', 'Set the date, time and location. Choose the agenda types and participants, including management attendees, and save.', 'Use Review Brief to add relevant inputs. Open the meeting to record minutes, decisions and assigned follow-up.'],
    ],
    'calibration' => [
        ['instrument', 'calibration instrument', 'calibration equipment'], 'calibration.add.instruments',
        ['Open Calibration and choose Add instruments if the option is available to you.', 'Enter the instrument identification, location and calibration details requested by the form.', 'Save and use the calibration register to track status and due dates.'],
    ],
];
