(function () {
    'use strict';
    if (!window.Chart) return;

    document.querySelectorAll('[data-assessment-review-chart]').forEach(frame => {
        const canvas = frame.querySelector('canvas');
        const rows = JSON.parse(canvas.dataset.reviewTrend);
        const coverage = canvas.dataset.reviewMetric === 'coverage';
        const style = getComputedStyle(frame);
        const ink = style.getPropertyValue('--corrective-ink').trim();
        const grid = style.getPropertyValue('--corrective-border').trim();
        const series = coverage ? [['coverage', 'Review coverage', '#268976']] :
            [['average', 'Average days', '#5675db'], ['median', 'Median days', '#9a58a7']];
        frame.hidden = false;
        new window.Chart(canvas, {
            type: coverage ? 'bar' : 'line',
            data: {
                labels: rows.map(row => row.year),
                datasets: series.map(([key, label, color]) => ({
                    label,
                    data: rows.map(row => row[key]),
                    backgroundColor: coverage ? color : color + '22',
                    borderColor: color,
                    pointBackgroundColor: color,
                    fill: key === 'median',
                    lineTension: 0,
                    maxBarThickness: 36,
                })),
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {duration: 0},
                legend: {display: !coverage, position: 'bottom', labels: {fontColor: ink}},
                scales: {
                    xAxes: [{ticks: {fontColor: ink, maxTicksLimit: 12}, gridLines: {display: false}}],
                    yAxes: [{
                        ticks: {
                            fontColor: ink,
                            beginAtZero: true,
                            ...(coverage ? {max: 100, callback: value => value + '%'} : {}),
                        },
                        gridLines: {color: grid},
                    }],
                },
                tooltips: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        label: (item, data) => data.datasets[item.datasetIndex].label + ': ' + item.yLabel + (coverage ? '%' : ' days'),
                        footer: items => rows[items[0].index].reviewed + ' of ' + rows[items[0].index].total + ' assessments reviewed',
                    },
                },
            },
        });
        frame.nextElementSibling.open = false;
    });
})();
