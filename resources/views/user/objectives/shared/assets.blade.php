@once
@include('shared.forms.assets')
@include('shared.forms.risk-assets')
@include('shared.forms.quick-view-assets')
<link rel="stylesheet" href="{{ asset('css/objective-module.css') }}?v={{ filemtime(public_path('css/objective-module.css')) }}">
<script defer src="{{ asset('js/objective-module.js') }}?v={{ filemtime(public_path('js/objective-module.js')) }}"></script>
<script defer src="{{ asset('js/objective-units.js') }}?v={{ filemtime(public_path('js/objective-units.js')) }}"></script>
<script defer src="{{ asset('js/objective-measurement.js') }}?v={{ filemtime(public_path('js/objective-measurement.js')) }}"></script>
@endonce
