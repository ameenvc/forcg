@extends('layouts.multiselect')
@section('content')
@include('user.objectives.shared.assets')
<div class="content objective-workspace risk-module-page">
@include('user.objectives.shared.header',['objectivePageTitle'=>'Update selected objectives','objectivePageKind'=>'form'])
<div class="content objective-module-page objective-form-page risk-form-page"><div class="block block-rounded"><div class="block-content">
 @if($errors->any())<div class="alert alert-warning" role="alert">@foreach($errors->all() as $error)<p class="mb-0">{{ $error }}</p>@endforeach</div>@endif
 <form class="objective-module-form risk-module-form" action="{{ url('/user/objectives/editrequest_obj/'.$type) }}" method="post">@csrf
 @foreach($data as $record)
 @php($fixedMeasurement = in_array($record->target_nature,['range','milestone','yes_no'],true))
 @php($fixedUnit = $fixedMeasurement || \Illuminate\Support\Facades\DB::table('objreport')->where('Oid',$record->Oid)->whereNotNull('achieved')->whereRaw("TRIM(CAST(achieved AS CHAR)) <> ''")->exists())
 <section class="objective-bulk-record"><div class="of-section-heading"><span>{{ $loop->iteration }}</span><h2>{{ $record->objective_id }} · {{ $record->objectives }}</h2></div><input type="hidden" name="sno[]" value="{{ $record->Oid }}"><div class="row">
  <div class="form-group col-md-8"><label for="objective-name-{{ $loop->index }}">Objective name <span class="text-danger">*</span></label><input class="form-control" id="objective-name-{{ $loop->index }}" name="name[]" required value="{{ old('name.'.$loop->index,$record->objectives) }}"></div>
  <div class="form-group col-md-4"><label for="objective-type-{{ $loop->index }}">Objective type</label><select class="form-control" id="objective-type-{{ $loop->index }}" name="type[]"><option value="0">Choose type</option>@foreach($objective_types as $objectiveType)<option value="{{ $objectiveType->id }}" {{ in_array($objectiveType->id,(array)$record->objective_type_id) ? 'selected' : '' }}>{{ $objectiveType->name }}</option>@endforeach</select></div>
  <div class="form-group col-md-6"><label for="objective-department-{{ $loop->index }}">Department</label><select class="form-control" id="objective-department-{{ $loop->index }}" name="department[]">@foreach($department as $option)<option value="{{ $option->id }}" {{ (string)$option->id === (string)old('department.'.$loop->parent->index,$record->department) ? 'selected' : '' }}>{{ $option->departmentname }}</option>@endforeach</select></div>
  <div class="form-group col-md-3"><label for="objective-target-{{ $loop->index }}">Target <span class="text-danger">*</span></label><input class="form-control" id="objective-target-{{ $loop->index }}" type="number" step="any" name="target[]" {{ $fixedMeasurement ? 'readonly' : '' }} required value="{{ old('target.'.$loop->index,$record->otarget) }}"></div>
  <div class="form-group col-md-3"><label for="objective-unit-{{ $loop->index }}">Unit</label><input class="form-control" id="objective-unit-{{ $loop->index }}" name="unit[]" {{ $fixedUnit ? 'readonly' : '' }} value="{{ old('unit.'.$loop->index,$record->unit) }}"></div>
  <div class="form-group col-md-6"><label for="objective-span-{{ $loop->index }}">Program span</label><select class="form-control" id="objective-span-{{ $loop->index }}" name="span[]">@foreach(['Short','Medium','Long'] as $option)<option value="{{ $option }}" {{ old('span.'.$loop->parent->index,$record->span)===$option ? 'selected' : '' }}>{{ $option }}</option>@endforeach</select></div>
  <div class="form-group col-md-6"><label for="objective-frequency-{{ $loop->index }}">Reporting frequency</label><select class="form-control" id="objective-frequency-{{ $loop->index }}" name="frequency[]">@foreach(['Monthly','Quarterly','Half yearly','Yearly'] as $option)<option value="{{ $option }}" {{ old('frequency.'.$loop->parent->index,$record->frequency)===$option ? 'selected' : '' }}>{{ $option }}</option>@endforeach</select></div>
  <div class="form-group col-md-6"><label for="objective-method-{{ $loop->index }}">Methodology</label><textarea class="form-control" id="objective-method-{{ $loop->index }}" name="methodology[]">{{ old('methodology.'.$loop->index,$record->methodology) }}</textarea></div>
  <div class="form-group col-md-6"><label for="objective-resources-{{ $loop->index }}">Resources</label><textarea class="form-control" id="objective-resources-{{ $loop->index }}" name="resources[]">{{ old('resources.'.$loop->index,$record->resources) }}</textarea></div>
 </div></section>
 @endforeach
 <div class="risk-form-actions"><a class="btn btn-outline-primary" href="{{ url('/user/objectives/folders') }}">Cancel</a><button class="btn btn-primary" type="submit">Save changes</button></div>
 </form>
</div></div></div>
</div>
@endsection
