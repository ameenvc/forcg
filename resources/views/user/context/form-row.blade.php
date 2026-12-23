<fieldset class="context-repeater-item">
    <legend>{{ $repeaterLabel }}</legend>
    <div class="context-form-fields">
        @foreach($repeater as $key => $field)
            @include('user.context.form-field', ['inputPrefix' => 'doc['.$index.']', 'errorPrefix' => 'doc.'.$index.'.', 'values' => $row])
        @endforeach
    </div>
    <button type="button" class="btn btn-sm btn-outline-danger" data-context-remove-row>Remove {{ strtolower($repeaterLabel) }}</button>
</fieldset>
