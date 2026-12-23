<article class="safety-analysis-panel">
    <header class="safety-analysis-panel-heading">
        <h3 id="{{ $chartId }}-heading">{{ $title }}</h3>
        @if(!empty($period))
            <label class="safety-analysis-period" for="{{ $period[0] }}">
                <span>{{ $period[1] }}</span>
                <select class="form-control" id="{{ $period[0] }}" onchange="{{ $period[2] }}()">
                    @foreach($period[3] as $option)<option value="{{ $loop->iteration }}">{{ $option }}</option>@endforeach
                </select>
            </label>
        @endif
    </header>
    <div data-safety-chart>
        <canvas id="{{ $chartId }}" role="img" aria-labelledby="{{ $chartId }}-heading"></canvas>
    </div>
    <details class="safety-chart-data" hidden>
        <summary>View chart data</summary>
        <div class="safety-analysis-table-scroll" data-chart-values></div>
    </details>
</article>
