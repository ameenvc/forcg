@once
<link rel="stylesheet" href="{{ asset('css/governance-profile-help.css') }}?v={{ sha1_file(public_path('css/governance-profile-help.css')) }}">
<script defer src="{{ asset('js/governance-profile-help.js') }}?v={{ sha1_file(public_path('js/governance-profile-help.js')) }}"></script>
@endonce
@php
 $processHelp=$field==='processes';
 $options=$processHelp?[
 'Sales and customer requirements','Design and development','Purchasing and supplier management','Manufacturing / operations','Quality control and inspection','Maintenance','Warehousing and logistics','Project management','Service delivery','Human resources and training','Health, safety and environment','Document control','Internal audit','Management review'
 ]:[
 'Top management: approve policies and objectives, assign accountability and authorize resources.',
 'Management-system coordinator: maintain the system, coordinate audits and report performance to management.',
 'Process / department owners: implement controls, maintain records and manage risks and objectives for their processes.',
 'Document controller: maintain document references, coordinate review and approval, and control current and obsolete versions.',
 'Risk owners: assess assigned risks, implement mitigation and monitor effectiveness.',
 'Compliance coordinator: identify applicable obligations, coordinate evaluations and track licence renewals.',
 'Internal auditors: conduct objective audits, record evidence and report findings while maintaining independence.',
 'NCR / action owners: investigate causes, implement corrective actions and provide evidence.',
 'Authorized reviewers and approvers: verify suitability and evidence, request changes and approve within their assigned authority.',
 'Workers and employees: follow controlled instructions, report issues and participate in applicable improvement and safety activities.'
 ];
@endphp
<div class="governance-profile-help" data-profile-help data-profile-target="profile-{{ $field }}">
<p id="profile-{{ $field }}-help" class="document-field-help">{{ $processHelp?'Describe the main activities and how work passes between them. Choose examples below, then tailor the text to your actual business.':'Describe who does what and what they are authorized to decide. Use company job titles or functions; these are organizational responsibilities, not software access permissions. Name the accountable person if helpful.' }}</p>
<details><summary>{{ $processHelp?'Choose processes or use a sample workflow':'Choose role examples' }}</summary>
<div class="governance-suggestion-options">
@foreach($options as $option)
<label><input type="checkbox" value="{{ $option }}" data-profile-option> <span>{{ $option }}</span></label>
@endforeach
</div>
<button type="button" class="btn document-secondary" data-profile-insert disabled>{{ $processHelp?'Add selected processes':'Add selected role examples' }}</button>
@if($processHelp)
<label class="governance-sample-label" for="process-workflow-sample">Sample process interactions</label>
<select class="form-control" id="process-workflow-sample" data-profile-sample><option value="">Choose your business type</option>
@foreach([
 'Manufacturing'=>'Sales and customer requirements → design / planning → purchasing → manufacturing → inspection → delivery → customer feedback. Maintenance, training and document control support these activities.',
 'Service business'=>'Customer enquiry → review of requirements → service planning → service delivery → verification → customer feedback. Purchasing, training and document control support service delivery.',
 'Construction / projects'=>'Tender and contract review → project planning → design coordination → procurement → site execution → inspection → handover. Safety, environmental controls and change management apply throughout.',
 'Logistics / warehousing'=>'Customer order → transport / warehouse planning → receipt and storage → picking / dispatch → delivery → customer feedback. Maintenance, supplier controls and safety checks support operations.'
] as $label=>$sample)<option value="{{ $sample }}">{{ $label }}</option>@endforeach
</select><button type="button" class="btn document-secondary" data-profile-add-sample disabled>Add sample workflow</button>
@endif
<p class="document-field-help">Examples are added to your text. Review and edit them before saving; no existing text is replaced.</p>
</details>
<p class="document-field-help" data-profile-feedback role="status" aria-live="polite"></p>
</div>
