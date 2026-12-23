@once
@include('shared.theme.header-styles')
@endonce
@include('shared.forms.column-filter-assets')
@once
@if(auth()->check() || auth('admin')->check())
<script type="application/json" id="inactive-department-choices">{!! app(\App\Services\DepartmentDirectory::class)->inactiveChoices()->toJson(JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
<script defer src="{{ versionedCache('js/department-choices.js') }}"></script>
@endif
<link rel="stylesheet" href="{{ asset('js/plugins/flatpickr/flatpickr.min.css') }}">
<link rel="stylesheet" href="{{ asset('css/module-date-picker.css') }}?v={{ filemtime(public_path('css/module-date-picker.css')) }}">
<script defer src="{{ asset('js/plugins/flatpickr/flatpickr.min.js') }}"></script>
<script defer src="{{ asset('js/module-date-picker.js') }}?v={{ filemtime(public_path('js/module-date-picker.js')) }}"></script>
<link rel="stylesheet" href="{{ asset('css/risk-theme.css') }}?v={{ filemtime(public_path('css/risk-theme.css')) }}">
<link rel="stylesheet" href="{{ asset('css/app-theme.css') }}?v={{ filemtime(public_path('css/app-theme.css')) }}">
<link rel="stylesheet" href="{{ asset('css/risk-layout.css') }}?v={{ filemtime(public_path('css/risk-layout.css')) }}">
@include('shared.typography.assets')
<link rel="stylesheet" href="{{ asset('css/form-selection.css') }}?v={{ filemtime(public_path('css/form-selection.css')) }}">
<script defer src="{{ asset('js/email-reminder-choices.js') }}?v={{ filemtime(public_path('js/email-reminder-choices.js')) }}"></script>
<script defer src="{{ asset('js/rating-choices.js') }}?v={{ filemtime(public_path('js/rating-choices.js')) }}"></script>
<script src="{{ asset('js/risk-theme.js') }}?v={{ filemtime(public_path('js/risk-theme.js')) }}"></script>
<script src="{{ asset('js/app-theme.js') }}?v={{ filemtime(public_path('js/app-theme.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/record-references.css') }}?v={{ filemtime(public_path('css/record-references.css')) }}">
<link rel="stylesheet" href="{{ asset('css/module-row-actions.css') }}?v={{ filemtime(public_path('css/module-row-actions.css')) }}">
<script defer src="{{ asset('js/module-menu-icons.js') }}?v={{ filemtime(public_path('js/module-menu-icons.js')) }}"></script>
<link rel="stylesheet" href="{{ asset('css/module-file-inputs.css') }}?v={{ filemtime(public_path('css/module-file-inputs.css')) }}">
<link rel="stylesheet" href="{{ asset('css/module-progress.css') }}?v={{ filemtime(public_path('css/module-progress.css')) }}">
<link rel="stylesheet" href="{{ asset('css/module-tables.css') }}?v={{ filemtime(public_path('css/module-tables.css')) }}">
<link rel="stylesheet" href="{{ asset('css/module-buttons.css') }}?v={{ filemtime(public_path('css/module-buttons.css')) }}">
<link rel="stylesheet" href="{{ asset('js/plugins/select2/css/select2.min.css') }}">
<script defer src="{{ asset('js/module-people-select.js') }}?v={{ filemtime(public_path('js/module-people-select.js')) }}"
        data-select2-src="{{ asset('js/plugins/select2/js/select2.full.min.js') }}"></script>
<link rel="stylesheet" href="{{ asset('css/module-people.css') }}?v={{ filemtime(public_path('css/module-people.css')) }}">
<link rel="stylesheet" href="{{ asset('css/module-table-layout.css') }}?v={{ filemtime(public_path('css/module-table-layout.css')) }}">
<script defer src="{{ asset('js/module-table-footers.js') }}?v={{ filemtime(public_path('js/module-table-footers.js')) }}"></script>
<script defer src="{{ asset('js/module-column-choices.js') }}?v={{ filemtime(public_path('js/module-column-choices.js')) }}"></script>
<link rel="stylesheet" href="{{ asset('css/module-badges.css') }}?v={{ filemtime(public_path('css/module-badges.css')) }}">
<link rel="stylesheet" href="{{ asset('css/register-rating-tabs.css') }}?v={{ filemtime(public_path('css/register-rating-tabs.css')) }}">
@endonce
