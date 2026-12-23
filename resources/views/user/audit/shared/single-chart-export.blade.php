<div class="modal fade d-print-none" id="audit-single-chart-export" data-audit-single-chart tabindex="-1"
    role="dialog" aria-labelledby="audit-single-chart-export-title" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="audit-single-chart-export-title">Export one graph</h2>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <label for="audit-single-chart">Graph</label>
                <select id="audit-single-chart" class="form-control">
                    @foreach($charts as $chart)
                        <option value="{{ $chart['id'] }}" data-has-chart="{{ $chart['labels'] && $chart['series'] ? 'true' : 'false' }}">{{ $chart['title'] }}</option>
                    @endforeach
                </select>
                <p class="audit-help mt-2 mb-0" data-audit-single-chart-status role="status" aria-live="polite"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn audit-secondary" data-audit-chart-action="copy">Copy image</button>
                <button type="button" class="btn audit-secondary" data-audit-chart-action="png">Download PNG</button>
                <button type="button" class="btn audit-secondary" data-audit-chart-action="csv">Download CSV</button>
            </div>
        </div>
    </div>
</div>
