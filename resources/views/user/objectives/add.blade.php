@extends('layouts.backend')

@section('content')
@include('user.objectives.shared.assets')
@php
$objective=$data1->first();
$entrySuggestion=app(\App\Services\ObjectiveSchedule::class)->entry($objective,DB::table('objreport')->where('Oid',$objective->Oid)->get());
$entryStartYear=$objective->objective_cycle_year ?: (app(\App\Services\ObjectiveCycleService::class)->yearForDate($objective->fromdate) ?: (int)date('Y'));
$entryEndYear=max($entryStartYear+1,(int)substr((string)$objective->todate,0,4),(int)date('Y'));
@endphp
<div class="content objective-workspace risk-module-page">
@include('user.objectives.shared.header', ['objectivePageTitle' => 'Record objective results', 'objectivePageKind' => 'form'])
<div class="content objective-module-page objective-form-page risk-form-page">

@if($errors->any())<div class="alert alert-warning" role="alert"><strong>Check the result values.</strong><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="block block-rounded">
        <div class="block-content block-content-full">
            @if(Session::has('msg'))
                <div class="alert alert-success">
                    <a class="close" data-dismiss="alert">×</a>
                    {!!Session::get('msg')!!}
                </div>
            @endif
            @if(Session::has('errmsg'))
                <div class="alert alert-danger">
                    <a class="close" data-dismiss="alert">×</a>
                    {!!Session::get('errmsg')!!}
                </div>
            @endif
            <div class="row">
                <div class="col-lg-12">
                    <form class="mb-5 objective-module-form risk-module-form objective-results-form" action="{{url('/user/objectives/add/'. $type)}}" method="post">
<span hidden data-measurement-spec="{{ json_encode(['method'=>$objective->target_nature,'target'=>$objective->otarget,'label'=>app(\App\Services\ObjectiveMeasurement::class)->target($objective)]) }}"></span>
                        {{csrf_field()}}
                        @php $dat=$objective; @endphp
                        <section class="objective-form-section objective-results-context"><div class="objective-form-section-heading"><span class="objective-section-number" aria-label="Section 1">01</span><div><h2>Reporting context</h2><p>Use measured results in the same unit as the objective target.</p></div></div>
                        <dl class="objective-results-facts"><div><dt>Reporting frequency</dt><dd>{{ $objective->frequency ?: 'Not set' }}</dd></div><div><dt>Measurement unit</dt><dd>{{ $objective->unit==='No sign'?'Number':($objective->unit ?: 'Not set') }}</dd></div><div><dt>Baseline</dt><dd>{{ $objective->baseline ?? 'Not recorded' }}</dd></div><div><dt>Measurement method</dt><dd>{{ \App\Services\ObjectiveMeasurement::METHODS[$objective->target_nature]??'Not set' }}</dd></div></dl>
                        @if(!empty(app(\App\Services\ObjectiveMeasurement::class)->config($objective)['completion_criteria']))<p class="objective-method-note"><strong>Completion criteria:</strong> {{ app(\App\Services\ObjectiveMeasurement::class)->config($objective)['completion_criteria'] }}</p>@endif
                        <input type="hidden" name="objid" value="{{ $objective->objective_id }}">
                        <input type="hidden" name="objectives" value="{{ $objective->objectives }}">
                        <input type="hidden" id="frequency" name="frequency" value="{{ $objective->frequency }}">
                        <input type="hidden" name="responsibility" value="{{ $objective->responsibility }}">
                        <input type="hidden" name="baseline" value="{{ $objective->baseline }}">
                        </section>
                        <section class="objective-form-section"><div class="objective-form-section-heading"><span class="objective-section-number" aria-label="Section 2">02</span><div><h2>Period results</h2><p>Check the reporting period, then enter its target and actual value. Add another period when needed.</p></div></div>


                        @if($entrySuggestion)
                        <div class="objective-report-guidance" data-report-suggestion='@json($entrySuggestion)' data-approved-target="{{ $objective->status==='Approved'?$objective->otarget:'' }}">
                         <div><strong>{{ $entrySuggestion['status']==='overdue'?'Missing result':'Next reporting period' }} · {{ $entrySuggestion['label'] }}</strong><p>Due {{ \Carbon\Carbon::parse($entrySuggestion['due'])->format('d M Y') }}. Open the period below; actual results are always entered by you.</p></div>
                         <button type="button" class="btn objective-secondary" data-open-next-period>Open this period</button>
                         <span role="status" aria-live="polite" data-period-feedback></span>
                        </div>
                        @endif
                        <div class="objective-period-toolbar"><p><i class="fa fa-info-circle" aria-hidden="true"></i> Leave unreported actuals blank. Enter 0 only when the measured result is zero.</p><button type="button" id="add" class="btn objective-secondary"><i class="fa fa-plus" aria-hidden="true"></i> Add period</button></div>
                        <div class="objective-editor-scroll"><table class="table table-bordered table-vcenter" id="frequencyTable">
                            <thead style="background-color:#FFFFFF">
                                <tr>
                                    <th>Reporting basis</th>
                                    <th>
                                        <label class="text-danger" style="font-size: 13px;">
                                            @if($dat->frequency === 'Quarterly')
                                            Choose the quarter
                                            @elseif($dat->frequency === 'Half yearly')
                                            Choose half
                                            @elseif($dat->frequency === 'Yearly')
                                            Choose year
                                            @elseif($dat->frequency === 'Monthly')
                                            Choose month
                                            @endif
                                        </label>
                                    </th>
                                    <th><label style="font-size: 13px;width:200px">Target</label></th>
                                    <th><label style="font-size: 13px;">Actual</label></th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                $value = null;
                                $data_value = null;
                                switch($dat->frequency){
                                case 'Quarterly':
                                $value = 'First Quarter';
                                $data_value = 'first_quarter';
                                break;
                                case 'Half yearly':
                                $value = 'First Half';
                                $data_value = 'first_half';
                                break;
                                case 'Yearly':
                                $value = 'Yearly';
                                $data_value = 'yearly';
                                break;
                                case 'Monthly':
                                $value = 'Monthly';
                                $data_value = 'monthly';
                                break;
                                }
                                $report_exists = DB::table('objreport')
                                                            ->where('Oid',$Oid)
                                                            ->whereNotNull('year')
                                                            ->get();

                                $latest_year = DB::table('objreport')
                                                            ->where('Oid',$Oid)
                                                            ->where('frequency','Yearly')
                                                            ->latest('slno')
                                                            ->value('year');

                                $quarterly_data = DB::table('objreport')->where('Oid',$Oid)
                                                                        ->where('frequency','Quarterly')
                                                                        ->whereNotNull('year')
                                                                        ->latest('slno')
                                                                        ->value('quarter');

                                $half_yearly_data = DB::table('objreport')->where('Oid',$Oid)
                                                                        ->where('frequency','Half yearly')
                                                                        ->whereNotNull('year')
                                                                        ->latest('slno')
                                                                        ->value('quarter');

                                $monthly_data = DB::table('objreport')->where('Oid',$Oid)
                                                                        ->where('frequency','Monthly')
                                                                        ->whereNotNull('year')
                                                                        ->latest('slno')
                                                                        ->value('quarter');
                                $record_date = explode('-',$dat->fromdate);
                                $monthly_start_year = $entryStartYear;
                                $firstslno = 1;
                                @endphp
                                <input type="hidden" id="freq" value="{{ $dat->frequency }}" />
                                @if(count($report_exists) > 0)
                                    @foreach($report_exists as $report_exist)
                                        <tr>
                                            <td><input type="text" class="form-control" id="state" name="state[]"
                                                    style="font-size: 13px;" value="{{$report_exist->state}}"
                                                    readonly></td>
                                            <td>
                                                @if($dat->frequency === 'Quarterly')
                                                <input type="text" class="form-control text-danger font-weight-bold" id="db_quarter"
                                                    name="db_quarter[]" style="font-size: 13px;" value="{{ $report_exist->quarter }}" readonly>

                                                <input type="hidden" class="form-control text-danger font-weight-bold"
                                                    name="quarter_year_db[]" style="font-size: 13px;" value="{{ $report_exist->year }}" readonly>

                                                @elseif($dat->frequency === 'Half yearly')
                                                <input type="text" class="form-control text-danger font-weight-bold" id="db_half_year"
                                                    name="db_half_year[]" style="font-size: 13px;" value="{{ $report_exist->quarter }}" readonly>

                                                <input type="hidden" class="form-control text-danger font-weight-bold"
                                                    name="half_year_db[]" style="font-size: 13px;" value="{{ $report_exist->year }}" readonly>

                                                @elseif($dat->frequency === 'Yearly')
                                                <input type="text" class="form-control text-danger font-weight-bold" id="db_year" name="db_year[]"
                                                    style="font-size: 13px;" value="{{ $report_exist->quarter }}" readonly>

                                                @elseif($dat->frequency === 'Monthly')
                                                <input type="text" class="form-control text-danger font-weight-bold" id="db_month"
                                                    name="db_month[]" style="font-size: 13px;" value="{{ $report_exist->quarter }}" readonly>

                                                <input type="hidden" class="form-control text-danger font-weight-bold"
                                                    name="month_year_db[]" style="font-size: 13px;" value="{{ $report_exist->year }}" readonly>
                                                @endif
                                            </td>
                                            <td><input type="text" class="form-control" id="target" name="target[]"
                                                    style="font-size: 13px;" value="{{ old('target.'.$loop->index, $report_exist->target) }}"></td>
                                            <td><input type="text" class="form-control" id="achieved" name="achieved[]"
                                                    style="font-size: 13px;" value="{{ old('achieved.'.$loop->index, $report_exist->achieved) }}"></td>

                                            <td class="text-center">
                                                <span class="objective-period-state">Saved</span>
                                            </td>
                                            <?php $firstslno++; ?>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td><input type="text" class="form-control" id="state_display" name="state[]"
                                                style="font-size: 13px;" value="{{$value}}" data-value="{{ $data_value }}"
                                                readonly></td>
                                        <td>
                                            @if($dat->frequency === 'Quarterly')
                                                <select class="form-control text-danger font-weight-bold" id="db_quarter_disable" name="db_quarter[]"
                                                    style="font-size: 13px;" onchange="changeQuarter(this.value)">
                                                    <?php
                                                        $quarter_start_year = $entryStartYear;
                                                        $quarter_end_year = Date('Y') + 3;
                                                        for($quarter_year_value=$quarter_start_year;$quarter_year_value<= $quarter_end_year;$quarter_year_value++){
                                                    ?>
                                                      <option value='{{$quarter_year_value}} / Jan-Mar'>{{$quarter_year_value}} / Jan-Mar</option>
                                                      <option value='{{$quarter_year_value}} / Apr-Jun'>{{$quarter_year_value}} / Apr-Jun</option>
                                                      <option value='{{$quarter_year_value}} / Jul-Sep'>{{$quarter_year_value}} / Jul-Sep</option>
                                                      <option value='{{$quarter_year_value}} / Oct-Dec'>{{$quarter_year_value}} / Oct-Dec</option>
                                                    <?php } ?>
                                                </select>
                                                <input type="hidden" name="db_quarter[]" id="selected_quarter_value" value="{{ $entryStartYear }} / Jan-Mar" />
                                                <input type="hidden" name="quarter_year_db[]" id="selected_quarter_year_db" value="{{ $entryStartYear }}" />
                                            @elseif($dat->frequency === 'Half yearly')
                                            <select class="form-control text-danger font-weight-bold" id="db_half_year_disable" name="db_half_year[]"
                                                style="font-size: 13px;width:190px;" onchange="changeHalf(this.value)">
                                                <?php
                                                    $half_start_year = $entryStartYear;
                                                    $half_end_year = Date('Y') + 3;
                                                    for($half_year_value=$half_start_year;$half_year_value<=$half_end_year;$half_year_value++) {
                                                ?>
                                                <option value="Jan {{$half_year_value}} - Jun {{$half_year_value}}">Jan {{$half_year_value}} - Jun {{$half_year_value}}</option>
                                                <option value="Jul {{$half_year_value}} - Dec {{$half_year_value}}">Jul {{$half_year_value}} - Dec {{$half_year_value}}</option>
                                                <?php } ?>
                                            </select>
                                            <input type="hidden" name="db_half_year[]" id="selected_half_year_value" value="Jan {{ $entryStartYear }} - Jun {{ $entryStartYear }}" />
                                            <input type="hidden" name="half_year_db[]" id="selected_half_year_db" value="{{ $entryStartYear }}" />
                                            @elseif($dat->frequency === 'Yearly')
                                            <select class="form-control text-danger font-weight-bold" id="db_year_disable" name="db_year[]" style="font-size: 13px;"
                                                onchange="changeYear(this.value)">
                                                <?php
                                                  $start_year = $entryStartYear;
                                                  $end_year = Date('Y') + 5;
                                                  for($year_value=$start_year;$year_value<= $end_year;$year_value++){
                                                ?>
                                                 <option value='{{$year_value}}'>{{$year_value}}</option>
                                                <?php } ?>
                                            </select>
                                            <input type="hidden" name="db_year[]" id="selected_year" value="{{ $entryStartYear }}" />
                                            @elseif($dat->frequency === 'Monthly')
                                                <select class="form-control text-danger font-weight-bold" id="db_month_disable" name="db_month[]" style="font-size: 13px;"
                                                    onchange="changeMonth(this.value)">
                                                    <?php
                                                        $month_start_year = $entryStartYear;
                                                        $month_end_year = $entryEndYear;
                                                        $month_list = [
                                                                        'Jan','Feb','Mar','Apr','May','Jun',
                                                                        'Jul','Aug','Sep','Oct','Nov','Dec'
                                                                      ];
                                                        for($month_year_value=$month_start_year;$month_year_value<= $month_end_year;$month_year_value++){
                                                            for($s =0 ; $s<count($month_list);$s++){
                                                    ?>
                                                    <option value='{{$month_year_value}} / {{$month_list[$s]}}'>{{$month_year_value}} / {{$month_list[$s]}}</option>
                                                    <?php }} ?>
                                                </select>
                                                <input type="hidden" name="db_month[]" id="selected_month_value" value="{{$month_start_year}} / Jan" />
                                                <input type="hidden" name="month_year_db[]" id="selected_month_year_db" value="{{$month_start_year}}" />
                                            @endif
                                        </td>
                                        <td><input type="text" class="form-control" id="target" name="target[]"
                                                style="font-size: 13px;" required></td>
                                        <td><input type="text" class="form-control" id="achieved" name="achieved[]"
                                                style="font-size: 13px;"></td>
                                        <td class="text-center">
                                            <span class="objective-period-state">New period</span>
                                        </td>

                                    </tr>
                                @endif
                            </tbody>
                        </table></div>
                        </section><section class="objective-form-section"><div class="objective-form-section-heading"><span class="objective-section-number" aria-label="Section 3">03</span><div><h2>Overall result and follow-up</h2><p>Keep the overall result separate from period values. Record the relevant corrective action reference if needed.</p></div></div>
<div class="objective-overall-fields" id="dynamicTable">
                            <div class="form-group"><label for="otarget">Overall target</label><input type="number" class="form-control" id="otarget" name="otarget" readonly step="any" value="{{ old('otarget',$objective->otarget) }}"><small>The approved overall target. Changes require objective editing and review.</small></div>
                            <div class="form-group"><label for="oachieved">Overall actual</label><input type="number" class="form-control" id="oachieved" name="oachieved" step="any" value="{{ old('oachieved',$objective->oachieved) }}"><small>Enter the overall result; period values are not added automatically.</small></div>
                            <div class="form-group objective-follow-up-field"><label for="CAR">Corrective action reference <span class="text-muted">· Optional</span></label><input type="text" class="form-control" id="CAR" name="CAR" placeholder="e.g. CA-2026-014" value="{{ old('CAR',$objective->CAR) }}"><small>Reference the follow-up action when a target needs attention.</small></div>
                        </div>
                        </section>
                        <input type="hidden" name="posted" value="{{$Oid}}">
                        <div class="row">
                            <div class="col-sm-12 text-right form-group objective-form-actions">
                            <a class="btn objective-secondary" href="{{ url('/user/objectives/viewreport/'.$Oid) }}">Cancel</a>
                                <input class="btn btn-primary" type="submit"
                                    value="Save results" data-toggle="tooltip" style="font-size:13px;"/>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="one-modal-apps" tabindex="-1" role="dialog" aria-labelledby="one-modal-apps"
    aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="block block-rounded block-themed block-transparent mb-0">
                <div class="block-header bg-primary-dark">
                    <h3 class="block-title">OPTIONS</h3>
                    <div class="block-options">
                        <button type="button" class="btn-block-option" data-dismiss="modal" aria-label="Close">
                            <i class="si si-close"></i>
                        </button>
                    </div>
                </div>
                <div class="block-content block-content-full">
                    <div class="row gutters-tiny">
                        <div class="col-6">
                            <a class="block block-rounded block-link-shadow bg-body"
                                href="/user/objectives/listofobjectives/{{Session::get('objdept')}}/{{Session::get('year')}}">
                                <div class="block-content text-center" style="height:130px">
                                    <i class="far fa-list-alt fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        <br> Register
                                    </p>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
@endsection
@section('js_after')
<script>

    let freq = $('#freq').val();
    let add_count = 0;
    let quarterly_exist_data = '<?php echo $quarterly_data;?>';
    let half_yearly_exist_data = '<?php echo $half_yearly_data;?>';
    let monthly_exist_data = '<?php echo $monthly_data;?>';

    /**---------------Yearly starts---------------- */
        let latest_year_record = Number('<?php echo $latest_year; ?>');
        let current_year =  Number("{{ date('Y') }}");
        let start_year = (latest_year_record == '') ? Number("{{ $entryStartYear }}") : latest_year_record;
        let end_year =  current_year + 5;
    /**---------------Ends yearly---------------- */

     /**---------------Quarter starts---------------- */
         let quarter_start_value = Number("{{ $entryStartYear }}");
         let quarter_end_value = Number("{{ date('Y') }}") + 3;
         let quarter_months = ['Jan-Mar','Apr-Jun','Jul-Sep','Oct-Dec'];
         let quarter_add_value = [];
         let quarter_state_display_value = [];
         let quarter_year_value = [];

         for(let i= quarter_start_value;i<= quarter_end_value;i++){
            let firstquarter  = `${i} / ${quarter_months[0]}`;
            let secondquarter = `${i} / ${quarter_months[1]}`;
            let thirdquarter  = `${i} / ${quarter_months[2]}`;
            let forthquarter  = `${i} / ${quarter_months[3]}`;
            quarter_add_value.push(firstquarter);
            quarter_state_display_value.push('First Quarter');
            quarter_year_value.push(`${i}`);
            quarter_add_value.push(secondquarter);
            quarter_state_display_value.push('Second Quarter');
            quarter_year_value.push(`${i}`);
            quarter_add_value.push(thirdquarter);
            quarter_state_display_value.push('Third Quarter');
            quarter_year_value.push(`${i}`);
            quarter_add_value.push(forthquarter);
            quarter_state_display_value.push('Forth Quarter');
            quarter_year_value.push(`${i}`);
         }

        if(quarterly_exist_data){
            let find_count_quat = quarter_add_value.indexOf(quarterly_exist_data);
            add_count = find_count_quat;
        }

     /**---------------Ends Quarter---------------- */

     /**---------------Half yearly starts---------------- */
         let half_year_start_value = Number("{{ $entryStartYear }}");
         let half_year_end_value = Number("{{ date('Y') }}") + 3;
         let half_year_add_value = [];
         let half_year_state_display_value = [];
         let half_year_main_value = [];

         for(let j= half_year_start_value;j<= half_year_end_value;j++){
            let firsthalf  = `Jan ${j} - Jun ${j}`;
            let secondhalf = `Jul ${j} - Dec ${j}`;
            half_year_add_value.push(firsthalf);
            half_year_state_display_value.push('First Half');
            half_year_main_value.push(`${j}`);
            half_year_add_value.push(secondhalf);
            half_year_state_display_value.push('Second Half');
            half_year_main_value.push(`${j}`);
         }

         if(half_yearly_exist_data){
            let find_count_quat_half = half_year_add_value.indexOf(half_yearly_exist_data);
            add_count = find_count_quat_half;
        }

    /**--------------- Ends Half yearly---------------- */

    /**---------------Monthly starts------------------- */
         let month_start_value = Number('<?php echo $monthly_start_year;?>');
         let month_end_value = Number("{{ $entryEndYear }}");
         let month_list = [
                            'Jan','Feb','Mar','Apr','May','Jun',
                            'Jul','Aug','Sep','Oct','Nov','Dec'
                          ];
         let month_add_value = [];
         let month_year_main_value = [];

        for(let k= month_start_value;k<= month_end_value;k++){
            for(let s =0;s<month_list.length;s++){
                let month_values  = `${k} / ${month_list[s]}`;
                month_add_value.push(month_values);
                month_year_main_value.push(k);
            }
        }

        if(monthly_exist_data){
            let find_count_quat_month = month_add_value.indexOf(monthly_exist_data);
            add_count = find_count_quat_month;
        }

    /**---------------Ends Monthly--------------------- */

    if(freq === 'Yearly') {
        if(start_year == end_year) {
                $('#add').attr('disabled', 'disabled');
            } else {
                $('#add').attr('disabled', false);
            }
    }


 /**---------------Add button starts---------------- */
    $("#add").on('click', this, function(event){
        if(freq === 'Yearly') {
            $('#db_year_disable').attr('disabled', 'disabled');
            add_count++;
            start_year++;

            let text_to_append_to_table = `<tr id="newrow">
                <td><input type="text" name="state[]" class="form-control" id="state${add_count}" style="font-size: 13px;" value="Yearly" readonly></td>
                <td><input type="text" class="form-control text-danger font-weight-bold" id="db_year" name="db_year[]" style="font-size: 13px;" value="${start_year}" readonly></td>
                <td><input type="text" name="target[]" style="font-size: 13px;" class="form-control">
                <td><input type="text" name="achieved[]" style="font-size: 13px;" class="form-control"></td>
                <td class="text-center"><button type="button" name="remove-period" class="btn btn-sm btn-light"
                data-toggle="tooltip" title="Remove" onclick="remove_tr(${add_count})">
                <i class="fa fa-fw remove-tr fa-times" id="remove${add_count}"></i></button></td>
            </tr>`;

            if(start_year == end_year) {
                $('#add').attr('disabled', 'disabled');
            } else {
                $('#add').attr('disabled', false);
            }

            $("#frequencyTable").append(text_to_append_to_table);
        }
        else if(freq === 'Quarterly'){
            $('#db_quarter_disable').attr('disabled', 'disabled');
            add_count++;

            let text_to_append_to_table = `<tr id="newrow">
                <td><input type="text" name="state[]" class="form-control" id="state${add_count}" style="font-size: 13px;" value="${quarter_state_display_value[add_count]}" readonly></td>
                <td><input type="text" class="form-control text-danger font-weight-bold" id="db_quarter" name="db_quarter[]" style="font-size: 13px;" value="${quarter_add_value[add_count]}" readonly></td>
                <td><input type="text" name="target[]" style="font-size: 13px;" class="form-control">
                <td><input type="text" name="achieved[]" style="font-size: 13px;" class="form-control"></td>
                <td class="text-center"><button type="button" name="remove-period" class="btn btn-sm btn-light"
                data-toggle="tooltip" title="Remove" onclick="remove_tr(${add_count})">
                <i class="fa fa-fw remove-tr fa-times" id="remove${add_count}"></i></button></td>
                <input type="hidden" name="quarter_year_db[]" value="${quarter_year_value[add_count]}">
            </tr>`;

            if(quarter_year_value[add_count] == quarter_end_value && quarter_state_display_value[add_count]=='Forth Quarter') {
                $('#add').attr('disabled', 'disabled');
            } else {
                $('#add').attr('disabled', false);
            }

            $("#frequencyTable").append(text_to_append_to_table);

        }
        else if(freq === 'Half yearly'){
            $('#db_half_year_disable').attr('disabled', 'disabled');
            add_count++;

            let text_to_append_to_table = `<tr id="newrow">
                <td><input type="text" name="state[]" class="form-control" id="state${add_count}" style="font-size: 13px;" value="${half_year_state_display_value[add_count]}" readonly></td>
                <td><input type="text" class="form-control text-danger font-weight-bold" id="db_half_year" name="db_half_year[]" style="font-size: 13px;" value="${half_year_add_value[add_count]}" readonly></td>
                <td><input type="text" name="target[]" style="font-size: 13px;" class="form-control">
                <td><input type="text" name="achieved[]" style="font-size: 13px;" class="form-control"></td>
                <td class="text-center"><button type="button" name="remove-period" class="btn btn-sm btn-light"
                data-toggle="tooltip" title="Remove" onclick="remove_tr(${add_count})">
                <i class="fa fa-fw remove-tr fa-times" id="remove${add_count}"></i></button></td>
                <input type="hidden" name="half_year_db[]" value="${half_year_main_value[add_count]}">
            </tr>`;

            if(half_year_main_value[add_count] == half_year_end_value && half_year_state_display_value[add_count]=='Second Half') {
                $('#add').attr('disabled', 'disabled');
            } else {
                $('#add').attr('disabled', false);
            }

            $("#frequencyTable").append(text_to_append_to_table);

        }
        else if(freq === 'Monthly'){
            $('#db_month_disable').attr('disabled', 'disabled');
            add_count++;

            let text_to_append_to_table = `<tr id="newrow">
                <td><input type="text" name="state[]" class="form-control" id="state${add_count}" style="font-size: 13px;" value="Monthly" readonly></td>
                <td><input type="text" class="form-control text-danger font-weight-bold" id="db_month" name="db_month[]" style="font-size: 13px;" value="${month_add_value[add_count]}" readonly></td>
                <td><input type="text" name="target[]" style="font-size: 13px;" class="form-control">
                <td><input type="text" name="achieved[]" style="font-size: 13px;" class="form-control"></td>
                <td class="text-center"><button type="button" name="remove-period" class="btn btn-sm btn-light"
                data-toggle="tooltip" title="Remove" onclick="remove_tr(${add_count})">
                <i class="fa fa-fw remove-tr fa-times" id="remove${add_count}"></i></button></td>
                <input type="hidden" name="month_year_db[]" value="${month_year_main_value[add_count]}">
            </tr>`;

            if(month_year_main_value[add_count] == month_end_value && month_add_value[add_count].includes('Dec')) {
                $('#add').attr('disabled', 'disabled');
            } else {
                $('#add').attr('disabled', false);
            }

            $("#frequencyTable").append(text_to_append_to_table);

        }

    });
 /**---------------Ends Add button---------------- */
    function remove_tr(index_param) {
        $('#remove' + index_param).closest('tr').remove();
        var lastRow=$('#frequencyTable tbody tr').last();
        var lastRemove=lastRow.find('.remove-tr').attr('id');
        if(freq==='Yearly'){
            add_count=lastRemove?Number(lastRemove.replace('remove','')):0;
            start_year=Number(lastRow.find('[name="db_year[]"]').last().val());
        }else if(freq==='Quarterly'){
            add_count=quarter_add_value.indexOf(lastRow.find('[name="db_quarter[]"]').last().val());
        }else if(freq==='Half yearly'){
            add_count=half_year_add_value.indexOf(lastRow.find('[name="db_half_year[]"]').last().val());
        }else if(freq==='Monthly'){
            add_count=month_add_value.indexOf(lastRow.find('[name="db_month[]"]').last().val());
        }
        $('#add').prop('disabled',false);
        if($('#frequencyTable tbody tr').length===1){
            $('#db_year_disable,#db_quarter_disable,#db_half_year_disable,#db_month_disable').prop('disabled',false);
        }
    }

    function changeYear(selectedvalue){
        start_year = selectedvalue;
        $(`#selected_year`).val(selectedvalue);
    }

    function changeQuarter(selectedquarter){
        let find_count = quarter_add_value.indexOf(selectedquarter);
        add_count = find_count;
        quartervalues = selectedquarter.split(" ");
        quartervaluesyear = quartervalues[0];
        quartervaluesmonths =quartervalues[2];
        $(`#selected_quarter_value`).val(selectedquarter);
        $(`#selected_quarter_year_db`).val(quartervaluesyear);
        if(quartervaluesmonths=='Jan-Mar'){
            $(`#state_display`).val('First Quarter');
        }
        else if(quartervaluesmonths=='Apr-Jun'){
            $(`#state_display`).val('Second Quarter');
        }
        else if(quartervaluesmonths=='Jul-Sep'){
            $(`#state_display`).val('Third Quarter');
        }
        else if(quartervaluesmonths=='Oct-Dec'){
            $(`#state_display`).val('Forth Quarter');
        }
    }

    function changeHalf(selectedhalfyear){
        let find_half_year_count = half_year_add_value.indexOf(selectedhalfyear);
        add_count = find_half_year_count;
        halfyearvalues = selectedhalfyear.split(" ");
        halfyearmonths = `${halfyearvalues[0]}-${halfyearvalues[3]}`;
        halfyearselectedyearvalue = halfyearvalues[1];
        $(`#selected_half_year_value`).val(selectedhalfyear);
        $(`#selected_half_year_db`).val(halfyearselectedyearvalue);
        if(halfyearmonths=='Jan-Jun'){
            $(`#state_display`).val('First Half');
        }
        else if(halfyearmonths=='Jul-Dec'){
            $(`#state_display`).val('Second Half');
        }
    }

    function changeMonth(selectedmonth){
        let find_month_count = month_add_value.indexOf(selectedmonth);
        add_count = find_month_count;
        monthvalues = selectedmonth.split(" ");
        monthvaluesyear = monthvalues[0];
        monthvaluesmonth =monthvalues[2];
        $(`#selected_month_value`).val(selectedmonth);
        $(`#selected_month_year_db`).val(monthvaluesyear);
    }
</script>
<script>
    function confirmquarterdelete(){
        message1 = "Are you sure you want to delete this quarter details?";
            check = confirm(message1);
            if (check == true) {
                message2 = 'This details will be deleted permanently,Press OK to continue.';
                confirm_check = confirm(message2);
                if (confirm_check == true) {
                } else {
                    return false;
                }
            } else {
                return false;
            }
    }

</script>
@endsection
