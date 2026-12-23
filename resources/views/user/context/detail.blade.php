@extends('layouts.multiselect')

@section('content')
@include('user.context.assets')
<div class="content risk-detail-page rd-workspace risk-module-page context-workspace">
    <header class="rd-hero">
        <div class="rd-hero-top">
            <a class="rd-back" href="{{ route(\App\Services\ContextRegister::PAGES[$kind][1]) }}">
                @include('user.audit.shared.icon', ['auditIcon' => 'arrow-left']) Back to register
            </a>
            @include('user.context.exports', ['exportId' => 'record', 'exportFilters' => ['record' => $recordId]])
        </div>
        <div class="rd-identity">
            @include('shared.forms.module-label', ['moduleName' => \App\Services\ContextRegister::moduleName($kind)])
            <span class="rd-record-id">{{ $displayReference }}</span>
            <h1>{{ $report['title'] }}</h1>
            @include('user.context.status', ['status' => $record->status])
        </div>
    </header>
    @include('user.context.navigation')
    @include('user.context.notices')
    <section class="rd-card context-detail-actions d-print-none" aria-label="Record actions">@include('user.context.actions')</section>
    @include('user.context.record-content')
</div>
@endsection
