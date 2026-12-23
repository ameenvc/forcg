@once
@include('shared.people.assigned-assets')
<script defer src="{{ asset('js/audit-catalog.js') }}?v={{ filemtime(public_path('js/audit-catalog.js')) }}"></script>
<script defer src="{{ asset('js/audit-workspace-layout.js') }}?v={{ filemtime(public_path('js/audit-workspace-layout.js')) }}"></script>
<script defer src="{{ asset('js/audit-module.js') }}?v={{ filemtime(public_path('js/audit-module.js')) }}"></script>
@include('shared.forms.risk-assets')
@include('shared.forms.quick-view-assets')
<link rel="stylesheet" href="{{ asset('css/audit-module.css') }}?v={{ filemtime(public_path('css/audit-module.css')) }}">

<link rel="stylesheet" href="{{ asset('css/audit-workspace-layout.css') }}?v={{ filemtime(public_path('css/audit-workspace-layout.css')) }}">
<link rel="stylesheet" href="{{ asset('css/audit-catalog.css') }}?v={{ filemtime(public_path('css/audit-catalog.css')) }}">
<link rel="stylesheet" href="{{ asset('css/audit-experience.css') }}?v={{ filemtime(public_path('css/audit-experience.css')) }}">
<script defer src="{{ asset('js/audit-experience.js') }}?v={{ filemtime(public_path('js/audit-experience.js')) }}"></script>
<script defer src="{{ asset('js/audit-ncr-assistance.js') }}?v={{ filemtime(public_path('js/audit-ncr-assistance.js')) }}"></script>
<script defer src="{{ asset('js/audit-evidence-uploads.js') }}?v={{ sha1_file(public_path('js/audit-evidence-uploads.js')) }}"></script>
<link rel="stylesheet" href="{{ asset('css/audit-planning.css') }}?v={{ filemtime(public_path('css/audit-planning.css')) }}">
<script defer src="{{ asset('js/audit-planning.js') }}?v={{ filemtime(public_path('js/audit-planning.js')) }}"></script>
<script defer src="{{ asset('js/audit-ncr-workflow.js') }}?v={{ filemtime(public_path('js/audit-ncr-workflow.js')) }}"></script>
@endonce
