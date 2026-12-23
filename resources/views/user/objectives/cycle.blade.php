@extends('layouts.multiselect')
@section('content')
@include('user.objectives.shared.assets')
<div class="content objective-workspace risk-module-page">
@include('user.objectives.shared.header',['objectivePageTitle'=>'Manage objective cycle','objectivePageKind'=>'form','objectiveShowAi'=>false])
<div class="content objective-module-page objective-form-page risk-form-page"><div class="block block-rounded"><div class="block-content">
 @if(!$ready)<p>Cycle settings are not available yet. The objective remains visible according to its recorded dates.</p>@else
 @if($errors->any())<div class="alert alert-warning" role="alert">@foreach($errors->all() as $error)<p class="mb-0">{{ $error }}</p>@endforeach</div>@endif
 <form class="objective-module-form risk-module-form" action="{{ route('objectives.cycle.update',$objective->Oid) }}" method="post">@csrf
 <div class="of-section-heading"><span>01</span><h2>Reporting cycle</h2></div>
 <p><strong>{{ $objective->objective_id }}</strong> · {{ $objective->objectives }}<br><small>Current classification: {{ ucfirst($classification['period']) }} · {{ $classification['source'] }}. Approval status: {{ $objective->status }}.</small></p>
 <p class="objective-method-note">Use Repeat for a new cycle's targets and results. These settings correct or classify this existing record.</p>
 @include('user.objectives.shared.cycle-fields',['cycleRecord'=>$objective])
 <div class="row"><div class="form-group col-md-6"><label for="objective-lifecycle">Work state</label><select class="form-control" id="objective-lifecycle" name="objective_lifecycle">@foreach(['open'=>'Open','completed'=>'Completed','archived'=>'Archived'] as $key=>$label)<option value="{{ $key }}" {{ old('objective_lifecycle',$classification['lifecycle'])===$key?'selected':'' }}>{{ $label }}</option>@endforeach</select><small>This records completion or archiving; it does not approve the objective or certify its result.</small></div><div class="form-group col-md-6"><label class="objective-carry-check"><input type="checkbox" name="objective_carry_forward" value="1" {{ old('objective_carry_forward',$objective->objective_carry_forward)?'checked':'' }}> Carry unfinished work into the current cycle</label><label for="objective-carry-note">Reason for carry forward</label><textarea class="form-control" id="objective-carry-note" name="objective_carry_note" maxlength="500">{{ old('objective_carry_note',$objective->objective_carry_note) }}</textarea><small>Required for carried work from an earlier cycle. Complete or archive it when finished. Carry forward retains the original cycle; use Repeat to set new annual targets and results.</small></div></div>
 <div class="of-section-heading"><span>02</span><h2>Objective series</h2></div><p>Link records only when they represent the same objective across cycles. Matching names alone do not establish a series.</p>
 @if(app(\App\Services\PermanentModuleReferences::class)->ready('objective'))
 <input type="hidden" name="series_action" value="keep"><p class="objective-method-note">Permanent objective reference: <strong>{{ $objective->objective_reference }}</strong>. Use Repeat for another reporting cycle, or Add objective for an independent objective. The permanent reference stays with this series.</p>
 @else
 <div class="row"><div class="form-group col-md-6"><label for="series-action">Series relationship</label><select class="form-control" id="series-action" name="series_action">@foreach(['keep'=>'Keep current series','link'=>'Link to an existing series','independent'=>'Make this record independent'] as $key=>$label)<option value="{{ $key }}" {{ old('series_action','keep')===$key?'selected':'' }}>{{ $label }}</option>@endforeach</select></div><div class="form-group col-md-6"><label for="series-parent">Existing objective in the same series</label><select class="js-select2 form-control" id="series-parent" name="series_parent_id" data-native-select><option value="">Choose only when linking a series</option>@foreach($options as $option)<option value="{{ $option->Oid }}" {{ (string)old('series_parent_id')===(string)$option->Oid?'selected':'' }}>{{ app(\App\Services\ObjectiveCycleService::class)->describe($option)['label'] }} · {{ $option->objective_id }} · {{ $option->objectives }}</option>@endforeach</select><small>A series change applies to this record. Reports and other records are retained.</small></div></div>
 @endif
 <div class="risk-form-actions"><a class="btn btn-outline-primary" href="{{ route('user.objective.detail',$objective->Oid) }}">Cancel</a><button class="btn btn-primary" type="submit">Save cycle settings</button></div>
 </form>@endif
</div></div></div></div>
@endsection
