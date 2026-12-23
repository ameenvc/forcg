<dl class="record-calibration-facts sortable-field">
    @foreach($facts as $label => $value)
        <div><dt>{{ $label }}</dt><dd>{{ filled($value) && !in_array(strtolower((string) $value), ['novalue','no value','--'], true) ? $value : '—' }}</dd></div>
    @endforeach
    @foreach($CustomFields as $field)
        @php
            $key = Str::slug($field->field_name, '_');
            $value = $customValues->{$key} ?? '';
            $decoded = is_string($value) ? json_decode($value, true) : $value;
            $files = in_array($field->field_type, ['file','file_multiple'], true) && is_array($decoded) ? $decoded : [];
            if (in_array($field->field_type, ['select','radio'], true) && filled($value)) {
                $value = App\DropdownOption::where('id', $value)->value('option') ?? $value;
            } elseif (in_array($field->field_type, ['multiselect','checkbox'], true) && is_array($decoded)) {
                $value = App\DropdownOption::whereIn('id', $decoded)->pluck('option')->implode(', ');
            } elseif (is_array($decoded)) {
                $value = implode(', ', array_filter($decoded, 'is_scalar'));
            }
        @endphp
        <div data-index="{{ array_shift($customFieldIndex) }}">
            <dt>{{ $field->field_name }}</dt>
            <dd>
                @forelse($files as $filename)
                    @if(is_string($filename))
                        <a class="d-block" href="{{ asset('storage/calibration/' . rawurlencode($filename)) }}" download>{{ $filename }}</a>
                    @endif
                @empty
                    {{ is_scalar($value) && filled($value) ? $value : '—' }}
                @endforelse
            </dd>
        </div>
    @endforeach
</dl>
