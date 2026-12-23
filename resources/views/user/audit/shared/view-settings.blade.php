<form class="audit-view-settings" data-native-select method="get" action="{{ $settingsRoute }}">
@foreach($filters as $key=>$value)@if(!in_array($key,['rows'])&&$value!==null&&$value!=='')<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif @endforeach
<label>Rows<select class="form-control" name="rows" onchange="this.form.requestSubmit()">@foreach([10,25,50,100] as $rows)<option @if((int)($filters['rows']??25)===$rows)selected @endif>{{ $rows }}</option>@endforeach</select></label>
</form>
