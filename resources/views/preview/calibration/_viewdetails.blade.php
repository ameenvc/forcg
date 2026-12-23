<style>
    .hide {
        display: none;
    }
</style>
@php
    $calibrationFields = App\Models\CalibrationField::get()->keyBy('field_name');
@endphp
@if($pageDetail->sub_module=='internal')
    <table class="table table-striped table-bordered">
        <thead></thead>
        <tbody class="sortable-field">
            @if ($calibrationFields['Instrument_no']->enable_field)
                <tr data-index="{{array_shift($field_index)}}">
                    <td>
                        <i class="drag-handle fa fa-grip-vertical"></i>
                    </td>
                    <td style="font-size:12px;">{{$calibrationFields['Instrument_no']->field_display_label}}</td>
                    <td style="font-size:12px;">xyz</td>
                </tr>
            @else
                @php
                    array_shift($field_index)
                @endphp
            @endif

            @if ($calibrationFields['Instrument_desc']->enable_field)
                <tr data-index="{{array_shift($field_index)}}">
                    <td>
                        <i class="drag-handle fa fa-grip-vertical"></i>
                    </td>
                    <td style="font-size:12px;">{{$calibrationFields['Instrument_desc']->field_display_label}}</td>
                    <td style="font-size:12px;">xyz</td>
                </tr>
            @else
                @php
                    array_shift($field_index)
                @endphp
            @endif

            @if ($calibrationFields['Instru_Manufacturer']->enable_field)
                <tr data-index="{{array_shift($field_index)}}">
                    <td>
                        <i class="drag-handle fa fa-grip-vertical"></i>
                    </td>
                    <td style="font-size:12px;">{{$calibrationFields['Instru_Manufacturer']->field_display_label}}</td>
                    <td style="font-size:12px;">xyz</td>
                </tr>
            @else
                @php
                    array_shift($field_index)
                @endphp
            @endif

            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Department</td>
                <td style="font-size:12px;">
                        xyz
                </td>
            </tr>
            @if ($calibrationFields['Holder']->enable_field)
                <tr data-index="{{array_shift($field_index)}}">
                    <td>
                        <i class="drag-handle fa fa-grip-vertical"></i>
                    </td>
                    <td style="font-size:12px;">{{$calibrationFields['Holder']->field_display_label}}</td>
                    <td style="font-size:12px;">xyz</td>
                </tr>
            @else
                @php
                    array_shift($field_index)
                @endphp
            @endif

            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Type</td>
                <td style="font-size:12px;">xyz</td>
            </tr>
            @if ($calibrationFields['Capacity']->enable_field)
                <tr data-index="{{array_shift($field_index)}}">
                    <td>
                        <i class="drag-handle fa fa-grip-vertical"></i>
                    </td>
                    <td style="font-size:12px;">{{$calibrationFields['Capacity']->field_display_label}}</td>
                    <td style="font-size:12px;">0-10</td>
                </tr>
            @else
                @php
                    array_shift($field_index)
                @endphp
            @endif

            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Least count</td>
                <td style="font-size:12px;">00</td>
            </tr>
            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Standard Edition</td>
                <td style="font-size:12px;">xyz</td>
            </tr>
            @if ($calibrationFields['Calib_procedure']->enable_field)
                <tr data-index="{{array_shift($field_index)}}">
                    <td>
                        <i class="drag-handle fa fa-grip-vertical"></i>
                    </td>
                    <td style="font-size:12px;">{{$calibrationFields['Calib_procedure']->field_display_label}}</td>
                    <td style="font-size:12px;">xyz</td>
                </tr>
            @else
                @php
                    array_shift($field_index)
                @endphp
            @endif


            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Frequency</td>
                <td style="font-size:12px;">xyz</td>
            </tr>
            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Standard Edition</td>
                <td style="font-size:12px;">xyz</td>
            </tr>
            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Acceptance Criteria</td>
                <td style="font-size:12px;">xyz</td>
            </tr>
            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Date of First Use</td>
                <td style="font-size:12px;">
                    dd-mm-yyyy
                </td>
            </tr>
            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Date of Calibration</td>
                <td style="font-size:12px;">
                    dd-mm-yyyy
                </td>
            </tr>
            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Due Date</td>
                <td style="font-size:12px;">xyz</td>
            </tr>
            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Status</td>
                <td style="font-size:12px;"><span class="badge badge-success">Calibrated</span></td>
            </tr>
            {!!$fields!!}
            {!!$addonfield!!}
        </tbody>
    </table>
@else
    <table class="table table-striped table-bordered">
        <thead></thead>
        <tbody class="sortable-field">
            @if ($calibrationFields['Instrument_no']->enable_field)
                <tr data-index="{{array_shift($field_index)}}">
                    <td>
                        <i class="drag-handle fa fa-grip-vertical"></i>
                    </td>
                    <td style="font-size:12px;">{{$calibrationFields['Instrument_no']->field_display_label}}</td>
                    <td style="font-size:12px;">xyz</td>
                </tr>
            @else
                @php
                    array_shift($field_index)
                @endphp
            @endif

            @if ($calibrationFields['Instrument_desc']->enable_field)
                <tr data-index="{{array_shift($field_index)}}">
                    <td>
                        <i class="drag-handle fa fa-grip-vertical"></i>
                    </td>
                    <td style="font-size:12px;">{{$calibrationFields['Instrument_desc']->field_display_label}}</td>
                    <td style="font-size:12px;">xyz</td>
                </tr>
            @else
                @php
                    array_shift($field_index)
                @endphp
            @endif
            @if ($calibrationFields['Instrument_desc']->enable_field)
                <tr data-index="{{array_shift($field_index)}}">
                    <td>
                        <i class="drag-handle fa fa-grip-vertical"></i>
                    </td>
                    <td style="font-size:12px;">{{$calibrationFields['Instrument_desc']->field_display_label}}</td>
                    <td style="font-size:12px;">xyz</td>
                </tr>
            @else
                @php
                    array_shift($field_index)
                @endphp
            @endif
            @if ($calibrationFields['Instrument_desc']->enable_field)
                <tr data-index="{{array_shift($field_index)}}">
                    <td>
                        <i class="drag-handle fa fa-grip-vertical"></i>
                    </td>
                    <td style="font-size:12px;">{{$calibrationFields['Instrument_desc']->field_display_label}}</td>
                    <td style="font-size:12px;">xyz</td>
                </tr>
            @else
                @php
                    array_shift($field_index)
                @endphp
            @endif

            @if ($calibrationFields['Instru_Manufacturer']->enable_field)
                <tr data-index="{{array_shift($field_index)}}">
                    <td>
                        <i class="drag-handle fa fa-grip-vertical"></i>
                    </td>
                    <td style="font-size:12px;">{{$calibrationFields['Instru_Manufacturer']->field_display_label}}</td>
                    <td style="font-size:12px;">xyz</td>
                </tr>
            @else
                @php
                    array_shift($field_index)
                @endphp
            @endif

            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Department</td>
                <td style="font-size:12px;">
                        xyz
                </td>
            </tr>
            @if ($calibrationFields['Holder']->enable_field)
                <tr data-index="{{array_shift($field_index)}}">
                    <td>
                        <i class="drag-handle fa fa-grip-vertical"></i>
                    </td>
                    <td style="font-size:12px;">{{$calibrationFields['Holder']->field_display_label}}</td>
                    <td style="font-size:12px;">xyz</td>
                </tr>
            @else
                @php
                    array_shift($field_index)
                @endphp
            @endif
            @if ($calibrationFields['Capacity']->enable_field)
                <tr data-index="{{array_shift($field_index)}}">
                    <td>
                        <i class="drag-handle fa fa-grip-vertical"></i>
                    </td>
                    <td style="font-size:12px;">{{$calibrationFields['Capacity']->field_display_label}}</td>
                    <td style="font-size:12px;">xyz</td>
                </tr>
            @else
                @php
                    array_shift($field_index)
                @endphp
            @endif

            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Least count</td>
                <td style="font-size:12px;">00</td>
            </tr>
            @if ($calibrationFields['Calib_procedure']->enable_field)
                <tr data-index="{{array_shift($field_index)}}">
                    <td>
                        <i class="drag-handle fa fa-grip-vertical"></i>
                    </td>
                    <td style="font-size:12px;">{{$calibrationFields['Calib_procedure']->field_display_label}}</td>
                    <td style="font-size:12px;">xyz</td>
                </tr>
            @else
                @php
                    array_shift($field_index)
                @endphp
            @endif

            @if ($calibrationFields['Agency']->enable_field)
                <tr data-index="{{array_shift($field_index)}}">
                    <td>
                        <i class="drag-handle fa fa-grip-vertical"></i>
                    </td>
                    <td style="font-size:12px;">{{$calibrationFields['Agency']->field_display_label}}</td>
                    <td style="font-size:12px;">xyz</td>
                </tr>
            @else
                @php
                    array_shift($field_index)
                @endphp
            @endif

            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Attachments</td>
                <td style="font-size:12px;">
                    <button class="btn btn-sm btn-secondary" disabled style="font-size: 11px;">View Attachments</button>
                </td>
            </tr>
            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Frequency</td>
                <td style="font-size:12px;">xyz</td>
            </tr>
            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Standard Edition</td>
                <td style="font-size:12px;">xyz</td>
            </tr>
            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Acceptance Criteria</td>
                <td style="font-size:12px;">xyz</td>
            </tr>
            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Date of First Use</td>
                <td style="font-size:12px;">
                    dd-mm-yyyy
                </td>
            </tr>
            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Date of Calibration</td>
                <td style="font-size:12px;">
                    dd-mm-yyyy
                </td>
            </tr>
            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Due Date</td>
                <td style="font-size:12px;">
                    dd-mm-yyyy
                </td>
            </tr>
            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Certificate Number</td>
                <td style="font-size:12px;">
                    xyz
                </td>
            </tr>
            <tr data-index="{{array_shift($field_index)}}">
                <td>
                    <i class="drag-handle fa fa-grip-vertical"></i>
                </td>
                <td style="font-size:12px;">Status</td>
                <td style="font-size:12px;"><span class="badge badge-success">Calibrated</span></td>
            </tr>
            {!!$fields!!}
            {!!$addonfield!!}
        </tbody>
    </table>
@endif
