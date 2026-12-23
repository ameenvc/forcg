<section class="record-analysis-chart" aria-labelledby="chart-{{ $chartId }}">
    <h2 id="chart-{{ $chartId }}" class="h5 mb-2">{{ $chartTitle }}</h2>
    @if(!empty($chartNote))<p class="record-analysis-chart-note">{{ $chartNote }}</p>@endif
    @if($chartValues)
        @php($chartMax = max(1, max($chartValues)))
        <dl class="record-analysis-chart-bars" data-tone="{{ $chartTone ?? 'default' }}">
            @foreach($chartValues as $label => $value)
                <div>
                    <dt>
                        @if(isset($chartLinks[$label]))
                            <a href="{{ $chartLinks[$label] }}">{{ $label }}</a>
                        @else
                            {{ $label }}
                        @endif
                    </dt>
                    <dd>
                        <span>{{ number_format($value) }}</span>
                        <progress max="{{ $chartMax }}" value="{{ $value }}" aria-hidden="true"></progress>
                    </dd>
                </div>
            @endforeach
        </dl>
    @else
        <p class="record-analysis-chart-note mb-0">No matching records.</p>
    @endif
</section>
