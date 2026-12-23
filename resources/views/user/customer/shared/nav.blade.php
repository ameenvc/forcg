<nav class="cs-nav" aria-label="Customer satisfaction">
    <a href="{{ route('customer.register') }}" @if($csPage === 'register') aria-current="page" @endif><i class="fa fa-list-ul" aria-hidden="true"></i> Register</a>
    @if(auth('admin')->check() || Gate::any(['customer-analysis-page','enable-all']))
    <a href="{{ route('customer.analysis') }}" @if($csPage === 'analysis') aria-current="page" @endif><i class="fa fa-chart-bar" aria-hidden="true"></i> Analysis</a>
    @endif
    @if(auth('admin')->check())<a href="{{ route('admin.customer.evaluationDetails') }}"><i class="fa fa-sliders-h" aria-hidden="true"></i> Survey questions</a>@endif
</nav>
