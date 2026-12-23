<header class="rf-page-header">
    <a class="rf-back" href="{{ $backUrl }}">
        @include('user.audit.shared.icon', ['auditIcon' => 'arrow-left']) {{ isset($recordId) ? 'Back to record' : 'Back to register' }}
    </a>
    <div class="rf-page-heading">
        <div class="rf-title-group">
            <span class="rf-header-icon" aria-hidden="true">@include('user.audit.shared.icon', ['auditIcon' => 'edit'])</span>
            <div>
                @include('shared.forms.module-label', ['moduleName' => \App\Services\ContextRegister::moduleName($kind)])
                <h1>{{ $formTitle }}</h1>
            </div>
        </div>
        @if(!empty($contextFormExample))
            <div class="rf-header-actions">
                <button type="button" class="btn btn-outline-primary risk-header-button" data-context-use-example>
                    <i class="far fa-lightbulb mr-1" aria-hidden="true"></i>Use example
                </button>
            </div>
        @endif
    </div>
    @if(isset($report))
        <div class="rf-record-context"><span>{{ $report['reference'] }}</span><strong>{{ $report['title'] }}</strong></div>
    @endif
</header>
@include('user.context.navigation')
