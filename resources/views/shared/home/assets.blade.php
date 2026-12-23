@once
<link rel="stylesheet" href="{{ asset('css/home-navigation.css') }}?v={{ filemtime(public_path('css/home-navigation.css')) }}">
<script defer src="{{ asset('js/home-navigation.js') }}?v={{ filemtime(public_path('js/home-navigation.js')) }}"></script>
@endonce
