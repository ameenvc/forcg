@extends('user.energy.layout')
@section('energy-title', $record?'Edit EnPI':'Define an EnPI')
@section('energy-content')
<section class="energy-card"><h2>Definition and measurement plan</h2><p>Define one consistent boundary and energy unit per EnPI. Required fields are marked *. Once baselines or readings exist, changes to the measurement definition require a new EnPI.</p>
<form class="energy-form" method="post" action="{{ $record?route('energy.update',$record->id):route('energy.store') }}">@csrf
@if($record)<input type="hidden" name="version" value="{{ $record->version }}">@endif
@if(!$record)
@include('user.energy.drafting',['draftKind'=>'enpi','draftUrl'=>route('energy.draft.enpi')])
@endif
<div class="energy-fields">
@foreach(['name'=>'EnPI name','site'=>'Site / facility','boundary'=>'Boundary, process or significant energy use','department'=>'Department','energy_source'=>'Energy source (electricity, gas, fuel, heat…)'] as $name=>$label)
@include('user.energy.field',['name'=>$name,'label'=>$label,'value'=>$record->$name??'','required'=>!in_array($name,['department']),'maxlength'=>['boundary'=>500,'energy_source'=>80][$name]??190])
@endforeach
@include('user.energy.field',['name'=>'activity_name','label'=>'Relevant variable','value'=>$record->activity_name??'','required'=>false,'requiredWith'=>'activity_unit','maxlength'=>100,'help'=>'For an intensity EnPI, enter the quantity you track, such as finished production. For an absolute EnPI, leave both activity fields blank.'])
@include('user.energy.field',['name'=>'activity_unit','label'=>'Activity unit','value'=>$record->activity_unit??'','required'=>false,'requiredWith'=>'activity_name','maxlength'=>30,'help'=>'Required when a relevant variable is entered. For production, use the unit in your records, such as tonnes or units produced.'])
@include('user.energy.field',['name'=>'energy_unit','label'=>'Energy unit','value'=>$record->energy_unit??'kWh','options'=>array_combine(\App\Services\EnergyPerformance::UNITS,\App\Services\EnergyPerformance::UNITS)])
@include('user.energy.field',['name'=>'frequency','label'=>'Reporting frequency','value'=>$record->frequency??'monthly','options'=>['monthly'=>'Monthly','quarterly'=>'Quarterly','yearly'=>'Yearly']])
@include('user.energy.field',['name'=>'direction','label'=>'Improvement direction','value'=>$record->direction??'lower','options'=>['lower'=>'Lower energy consumption is better','higher'=>'Higher energy output is better (e.g. generation)']])
@include('user.energy.field',['name'=>'target_percent','label'=>'Improvement target (%)','type'=>'number','max'=>100,'value'=>$record->target_percent??0,'help'=>'Relative to expected baseline energy. This target is frozen into each reading.'])
@foreach(['owner_id'=>'Responsible owner','reviewer_id'=>'Independent baseline reviewer / reading verifier','approver_id'=>'Independent baseline approver'] as $name=>$label)
@include('user.energy.field',['name'=>$name,'label'=>$label,'value'=>$record->$name??($name==='owner_id'?$energyAccess->id():''),'options'=>$users->mapWithKeys(function($u){return [$u->id=>$u->name.' · '.$u->email];})->all()])
@endforeach
@include('user.energy.field',['name'=>'next_review_date','label'=>'Next performance / suitability review','type'=>'date','value'=>$record->next_review_date??now()->addYear()->toDateString()])
@include('user.energy.field',['name'=>'measurement_plan','label'=>'Measurement and data collection plan','type'=>'textarea','wide'=>true,'maxlength'=>8000,'value'=>$record->measurement_plan??'','help'=>'Meter/source IDs, calculation and conversion factors, collection responsibility, cadence, accuracy, calibration/verification, missing-data treatment and retention/evidence location.'])
@include('user.energy.field',['name'=>'static_factors','label'=>'Static factors and adjustment triggers','type'=>'textarea','wide'=>true,'required'=>false,'value'=>$record->static_factors??'','help'=>'Equipment, operating pattern, product mix, boundary changes and circumstances requiring baseline review.'])
@if($record)@include('user.energy.field',['name'=>'assignment_reason','label'=>'Reason for reviewer / approver reassignment','type'=>'textarea','required'=>false,'wide'=>true,'help'=>'Required when assigned decision roles change. Pending baseline reviews restart; approved baselines retain their original decisions.'])@endif
</div><div class="energy-form-actions"><a class="energy-button" href="{{ $record?route('energy.show',$record->id):route('energy.index') }}">Cancel</a><button class="energy-button primary">Save EnPI</button></div></form></section>
@endsection
