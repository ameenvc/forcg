@once
<link rel="stylesheet" href="{{ asset('css/module-notices.css') }}?v={{ filemtime(public_path('css/module-notices.css')) }}">
<script defer src="{{ asset('js/module-notices.js') }}?v={{ filemtime(public_path('js/module-notices.js')) }}"></script>
@endonce
