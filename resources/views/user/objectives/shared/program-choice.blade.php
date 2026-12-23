@php
    $choices = $field === 'span'
        ? ['Short' => 'Short', 'Medium' => 'Medium', 'Long' => 'Long']
        : ['Monthly' => 'Monthly', 'Quarterly' => 'Quarterly', 'Half yearly' => 'Half-Yearly', 'Yearly' => 'Yearly'];
    $fieldLabel = $field === 'span' ? 'Program span' : 'Frequency of monitoring';
    $selected = (string) old($field, $record->{$field});
@endphp
<div class="form-group {{ $field === 'frequency' ? 'col-lg-6 objective-compact-frequency' : 'col-sm-6 objective-compact-span' }}">
    <label class="col-sm-12 col-form-label" for="{{ $field }}">{{ $fieldLabel }} @if($field === 'frequency')<span class="text-danger">*</span>@endif</label>
    <div class="col-sm-12">
        <select class="form-control" data-choice-style="buttons" name="{{ $field }}" id="{{ $field }}" @if($field === 'frequency') required @endif>
            <option value="">Choose {{ strtolower($fieldLabel) }}</option>
            @foreach($choices as $option => $label)
                <option value="{{ $option }}" @if(strcasecmp($selected, $option) === 0) selected @endif>{{ $label }}</option>
            @endforeach
        </select>
    </div>
</div>
