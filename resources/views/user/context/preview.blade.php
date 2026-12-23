<div class="context-preview-content rd-workspace">
    <p class="context-id" data-context-preview-title>{{ $report['reference'] }} · {{ $report['title'] }}</p>
    <div class="context-detail-actions">@include('user.context.actions')</div>
    @include('user.context.record-content', ['isPreview' => true])
</div>
