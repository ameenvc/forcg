@php
 $editing=isset($standard);
 $key=$editing?$standard->id:'new';
@endphp
@if($editing)<input type="hidden" name="id" value="{{ $standard->id }}">@endif
@include('admin.standards.framework')
<div class="document-form-grid">
@foreach(['name'=>'Standard display name','code'=>'Standard code','edition'=>'Edition'] as $field => $label)
    <div class="form-group">
        <label for="standard-{{ $key }}-{{ $field }}">{{ $label }} *</label>
        <input class="form-control" id="standard-{{ $key }}-{{ $field }}" name="{{ $field }}"
            value="{{ ($editing ? (string) old('id') === (string) $key : !old('id')) ? old($field, $standard->$field ?? '') : ($standard->$field ?? '') }}"
            maxlength="{{ ['name' => 255, 'code' => 100, 'edition' => 40][$field] }}" required {{ $editing && $field === 'name' ? 'readonly' : '' }}>
    </div>
@endforeach
@if(!$editing)
    <div class="form-group">
        <label for="standard-new-applicable">Applicability</label>
        <select class="form-control" id="standard-new-applicable" name="applicable">
            <option value="0">Not applicable</option>
            <option value="1" @if(!old('id') && old('applicable') == 1) selected @endif>Applicable</option>
        </select>
    </div>
@endif
</div>
<p class="document-field-help">Add a separate record for each edition.</p>
<button class="btn document-primary" type="submit">Save standard</button>
