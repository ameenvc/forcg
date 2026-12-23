@extends('layouts.backend')
@section('content')
<div class="content hr-workspace risk-module-page">
    @include('user.hr.shared.header',['hrTitle'=>'Update training score','hrSection'=>'training'])
    <form method="POST" class="hr-form-panel" action="{{ url('/user/hr/sendstatus') }}">
        @csrf
        <input type="hidden" name="id" value="{{ $training->id }}">
        <h2>{{ $training->training_title }}</h2>
        <div class="form-group"><label for="status">Evaluation score (%) *</label><input type="number" class="form-control" name="status" id="status" min="0" max="100" step="0.01" value="{{ old('status', is_numeric($training->status) ? $training->status : '') }}" required></div>
        <div class="hr-form-actions"><a class="btn btn-outline-secondary" href="{{ url('/user/hrtmgmt') }}">Cancel</a><button type="submit" class="btn btn-primary">Save score</button></div>
    </form>
</div>
@endsection
