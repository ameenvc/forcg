@include('shared.forms.assets')
@include('shared.forms.section-navigation-assets')
@include('shared.forms.column-filter-assets')
@once
@foreach(['risk-tables', 'risk-register', 'risk-header-actions', 'risk-forms', 'risk-detail-workspace', 'risk-analysis-dashboard', 'context-management'] as $stylesheet)
    <link rel="stylesheet" href="{{ asset('css/'.$stylesheet.'.css') }}?v={{ filemtime(public_path('css/'.$stylesheet.'.css')) }}">
@endforeach
<script defer src="{{ asset('js/context-management.js') }}?v={{ filemtime(public_path('js/context-management.js')) }}"></script>
@endonce
