<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>Changes saved</title></head>
<body>
    <p role="status">{{ $message }}</p>
    <script type="application/json" data-task-status="saved" data-task-message="{{ $message }}" data-task-location="{{ $destination ?? '' }}"></script>
</body>
</html>
