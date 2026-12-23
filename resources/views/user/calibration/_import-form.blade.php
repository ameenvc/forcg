<section class="block block-rounded">
    <header class="block-header"><h2 class="block-title">Bulk instrument import</h2></header>
    <div class="block-content block-content-full">
        @php
            $importFields = $importFields ?? app(\App\Services\CalibrationImportFields::class)->current()['fields'];
        @endphp
        @if(session('success'))
            <p class="alert alert-success" role="status">{{ session('success') }}</p>
        @endif
        @if($errors->has('cal_details'))
            <div class="alert alert-danger" role="alert">
                <strong>No instruments were added.</strong>
                <ul class="mb-0">
                    @foreach($errors->get('cal_details') as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <form method="post" action="{{ $uploadUrl }}" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label for="cal_details">Instrument list file</label>
                <input type="file" class="form-control-file" id="cal_details" name="cal_details"
                       accept=".xlsx,.xls,.csv,.docx" aria-describedby="instrument-import-formats" required>
                <small id="instrument-import-formats" class="form-text text-muted">Excel (.xlsx, .xls), CSV, or Word tables (.docx). Up to 10 MB and 10,000 instruments.</small>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fa fa-upload" aria-hidden="true"></i> Import instruments</button>
            <a class="btn btn-outline-primary" href="{{ url()->current().'?template=xlsx' }}" download>Download Excel template</a>
        </form>
        <div class="border-top mt-4 pt-3">
            <h3 class="h6">Prepare your file</h3>
            <p>Use one instrument per row. Keep the template headings, in any order. Word documents must contain a table with headings.</p>
            <p>Enter a calibration frequency with each calibration date. The import calculates the next due date and status. Leave the calibration date blank for instruments that have not been calibrated.</p>
            <p>Format instrument numbers as text to retain leading zeros. Existing or repeated instrument numbers stop the upload.</p>
            <div class="table-responsive">
                <table class="table table-sm table-striped table-hover mb-0">
                    <thead><tr><th scope="col">Column</th><th scope="col">Requirement</th><th scope="col">Applies to</th><th scope="col">Accepted input</th></tr></thead>
                    <tbody>
                        @foreach($importFields as $field)
                            <tr>
                                <th scope="row">{{ $field['label'] }}</th>
                                <td>{{ $field['required'] ? 'Required' : 'Optional' }}</td>
                                <td>{{ $field['method'] ? ucfirst($field['method']) : 'All instruments' }}</td>
                                <td>{{ $field['hint'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
