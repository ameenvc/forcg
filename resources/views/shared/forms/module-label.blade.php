@once
<link rel="stylesheet" href="{{ asset('css/module-label.css') }}?v={{ filemtime(public_path('css/module-label.css')) }}">
@endonce
<span class="module-name-label">{{ $moduleName }}</span>
