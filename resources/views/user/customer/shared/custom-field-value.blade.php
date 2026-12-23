@php
    $attachments = $fieldService->attachments($field, $fieldInvitation);
    $value = $attachments ? null : $fieldService->value($field, $fieldInvitation);
@endphp
@if($attachments || $value !== null)
    <div><dt>{{ $field->field_name }}</dt><dd class="cs-wrap">
        @forelse($attachments as $index => $file)
            <a class="d-block" href="{{ route($fileRoute, $fileParameters + ['field' => $field->id, 'index' => $index]) }}">{{ is_array($file) ? $file['name'] : $file }}</a>
        @empty
            {{ $value }}
        @endforelse
    </dd></div>
@endif
