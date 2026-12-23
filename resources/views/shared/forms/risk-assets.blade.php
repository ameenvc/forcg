@include('shared.forms.notice-assets')
@include('shared.forms.task-dialog-assets')
@once
<link rel="stylesheet" href="{{ asset('css/risk-forms.css') }}?v={{ filemtime(public_path('css/risk-forms.css')) }}">
<script defer src="{{ asset('js/risk-rating-controls.js') }}?v={{ filemtime(public_path('js/risk-rating-controls.js')) }}"></script>
<script defer src="{{ asset('js/risk-form-controls.js') }}?v={{ filemtime(public_path('js/risk-form-controls.js')) }}"></script>
<script defer src="{{ asset('js/risk-choice-controls.js') }}?v={{ filemtime(public_path('js/risk-choice-controls.js')) }}"></script>
<link rel="stylesheet" href="{{ asset('css/form-assistance.css') }}?v={{ filemtime(public_path('css/form-assistance.css')) }}">
<script defer src="{{ asset('js/form-assistance.js') }}?v={{ filemtime(public_path('js/form-assistance.js')) }}"></script>
<link rel="stylesheet" href="{{ asset('css/form-examples.css') }}?v={{ filemtime(public_path('css/form-examples.css')) }}">
<script defer src="{{ asset('js/form-examples.js') }}?v={{ filemtime(public_path('js/form-examples.js')) }}"></script>
<script defer src="{{ asset('js/module-form-safety.js') }}?v={{ filemtime(public_path('js/module-form-safety.js')) }}"></script>
<script defer src="{{ asset('js/module-table-state.js') }}?v={{ filemtime(public_path('js/module-table-state.js')) }}" data-view-scope="{{ Auth::guard('admin')->check()?'admin':'user' }}:{{ Auth::id() }}"></script>
<script defer src="{{ asset('js/risk-residual-review.js') }}?v={{ filemtime(public_path('js/risk-residual-review.js')) }}"></script>
<script defer src="{{ asset('js/risk-dependent-lookups.js') }}?v={{ filemtime(public_path('js/risk-dependent-lookups.js')) }}" data-division-url="{{ route('admin.departmentDivisions.getDivisions', ':id') }}" data-area-url="{{ route('admin.departmentDivisions.getAreasOfADivision', ':id') }}" data-department-area-url="{{ route('admin.departmentAreas.getAreas', ':id') }}"></script>
@endonce
