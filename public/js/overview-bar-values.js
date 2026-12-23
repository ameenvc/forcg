(function () {
    'use strict';

    function applyLabelFont(chart) {
        const ticks = chart.options.scales?.yAxes?.[0]?.ticks || {};
        chart.ctx.font = '600 11px ' + (ticks.fontFamily || getComputedStyle(chart.canvas).fontFamily);
        chart.ctx.fillStyle = ticks.fontColor || '#293d61';
    }

    window.overviewBarValues = {
        beforeLayout(chart) {
            const {ctx} = chart;
            const layout = chart.options.layout;
            const padding = Chart.helpers.options.toPadding(layout.padding);
            ctx.save();
            applyLabelFont(chart);

            chart.data.datasets.forEach((series, index) => {
                if (!chart.isDatasetVisible(index)) return;
                const {type} = chart.getDatasetMeta(index);
                if (type === 'bar') padding.top = Math.max(padding.top, 18);
                if (type === 'horizontalBar') {
                    series.data.forEach(value => {
                        if (Number.isFinite(value) && value !== 0) {
                            padding.right = Math.max(padding.right, Math.ceil(ctx.measureText(value.toLocaleString()).width) + 6);
                        }
                    });
                }
            });

            ctx.restore();
            layout.padding = padding;
        },

        afterDatasetsDraw(chart) {
            const {ctx} = chart;
            ctx.save();
            applyLabelFont(chart);

            chart.data.datasets.forEach((series, index) => {
                const meta = chart.getDatasetMeta(index);
                if (!['bar', 'horizontalBar'].includes(meta.type) || !chart.isDatasetVisible(index)) return;

                const horizontal = meta.type === 'horizontalBar';
                ctx.textAlign = horizontal ? 'left' : 'center';
                ctx.textBaseline = horizontal ? 'middle' : 'bottom';

                meta.data.forEach((bar, point) => {
                    const value = series.data[point];
                    if (!Number.isFinite(value) || value === 0) return;
                    const {x, y} = bar.tooltipPosition();
                    ctx.fillText(value.toLocaleString(), horizontal ? x + 4 : x, horizontal ? y : y - 4);
                });
            });

            ctx.restore();
        }
    };
})();
