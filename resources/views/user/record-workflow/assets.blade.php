@include('shared.forms.notice-assets')
@include('shared.forms.quick-view-assets')
@include('shared.forms.task-dialog-assets')
@once
<link rel="stylesheet" href="{{ asset('css/risk-forms.css') }}?v={{ filemtime(public_path('css/risk-forms.css')) }}">
<link rel="stylesheet" href="{{ asset('css/risk-header-actions.css') }}">
<link rel="stylesheet" href="{{ asset('css/cgbod-forms.css') }}?v={{ filemtime(public_path('css/cgbod-forms.css')) }}">
<link rel="stylesheet" href="{{ asset('css/record-workflow.css') }}?v={{ filemtime(public_path('css/record-workflow.css')) }}">
<script defer src="{{ asset('js/record-workflow.js') }}?v={{ filemtime(public_path('js/record-workflow.js')) }}"></script>
<script defer src="{{ asset('js/record-intake-draft.js') }}?v={{ filemtime(public_path('js/record-intake-draft.js')) }}"></script>
<script defer data-explicit-choice-controls src="{{ asset('js/risk-choice-controls.js') }}?v={{ filemtime(public_path('js/risk-choice-controls.js')) }}"></script>
@endonce
