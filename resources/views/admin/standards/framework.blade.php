@php
 $frameworkKey=($standard->code??'').':'.($standard->edition??'');
 $identityLocked=$editing&&!empty($standard->code)&&!empty($standard->edition);
@endphp
<div class="standard-framework-picker" data-standard-framework>
<div @if($identityLocked) hidden @endif>
<label for="framework-{{ $key }}">Standard framework</label>
<select class="form-control" id="framework-{{ $key }}" name="framework" data-framework-select {{ $identityLocked?'disabled':'' }}>
<option value="custom">Custom standard / edition</option>
@foreach($frameworks as $code=>$framework)<option value="{{ $code }}" data-code="{{ $framework['code'] }}" data-edition="{{ $framework['edition'] }}" data-name="{{ $framework['name'] }}" {{ $frameworkKey===$code?'selected':'' }}>{{ $framework['name'] }} — {{ $framework['purpose'] }}</option>@endforeach
</select>
</div>
</div>
