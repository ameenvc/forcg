@once
<link rel="stylesheet" href="{{ asset('css/module-task-dialog.css') }}?v={{ sha1_file(public_path('css/module-task-dialog.css')) }}">
<script defer src="{{ asset('js/module-task-dialog.js') }}?v={{ sha1_file(public_path('js/module-task-dialog.js')) }}" data-task-status="{{ isset($errors) && $errors->any() ? 'error' : (Session::has('msg') ? 'saved' : '') }}" data-task-message="{{ strip_tags(Session::get('msg','')) }}"></script>
@endonce
