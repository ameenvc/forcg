@extends('layouts.backend')
@section('content')
@include('shared.forms.risk-assets')
<div class="content risk-form-page risk-form-shell risk-module-page">
@include('shared.forms.risk-page-header',['formTitle'=>$title,'formBackUrl'=>$module==='risk'?route('risk.index'):route('objectives.portfolio'),'formBackLabel'=>'Back to register','showRecord'=>false,'formIcon'=>'fa-trash-alt'])
<div class="block block-rounded"><div class="block-content">
<p><strong>{{ $name }}</strong></p><p>Review the record and its linked work before continuing. This action removes the selected data.</p>
<form method="post" action="{{ $module === 'risk' ? route('risk.deleterisk', [], false) : $action }}">@csrf
@if($module === 'risk')<input type="hidden" name="val" value="{{ $record->Rid }}">@endif<input type="hidden" name="_record_version" value="{{ app(\App\Services\ModuleRecordVersion::class)->token($record) }}">
<div class="risk-form-actions"><a class="btn btn-outline-primary" href="{{ $module==='risk'?route('risk.index'):route('objectives.portfolio') }}">Cancel</a><button class="btn btn-danger" type="submit">{{ $title }}</button></div>
</form></div></div></div>
@endsection
