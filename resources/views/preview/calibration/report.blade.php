<style>
    .hide {
        display: none;
    }
</style>
@php
    $calibrationFields = App\Models\CalibrationField::get()->keyBy('field_name');
@endphp
<table class="table table-striped table-bordered table-hover" style="width:100%;font-size:12px;">
    <thead></thead>
    <tbody class="sortable-field">
        <tr data-index="{{array_shift($field_index)}}">
            <td>
                <i class="drag-handle fa fa-grip-vertical"></i>
            </td>
            <td style="font-size:12px;">Instrument Name</td>
            <td style="font-size:12px;">xyz</td>
        </tr>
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
            <td style="font-size:12px;">Instrument serial No</td>
            <td style="font-size:12px;">xyz</td>
        </tr>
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

        <tr data-index="{{array_shift($field_index)}}">
            <td>
                <i class="drag-handle fa fa-grip-vertical"></i>
            </td>
            <td style="font-size:12px;">Calibration frequency</td>
            <td style="font-size:12px;">xyz</td>
        </tr>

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
            <td style="font-size:12px;">Instrument Location</td>
            <td style="font-size:12px;">xyz</td>
        </tr>
        <tr data-index="{{array_shift($field_index)}}">
            <td>
                <i class="drag-handle fa fa-grip-vertical"></i>
            </td>
            <td style="font-size:12px;">Date of First Use</td>
            <td style="font-size:12px;">dd-mm-yyyy</td>
        </tr>
        {!!$fields!!}
        {!!$addonfield!!}
    </tbody>
</table>
