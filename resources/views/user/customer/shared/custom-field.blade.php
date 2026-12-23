@php
    $id = 'cs-custom-'.$field->id;
    $name = 'custom_fields['.$field->id.']';
    $type = $field->field_type;
@endphp
<div class="form-group">
    <label for="{{ $id }}">{{ $field->field_name }}{{ $field->mandatory ? ' *' : '' }}</label>
    @if(in_array($type, ['radio', 'checkbox'], true))
        <div id="{{ $id }}" role="group" aria-label="{{ $field->field_name }}">
            @foreach($field->dropdownOption as $option)
                <label class="mr-2"><input type="{{ $type }}" name="{{ $name }}{{ $type === 'checkbox' ? '[]' : '' }}" value="{{ $option->id }}" @if($field->mandatory && $type === 'radio') required @endif> {{ $option->option }}</label>
            @endforeach
        </div>
    @elseif(in_array($type, ['select', 'multiselect'], true))
        <select class="form-control" id="{{ $id }}" name="{{ $name }}{{ $type === 'multiselect' ? '[]' : '' }}" @if($type === 'multiselect') multiple @endif @if($field->mandatory) required @endif>
            @if($type === 'select')<option value="">Choose an option</option>@endif
            @foreach($field->dropdownOption as $option)<option value="{{ $option->id }}">{{ $option->option }}</option>@endforeach
        </select>
    @elseif($type === 'textarea')
        <textarea class="form-control" id="{{ $id }}" name="{{ $name }}" maxlength="2000" placeholder="{{ $field->field_placeholder }}" @if($field->mandatory) required @endif></textarea>
    @else
        <input class="form-control" id="{{ $id }}" name="{{ $name }}{{ $type === 'file_multiple' ? '[]' : '' }}"
            type="{{ $type === 'file_multiple' ? 'file' : $type }}" placeholder="{{ $field->field_placeholder }}"
            @if($type === 'file_multiple') multiple @endif @if($type === 'number') step="any" @endif @if($field->mandatory) required @endif>
    @endif
</div>
