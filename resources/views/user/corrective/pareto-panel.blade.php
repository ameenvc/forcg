@php
    $recordPlural = $recordPlural ?? 'NCRs';
    $paretoId = 'corrective-pareto-'.str_replace(' ', '-', $paretoGroup);
    $fixedLabel = $paretoFixedLabel ?? null;
    $heading = ($fixedLabel ?? (ucfirst($initialMode).' '.$recordPlural)).' by '.$paretoGroup;
@endphp
<section class="corrective-analysis-panel corrective-pareto-panel" aria-labelledby="{{ $paretoId }}-title" data-corrective-graph="{{ $paretoKey }}">
    <div class="corrective-trend-heading">
        <h3 id="{{ $paretoId }}-title">{{ $heading }}</h3>
        @if($openCounts && !$fixedLabel)
            <div class="corrective-trend-switch corrective-pareto-switch d-print-none" role="group" aria-label="{{ ucfirst($paretoGroup) }} Pareto view">
                <button type="button" data-pareto-mode="overdue" aria-pressed="{{ $initialMode === 'overdue' ? 'true' : 'false' }}">Overdue</button>
                <button type="button" data-pareto-mode="open" aria-pressed="{{ $initialMode === 'open' ? 'true' : 'false' }}">Open</button>
            </div>
        @endif
    </div>
    @isset($paretoNote)<p class="corrective-workload-caption">{{ $paretoNote }}</p>@endisset
    @if($openCounts)
        @php
            $paretoModes = [];
            foreach (($fixedLabel ? ['open' => $openCounts] : ['overdue' => $lateCounts, 'open' => $openCounts]) as $mode => $counts) {
                arsort($counts);
            $rows = [];
                $total = array_sum($counts);
                $running = 0;
                $other = array_slice($counts, 9, null, true);
                foreach (array_slice($counts, 0, 9, true) as $name => $count) {
                    $running += $count;
                    $rows[] = ['label' => $name, 'count' => $count, 'share' => 100 * $running / $total];
                }
                if ($other) {
                    $rows[] = ['label' => 'Others ('.number_format(count($other)).')', 'count' => array_sum($other), 'share' => 100];
                }
                $topThree = min(3, count($counts));
                $topThreeCount = array_sum(array_slice($counts, 0, $topThree));
                $countLabel = $fixedLabel ?? (ucfirst($mode).' '.$recordPlural);
                $population = strtolower($countLabel);
                $groupText = $topThree === 1 ? 'group accounts' : 'groups account';
                $paretoModes[$mode] = [
                    'rows' => $rows,
                    'label' => $countLabel,
                    'summary' => $total
                        ? 'Top '.$topThree.' '.$groupText.' for '.number_format($topThreeCount).' of '.number_format($total).' '.$population.' ('.number_format(100 * $topThreeCount / $total).'%).'
                        : 'No '.$population.' match these filters.',
                    'other' => $other ? 'Others combines '.number_format(count($other)).(count($other) === 1 ? ' group' : ' groups').' outside the top 9.' : '',
                ];
            }
            $pareto = $paretoModes[$initialMode];
        @endphp
        <p class="corrective-trend-note" data-pareto-summary aria-live="polite">{{ $pareto['summary'] }}</p>
        <div data-pareto-chart @unless($pareto['rows']) hidden @endunless>
            <div class="corrective-analysis-chart corrective-pareto-plot">
                <canvas id="{{ $paretoId }}" data-theme-preserve role="img" aria-label="{{ $heading }} and cumulative share" aria-describedby="{{ $paretoId }}-summary"></canvas>
            </div>
            <div class="corrective-pareto-axis" data-pareto-axis aria-hidden="true"></div>
        </div>
        <div class="corrective-pareto-legend" data-pareto-legend @unless($pareto['rows']) hidden @endunless>
            <button type="button" data-pareto-series="count" aria-pressed="true">{{ $pareto['label'] }}</button>
            <button type="button" data-pareto-series="share" aria-pressed="true">Cumulative share</button>
        </div>
        <p class="corrective-trend-note" data-pareto-other @unless($pareto['other']) hidden @endunless>{{ $pareto['other'] }}</p>
        <script>
            (() => {
                if (!window.Chart) return;
                const canvas = document.getElementById(@json($paretoId));
                const panel = canvas.closest('[data-corrective-graph]');
                const legend = panel.querySelector('[data-pareto-legend]');
                const axis = panel.querySelector('[data-pareto-axis]');
                const countLabel = legend.querySelector('[data-pareto-series="count"]');
                const modes = @json($paretoModes);
                const group = @json($paretoGroup);
                let mode = @json($initialMode);
                const rows = modes[mode].rows;

                function axisLabel(name, columnWidth) {
                    const limit = Math.max(3, Math.min(15, Math.floor(columnWidth / 5.8)));
                    const suffix = name.match(/^(.*?)\s*\(([^)]+)\)$/);
                    if (suffix && suffix[1] === 'Others') return ['Others', '(' + suffix[2] + ')'];
                    if (limit <= 6) {
                        if (suffix && suffix[2].length <= limit) return suffix[2];
                        const words = name.match(/[\p{L}\p{N}]+/gu) || [];
                        if (words.length > 1) return words.map(word => word[0].toUpperCase()).join('').slice(0, limit);
                    }
                    const label = name
                        .replace(/\bManagement\b/gi, 'Mgmt.')
                        .replace(/\bDepartment\b/gi, 'Dept.');
                    const lines = [];
                    let current = '';
                    label.split(/\s+/).forEach(word => {
                        if (current && current.length + word.length + 1 > limit) {
                            lines.push(current);
                            current = word;
                        } else {
                            current = current ? current + ' ' + word : word;
                        }
                    });
                    if (current) lines.push(current);
                    return lines.slice(0, 2).map((line, index) => {
                        if (line.length > limit || (index === 1 && lines.length > 2)) return line.slice(0, limit - 1) + '…';
                        return line;
                    });
                }
                function renderAxis(chart) {
                    const labels = chart.data.labels;
                    if (!labels.length) {
                        axis.replaceChildren();
                        return;
                    }
                    const {left, right} = chart.chartArea;
                    axis.style.marginLeft = left + 'px';
                    axis.style.marginRight = (chart.width - right) + 'px';
                    axis.style.setProperty('--pareto-label-count', labels.length);
                    const columnWidth = (right - left) / labels.length;
                    axis.replaceChildren(...labels.map(label => {
                        const cell = document.createElement('span');
                        cell.title = label;
                        [].concat(axisLabel(label, columnWidth)).forEach(text => {
                            const line = document.createElement('span');
                            line.textContent = text;
                            cell.append(line);
                        });
                        return cell;
                    }));
                }

                const fontFamily = getComputedStyle(canvas).fontFamily;
                const chart = new Chart(canvas, {
                    type: 'bar',
                    plugins: [window.overviewBarValues, {afterLayout: renderAxis}],
                    data: {
                        labels: rows.map(row => row.label),
                        datasets: [
                            {type: 'line', label: 'Cumulative share', yAxisID: 'share', data: rows.map(row => row.share), fill: false, lineTension: 0, borderWidth: 2.5, pointRadius: 3},
                            {label: modes[mode].label, yAxisID: 'count', data: rows.map(row => row.count), maxBarThickness: 32, pointStyle: 'rectRounded'}
                        ]
                    },
                    options: {
                        maintainAspectRatio: false,
                        layout: {padding: {left: 3, right: 3}},
                        legend: {display: false},
                        tooltips: {
                            mode: 'index',
                            intersect: false,
                            callbacks: {label: (item, data) => {
                                const series = data.datasets[item.datasetIndex];
                                return series.label + ': ' + (series.yAxisID === 'share' ? Math.round(item.yLabel) + '%' : item.yLabel);
                            }}
                        },
                        scales: {
                            yAxes: [
                                {id: 'count', ticks: {fontFamily, beginAtZero: true, precision: 0, maxTicksLimit: 6}},
                                {id: 'share', position: 'right', ticks: {fontFamily, min: 0, max: 100, stepSize: 25, callback: value => value + '%'}, gridLines: {drawOnChartArea: false}}
                            ],
                            xAxes: [{offset: true, ticks: {display: false}, gridLines: {display: false}}]
                        }
                    }
                });
                function applyTheme(printing = false) {
                    const dark = !printing && document.documentElement.dataset.riskTheme === 'dark';
                    const ink = dark ? '#d0def4' : '#303b55';
                    [...chart.options.scales.xAxes, ...chart.options.scales.yAxes].forEach(axis => { axis.ticks.fontColor = ink; });
                    chart.options.scales.yAxes[0].gridLines.color = dark ? '#3b4862' : '#e0e6ef';
                    chart.options.scales.yAxes[0].ticks.suggestedMax = Math.max(1, ...chart.data.datasets[1].data) * 1.15;
                    const shareColor = dark ? '#a2b2ff' : '#4755a6';
                    chart.data.datasets[0].borderColor = shareColor;
                    chart.data.datasets[0].backgroundColor = shareColor;
                    chart.data.datasets[1].backgroundColor = mode === 'open'
                        ? (dark ? '#aa9be4' : '#6b62a5')
                        : (dark ? '#ed9a92' : '#9b4239');
                    legend.style.setProperty('--pareto-share-color', shareColor);
                    legend.style.setProperty('--pareto-count-color', chart.data.datasets[1].backgroundColor);
                    chart.update(0);
                }

                legend.querySelectorAll('[data-pareto-series]').forEach(button => button.addEventListener('click', () => {
                    const index = button.dataset.paretoSeries === 'share' ? 0 : 1;
                    const visible = chart.isDatasetVisible(index);
                    chart.getDatasetMeta(index).hidden = visible;
                    button.setAttribute('aria-pressed', String(!visible));
                    chart.update(0);
                }));
                const buttons = panel.querySelectorAll('[data-pareto-mode]');
                buttons.forEach(button => button.addEventListener('click', () => {
                    const next = button.dataset.paretoMode;
                    if (next === mode) return;
                    mode = next;
                    const data = modes[mode];
                    buttons.forEach(control => control.setAttribute('aria-pressed', String(control === button)));
                    panel.querySelector('h3').textContent = data.label + ' by ' + group;
                    panel.querySelector('[data-pareto-summary]').textContent = data.summary;
                    const other = panel.querySelector('[data-pareto-other]');
                    other.textContent = data.other;
                    other.hidden = !data.other;
                    canvas.closest('[data-pareto-chart]').hidden = !data.rows.length;
                    legend.hidden = !data.rows.length;
                    countLabel.textContent = data.label;
                    canvas.setAttribute('aria-label', data.label + ' and cumulative share by ' + group);
                    chart.data.labels = data.rows.map(row => row.label);
                    chart.data.datasets[0].data = data.rows.map(row => row.share);
                    chart.data.datasets[1].data = data.rows.map(row => row.count);
                    chart.data.datasets[1].label = data.label;
                    if (data.rows.length) chart.resize();
                    applyTheme();
                    panel.dispatchEvent(new CustomEvent('corrective:pareto-view', {bubbles: true, detail: {key: panel.dataset.correctiveGraph, mode}}));
                }));
                applyTheme();
                document.documentElement.addEventListener('cgbod:themechange', () => applyTheme());
                window.addEventListener('beforeprint', () => applyTheme(true));
                window.addEventListener('afterprint', () => applyTheme());
            })();
        </script>
    @else
        <p class="text-muted">No {{ $fixedLabel ? strtolower($fixedLabel) : "open ".$recordPlural }} match these filters.</p>
    @endif
    @if($openCounts)
        <details class="corrective-trend-counts">
            <summary id="{{ $paretoId }}-summary">View all {{ $paretoGroup }} counts</summary>
            <div class="table-responsive">
                <table class="table record-register-table mb-0">
                    <thead><tr><th scope="col">{{ ucfirst($paretoGroup) }}</th><th scope="col">{{ $fixedLabel ?? "Open" }}</th>@unless($fixedLabel)<th scope="col">Overdue</th>@endunless</tr></thead>
                    <tbody>
                        @foreach(array_replace(array_fill_keys(array_keys($lateCounts), 0), $openCounts) as $name => $open)
                            <tr><th scope="row">{{ $name }}</th><td>{{ number_format($open) }}</td>@unless($fixedLabel)<td>{{ number_format($lateCounts[$name] ?? 0) }}</td>@endunless</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif
</section>
