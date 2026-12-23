@php
    $key = str_replace('[]', '', $fieldName);
    $fieldLabel = config('assessment_fields.labels.'.$key, $fieldLabel);
    $fieldPrompt = config('assessment_fields.prompts.'.$key);
    $fieldHelp = config('assessment_fields.help.'.$key);
    $fieldId = 'assessment-edit-'.str_replace('[]', '', $fieldName).'-'.($rowIndex ?? 0);
    $fieldValue = (string) old(str_replace('[]', isset($rowIndex) ? '.'.$rowIndex : '', $fieldName), $fieldValue ?? '');
@endphp
<div class="assessment-edit-field{{ $key === 'monitor' ? ' assessment-edit-field-wide' : '' }}">
    <label for="{{ $fieldId }}">{{ $fieldLabel }}</label>
    @if(isset($fieldOptions))
        <select id="{{ $fieldId }}" name="{{ $fieldName }}" class="form-control" @if(!empty($fieldRequired)) required @endif>
            @if(!array_key_exists($fieldValue, $fieldOptions))
                <option value="{{ $fieldValue }}">{{ $fieldValue === '' ? 'Choose an option' : $fieldValue }}</option>
            @endif
            @foreach($fieldOptions as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @if((string) $optionValue === $fieldValue) selected @endif>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @elseif(!empty($fieldMultiline))
        <textarea id="{{ $fieldId }}" name="{{ $fieldName }}" class="form-control" rows="2" placeholder="{{ $fieldPrompt }}" @if($fieldHelp) aria-describedby="{{ $fieldId }}-help" @endif @if(!empty($fieldRequired)) required @endif>{{ $fieldValue }}</textarea>
    @else
        <input id="{{ $fieldId }}" name="{{ $fieldName }}" class="form-control" value="{{ $fieldValue }}" @if(!empty($fieldRequired)) required @endif>
    @endif
    @if($fieldHelp)
        <small class="assessment-field-hint" id="{{ $fieldId }}-help">{{ $fieldHelp }}</small>
    @endif
</div>
