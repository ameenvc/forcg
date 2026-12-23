@include('exporting.browser-branding')
<form method="post" action="{{ url('/user/convert/file/operational_register') }}" data-operational-pdf hidden>
    @csrf
    <input type="hidden" name="paper" value="a3">
    <input type="hidden" name="orientation" value="landscape">
    <input type="hidden" name="operational_register">
</form>
<div class="modal fade risk-quick-view" id="operational-register-guide" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="operational-guide-title">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            @include('user.record-workflow.quick-view-heading', [
                'quickViewLabel' => $moduleTitle,
                'quickViewTitle' => 'Using the register',
                'quickViewTitleId' => 'operational-guide-title',
            ])
            <div class="modal-body rq-body">
                <ul class="mb-0">
                    <li>Search for a record by ID or other details in the table.</li>
                    <li>Open a column filter to search its options. Use Clear filters to reset the view.</li>
                    <li>Use Columns to choose what appears. Export includes matching rows across all pages and the visible data columns.</li>
                    <li>Use the eye icon or record link to open its details, and the three-dot menu for available actions.</li>
                </ul>
            </div>
            <footer class="modal-footer rq-footer">
                <button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>
            </footer>
        </div>
    </div>
</div>
