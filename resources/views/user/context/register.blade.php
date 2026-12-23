@extends('layouts.multiselect')

@section('content')
@include('user.context.assets')
<div class="content cgbod-form risk-register risk-module-page context-workspace" data-density="compact">
    @include('user.context.header')
    @include('user.context.register-content')
</div>
<div class="modal fade risk-quick-view context-preview-modal" id="context-preview" tabindex="-1" role="dialog" aria-labelledby="context-preview-heading" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="context-preview-heading">Record preview</h2>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close preview"><span aria-hidden="true">×</span></button>
            </div>
            <div class="modal-body rq-body" aria-live="polite"></div>
            <div class="modal-footer rq-footer">
                <a class="btn btn-primary" data-context-full href="#">Open full record</a>
                <button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection
