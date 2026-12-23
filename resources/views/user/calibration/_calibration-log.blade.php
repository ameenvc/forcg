@php
    $settings = \App\Helpers\Calibration\CalibrationFormConfigurationHelper::fieldsForRecord($instrument->calibration_field_rules);
    $facts = ['Instrument number' => $instrument->Instrument_no, 'Calibration frequency' => $instrument->Frequency, 'First use date' => \App\Helpers\Calibration\CalibrationDate::display($instrument->date_of_first_use)];
    foreach (['Instrument_desc', 'Instru_Manufacturer', 'Capacity', 'Holder'] as $field) {
        if ($settings[$field]['enable_field']) $facts[$settings[$field]['field_display_label']] = $instrument->{$field};
    }
@endphp
<div class="record-instrument-detail">
    <section class="record-analysis-card">
        <h2>Instrument overview</h2>
        @include('user.calibration._report-facts')
    </section>
    <section class="record-analysis-card">
        <h2>Calibration history</h2>
        <div class="table-responsive">
            <table class="table record-register-table">
                <thead><tr><th scope="col">Report number</th><th scope="col">Calibration date</th><th scope="col">Status</th><th scope="col">Next calibration due</th></tr></thead>
                <tbody>
                    @forelse($entries as $entry)
                        @php
                            $reference = $entry->Report_no;
                            $reference = in_array(strtolower((string) $reference), ['', '--', 'novalue', 'no value'], true) ? null : $reference;
                            $tone = ['Expired'=>'red', 'Near to expiry'=>'warning', 'Near to Expiry'=>'warning', 'Calibrated'=>'success'][$entry->Status] ?? 'secondary';
                        @endphp
                        <tr>
                            <td>
                                @if($reference && !$external)
                                    <a class="module-record-reference" href="{{ url('user/calibration/disprep') . '?' . http_build_query(['val'=>$instrument->Instrument_no,'instrument_id'=>$instrument->id,'repno'=>$reference]) }}">{{ $reference }}</a>
                                @else
                                    {{ $reference ?? '—' }}
                                @endif
                            </td>
                            <td>{{ \App\Helpers\Calibration\CalibrationDate::display($entry->Dateofcal) }}</td>
                            <td><span class="status status-{{ $tone }}">{{ $entry->Status ?: '—' }}</span></td>
                            <td>{{ \App\Helpers\Calibration\CalibrationDate::display($entry->Duedate) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No calibration records are available.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@include('user.calibration._apply-field-order', ['fieldOrder'=>$defaultFieldIndex])
