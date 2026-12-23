<header class="cs-header">
    <span class="cs-heading-icon" aria-hidden="true"><i class="far fa-comments"></i></span>
    <div>
        <span class="cs-module-label">{{ $csLabel ?? 'Customer satisfaction' }}</span>
        <h1>{{ $csTitle }}</h1>
        @if(!empty($csSubtitle))<p>{{ $csSubtitle }}</p>@endif
    </div>
    @if($csAnalysisExport ?? false)
        @component('shared.forms.dashboard-export', ['exportId' => 'customer-analysis-export', 'exportClass' => 'ml-auto'])
            @foreach(['excel' => 'Excel', 'word' => 'Word', 'pdf' => 'PDF'] as $format => $label)
                <button type="button" class="dropdown-item" data-cs-export="{{ $format }}">{{ $label }}</button>
            @endforeach
            <button type="button" class="dropdown-item" data-cs-print>Print page</button>
        @endcomponent
    @endif
    @if(!empty($csAction))<a class="btn {{ $csAction[2] ?? 'btn-outline-primary' }} ml-sm-auto" href="{{ $csAction[0] }}">{{ $csAction[1] }}</a>@endif
</header>
