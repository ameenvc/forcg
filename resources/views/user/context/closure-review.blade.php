@extends('layouts.multiselect')

@section('content')
@include('user.context.assets')
@php
    $backUrl = isset($recordId) ? \App\Services\ContextRegister::recordUrl($kind, $recordId) : route(\App\Services\ContextRegister::PAGES[$kind][1]);
@endphp
<div class="content risk-workspace cgbod-form risk-form-page risk-form-shell risk-module-page context-workspace">
    @include('user.context.form-header', ['formTitle' => 'Review closure'])
    <div class="block block-rounded rf-form-card cgbod-form-card">
        <div class="block-content block-content-full">
            @include('user.context.notices')
            @include('user.context.record-content')
            <div class="context-form-footer">
                <a class="btn btn-secondary" href="{{ $backUrl }}">Cancel</a>
                <a class="btn btn-outline-primary" href="{{ route('change-log.follow-up', $recordId) }}">Request more action</a>
                <form action="{{ route('change-log.closed', $recordId) }}" method="POST" data-context-confirm="Close this change request?">
                    @csrf
                    <button class="btn btn-primary" type="submit">Close change request</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
