@php
    $input = $inputPrefix ? $inputPrefix.'['.$key.']' : $key;
    $errorKey = $errorPrefix.$key;
    $id = str_replace(['.', '*'], ['-', 'template'], $errorKey);
    $value = old($errorKey, $values[$key] ?? null);
    $type = $field['type'];
    $guidance = $fieldGuidance[$key] ?? [];
    $hint = $guidance['hint'] ?? $field['hint'];
    $placeholder = $guidance['placeholder'] ?? '';
    $optionHints = $guidance['options'] ?? [];
    $useChips = $type === 'select' && in_array($key, $chipFields ?? [], true);
    $guidedChips = $useChips && !empty($optionHints);
    $chipCards = $useChips && ($guidedChips || ($guidance['chipCards'] ?? false));
    $wide = in_array($type, ['textarea', 'file'], true);
    $selected = $type === 'multi' ? array_map('trim', is_array($value) ? array_filter($value, 'is_scalar') : explode(',', (string) $value)) : [];
    if (is_array($value)) {
        $value = null;
    }
@endphp
<div class="form-group{{ $wide ? ' context-form-wide' : '' }}" data-context-field="{{ $errorKey }}"
    @if(isset($contextFormExample[$key])) data-context-example-key="{{ $key }}" data-context-example-label="{{ $field['label'] }}" @endif>
    @unless($useChips)
        <label for="{{ $id }}">{{ $field['label'] }}
            @if($field['required'])<span class="text-danger" aria-hidden="true">*</span>
            @else<span class="rf-optional">Optional</span>@endif
        </label>
    @endunless
    @if($useChips)
        <fieldset class="context-chip-field" aria-describedby="{{ $id }}-error{{ $hint ? ' '.$id.'-hint' : '' }}"
            @if($errors->has($errorKey) || $errors->has($errorKey.'.*')) aria-invalid="true" @endif>
            <legend>{{ $field['label'] }}
                @if($field['required'])<span class="text-danger" aria-hidden="true">*</span>
                @else<span class="rf-optional">Optional</span>@endif
            </legend>
            <div class="context-chip-options{{ $chipCards ? ' context-chip-options-guided' : '' }}">
                @foreach($field['options'] as $option => $label)
                    @php
                        $tone = strtolower(trim((string) $option));
                        $optionHint = $optionHints[$tone] ?? ($guidedChips ? 'Choose this if the issue is primarily related to '.$label.'.' : '');
                        $optionId = $id.'-option-'.$loop->index;
                    @endphp
                    <label class="context-chip" @if(in_array($key, ['type', 'significance'], true)) data-tone="{{ $tone }}" @endif>
                        <input class="sr-only" type="radio" name="{{ $input }}" value="{{ $option }}"
                            aria-labelledby="{{ $optionId }}"
                            @if($optionHint) aria-describedby="{{ $optionId }}-hint" @endif
                            @if($field['required']) required @endif
                            @if(trim((string) $value) === (string) $option) checked @endif>
                        <span>
                            <span class="context-chip-title" id="{{ $optionId }}">{{ $label }}</span>
                            @if($chipCards)<span class="context-chip-check" aria-hidden="true">✓</span>@endif
                            @if($optionHint)<small class="context-chip-description" id="{{ $optionId }}-hint">{{ $optionHint }}</small>@endif
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    @elseif(in_array($type, ['select', 'multi'], true))
        <select class="form-control context-select" name="{{ $input }}@if($type === 'multi')[]@endif" id="{{ $id }}"
            @if($type === 'multi') multiple @else data-placeholder="Choose {{ strtolower($field['label']) }}" @endif
            @if($field['required']) required @endif @if($hint) aria-describedby="{{ $id }}-hint" @endif @if($errors->has($errorKey) || $errors->has($errorKey.'.*')) aria-invalid="true" @endif>
            @if($type === 'select')<option value="">Choose {{ strtolower($field['label']) }}</option>@endif
            @foreach($field['options'] as $option => $label)
                <option value="{{ $option }}" @if($type === 'multi' ? in_array((string) $option, $selected, true) : $value !== null && trim((string) $value) === (string) $option) selected @endif>{{ $label }}</option>
            @endforeach
        </select>
    @elseif($type === 'textarea')
        <textarea class="form-control" name="{{ $input }}" id="{{ $id }}" rows="3"
            @if($placeholder) placeholder="{{ $placeholder }}" @endif
            @if($field['required']) required @endif @if($hint) aria-describedby="{{ $id }}-hint" @endif @if($errors->has($errorKey)) aria-invalid="true" @endif>{{ $value }}</textarea>
    @elseif($type === 'file')
        <input class="form-control" name="{{ $input }}" id="{{ $id }}" type="file" accept=".jpg,.jpeg,.png,.gif,.svg,.xlsx,.xls,.pdf"
            @if($hint) aria-describedby="{{ $id }}-hint" @endif @if($errors->has($errorKey)) aria-invalid="true" @endif>
        @if(!empty($attachment))
            <div class="context-attachment-actions mt-2">
                <span>{{ $attachment }}</span>
                @include('user.context.attachment-links', ['attachmentId' => $attachmentRecordId, 'attachmentName' => $attachment])
                <button type="submit" class="btn btn-sm btn-outline-danger" form="context-remove-attachment-{{ $attachmentRecordId }}">Remove attachment</button>
            </div>
        @endif
    @else
        <input class="form-control" name="{{ $input }}" id="{{ $id }}" type="{{ $type === 'date' ? 'date' : 'text' }}" value="{{ $value }}"
            @if($placeholder) placeholder="{{ $placeholder }}" @endif
            @if($field['required']) required @endif @if($hint) aria-describedby="{{ $id }}-hint" @endif @if($errors->has($errorKey)) aria-invalid="true" @endif>
    @endif
    @if($hint)<small class="risk-field-hint" id="{{ $id }}-hint">{{ $hint }}</small>@endif
    @if(!empty($field['examples']) && !in_array($kind ?? '', ['issues', 'parties'], true))
        <details class="context-field-examples">
            <summary>Examples <span class="sr-only">for {{ $field['label'] }}</span></summary>
            <ul>
                @foreach($field['examples'] as $example)
                    <li>
                        <span>{{ $example }}</span>
                        @if(in_array($type, ['text', 'textarea'], true))
                            <button class="btn btn-sm btn-outline-primary" type="button" data-context-example="{{ $example }}">Use example</button>
                        @endif
                    </li>
                @endforeach
            </ul>
        </details>
    @endif
    <span class="text-danger d-block" id="{{ $id }}-error" data-context-field-error>{{ $errors->first($errorKey) ?: $errors->first($errorKey.'.*') }}</span>
</div>
