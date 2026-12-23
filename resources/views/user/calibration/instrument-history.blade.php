@php
    $historyDisplay = app(\App\Services\CalibrationRecordHistory::class);
    $auditLabels = [
        'Instrument_no' => 'Instrument number', 'Instrument_desc' => 'Description', 'Instru_Manufacturer' => 'Manufacturer',
        'Holder' => 'Custodian or location', 'Capacity' => 'Measuring range', 'Agency' => 'Calibration provider',
        'Calib_procedure' => 'Calibration procedure', 'dateofcal' => 'Calibration date', 'Duedate' => 'Next calibration due',
        'Frequency' => 'Calibration frequency', 'extfile' => 'Attachment', 'instrument_image_path' => 'Instrument image',
    ];
@endphp
<section class="record-analysis-card">
    <h2>Calibration history</h2>
    <div class="table-responsive">
        <table class="table record-register-table instrument-history-table">
            <thead><tr><th scope="col">Calibration date</th><th scope="col">Method</th><th scope="col">Report or certificate</th><th scope="col">Status</th><th scope="col">Next calibration due</th></tr></thead>
            <tbody>
                @forelse($recordHistory['history'] as $entry)
                    <tr>
                        <td>{{ \App\Helpers\Calibration\CalibrationDate::display($entry->Dateofcal) }}</td>
                        <td>{{ $entry->type }}</td>
                        <td>{{ $historyDisplay->hasValue($entry->Report_no) ? $entry->Report_no : '—' }}</td>
                        <td>
                            @if($historyDisplay->hasValue($entry->Status))
                                @php
                                    $tone = ['calibrated'=>'success','expired'=>'red','near to expiry'=>'warning','under calibration'=>'blue'][strtolower($entry->Status)] ?? 'secondary';
                                @endphp
                                <span class="status status-{{ $tone }}">{{ $entry->Status }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ \App\Helpers\Calibration\CalibrationDate::display($entry->Duedate) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">No calibration history is available for this instrument.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
<section class="record-analysis-card record-instrument-audit">
    <h2>Audit trail</h2>
    <p>Instrument changes recorded by the system, most recent first.</p>
    <div class="table-responsive">
        <table class="table record-register-table instrument-history-table">
            <thead><tr><th scope="col">Date and time</th><th scope="col">Changed by</th><th scope="col">Action</th><th scope="col">Changes</th></tr></thead>
            <tbody>
                @forelse($recordHistory['audit'] as $event)
                    <tr>
                        <td>{{ $event->created_at ? \Carbon\Carbon::parse($event->created_at)->format('d-M-Y H:i') : '—' }}</td><td>{{ $event->actor }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $event->action)) }}</td>
                        <td>
                            <details>
                                <summary>View changes</summary>
                                <ol>
                                    @foreach($event->fields as $field => $difference)
                                        <li><strong>{{ $auditLabels[$field] ?? ucfirst(str_replace('_', ' ', $field)) }}</strong>
                                            @if(in_array(strtolower($field), ['dateofcal', 'duedate', 'date_of_first_use'], true))
                                                {{ \App\Helpers\Calibration\CalibrationDate::display($difference['before'] ?? null) }} → {{ \App\Helpers\Calibration\CalibrationDate::display($difference['after'] ?? null) }}
                                            @else
                                                {{ $difference['before'] ?? '—' }} → {{ $difference['after'] ?? '—' }}
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">No audit events are available for this instrument.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
