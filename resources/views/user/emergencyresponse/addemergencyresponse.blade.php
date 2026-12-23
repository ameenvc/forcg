@extends('layouts.multiselect')
@section('record-workflow-module', 'emergency')
@section('record-workflow-title', 'Add emergency scenario')
@section('content')

<style>
   .agenda_style{
       margin:10px; 
   }
</style>
    <!-- Header -->
    <!-- END Header -->

    <!-- Page Content -->
    <div class="content">

        <!-- Horizontal -->
        <div class="block block-rounded record-intake-card">

            <div class="block-content block-content-full">
                <div class="row">
                   <div class="col-md-12">
                        <label class="col-sm-12 col-form-label text-right" style="font-size:13px;">All fields marked with <span class="text-danger">*</span> are mandatory</label>
                     </div>

                    <div class="col-lg-10">
                        <!-- Form Horizontal - Default Style -->
                        <form name="form" class="record-workflow-form risk-module-form mb-5" action="{{route('emergency.insertemergencydetails')}}" method="POST">
                            @include('user.record-workflow.form-section', ['heading' => 'Scenario and location', 'description' => 'Choose the department and location, then describe the emergency scenario.'])
                            {{csrf_field()}}

                            @if(count($errors) >0 )
                            @foreach($errors->all() as $error)
                            <div class='alert alert-warning'>
                             <a class="close" data-dismiss="alert">×</a>
                                {{ $error }}
                            </div>
                            @endforeach
                            @endif

                            @if(Session::has('msg'))
                            <div class="alert alert-danger">
                                <a class="close" data-dismiss="alert">×</a>
                                {!!Session::get('msg')!!}
                            </div>
                            @endif
                                                

                        <div class="col-lg-10">     

                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label  class="col-sm-12 col-form-label" style="font-size:13px;" for="department">Department <span class="text-danger">*</span></label>
                                    <div class="col-sm-12">
                                    @if(count($departments)>0)
                                    <select class="form-control" name="department" id="department" style="font-size: 13px;" required>
                                    <option value="">Choose a Department</option>
                                        @foreach($departments as $dept)
                                        <option value="{{$dept->id}}" {{ (string) old('department') === (string) $dept->id ? 'selected' : '' }}>{{$dept->departmentname}}</option>
                                        @endforeach
                                    </select>
                                    @endif

                                </div>
                            </div>
                            
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="locations" style="font-size:13px;">Choose Location</label>
                                <div class="col-sm-12">
                                    <select class="form-control" name="location" id="location"  style="font-size: 13px;"  data-placeholder="Select a location">
                                       <option value="">Select a location</option>
                                        @foreach($locations as $location)
                                           <option value="{{$location->id}}" {{ (string) old('location') === (string) $location->id ? 'selected' : '' }}>{{$location->name}}</option>
                                        @endforeach                                     
                                    </select>
                                </div>
                            </div>               

                            <label class="record-calibration-choice mb-3" for="schedule_all" @if($isTrial ?? false) hidden @endif>
                                <input type="checkbox" id="schedule_all" name="schedule_all" value="1" {{ old('schedule_all') && !($isTrial ?? false) ? 'checked' : '' }} @if($isTrial ?? false) disabled @endif>
                                <span><strong>Schedule all configured scenarios</strong><small>Use the same location, drill team, frequency, and dates for every scenario.</small></span>
                            </label>
                            <div id="single-scenario-fields" class="form-group" style="display:inline-block;width:95%;">
                                <label class="col-sm-12 col-form-label" for="situation" style="font-size:13px;">Emergency scenario<span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                  <?php 
                                    $m = 0; 
                                    $items_per_row = 4; 
                                  ?>
                                    @foreach($emergencies as $emergency)                       
                                    <button type="button" class="btn btn-sm btn-outline-primary"  style="margin-right:4px;margin-left:10px;margin-bottom:10px;" onclick="return getdetails('{{$emergency->id}}');">{{$emergency->name}}</button>
                                    <?php 
                                        $m++; 
                                        if($m % $items_per_row == 0){ ?><br><?php } ?>                                    
                                    @endforeach
                                </div>
                                <ul class="text-danger" id="datanotfetched" style="padding-top:5px;font-size:13px;display:none;"></ul>
                                <div class="col-sm-6" style="padding-top:15px;">
                                    <input type="text" class="form-control" id="situation_name" name="situation_name" value="{{ old('situation_name') }}" style="font-size:13px;" required placeholder="Click on any Emergency situation above"/>
                                </div>
                                <div class="col-sm-12" style="padding-top:15px;">
                                    <textarea  rows="3" class="form-control" id="description" name="description" style="font-size:13px;" required>{{ old('description') }}</textarea>
                                </div>
                                <!-- <input type="hidden" name="emergency_id" id="emergency_id" value=""/> -->
                            </div>                           

                            @include('user.record-workflow.form-section', ['heading' => 'Drill team and schedule', 'description' => 'Set the drill frequency, assign the team, and enter the next drill date.'])
                            <div class="form-group"  style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="frequency" style="font-size:13px;">Drill frequency<span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <select class="form-control" name = "frequency" id="frequency" required  style="font-size: 13px;" data-placeholder="Select a drill frequency">
                                      <option value="">Select a drill frequency</option>
                                        @foreach($frequencies as $frequency)
                                           <option value="{{$frequency}}" {{ old('frequency') === $frequency ? 'selected' : '' }}>{{$frequency}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>                    

                             <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="drillteam" style="font-size:13px;">Drill team<span class="text-danger">*</span></label>
                                <!-- <div class="col-sm-12"> -->
                                <div class="col-xs-12 col-sm-11">
                                <select data-people-select class="js-select2 form-control" name="drill_team[]" id="drill_team" required style="font-size:13px;" multiple data-placeholder="Select members of the drill team">
                                        @foreach($empdetails as $empdetail)
                                           <option value="{{$empdetail->id}}">{{$empdetail->emp_name}}</option>
                                        @endforeach
                                        <!-- <option value="other">Others</option> -->
                                    </select>
                                </div>
                            </div>

                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="last_drill" style="font-size:13px;">Last drill date</label>
                                <div class="col-sm-12">
                                    <input type="date" style="font-size:13px;" class="form-control" id="last_drill" name="last_drill" data-week-start="1" data-autoclose="true" data-today-highlight="true" data-date-format="dd/mm/yy" placeholder="dd/mm/yy" value="{{ old('last_drill') }}">
                                </div>
                            </div>
                            
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="date" style="font-size:13px;">Next drill date<span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <input type="date" style="font-size:13px;" class="form-control" id="next_drill" name="next_drill" data-week-start="1" data-autoclose="true" data-today-highlight="true" data-date-format="dd/mm/yy" placeholder="dd/mm/yy" value="{{ old('next_drill') }}" required>
                                </div>
                            </div>      
                       
                          <div class="record-intake-actions">
                            <button type="submit" for="submit" class="btn btn-primary">Schedule</button>
                          </div>
                        </div> 
                        </form>
                        <!-- END Form Horizontal - Default Style -->

                    </div>
                </div>
            </div>
        </div>
        <!-- END Horizontal -->
@include('user.emergencyresponse.header_options')      
<script>
        let CSRF_TOKEN = "";
                window.onload = function() {
                    CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
                }

        function getdetails(id)
        { 
            $.ajax({
                    data: {
                            "data_id": id,
                            _token: CSRF_TOKEN
                        }          
                    , url: "{{ route('emergency.displayemergencysituationsajax')}}"
                    , type: "POST"
                    , success:function(response) {
                        if(response.status == 200)
                         {
                            document.getElementById('situation_name').value=response.situation_name;
                            document.getElementById('description').value=response.description;
                            document.getElementById('emergency_id').value=response.emergency_id;                                
                         }
                        
                        }
                    ,error: function(err) {
                             if (err.status === 422) {
                                var error_text='';                               
                                $.each(err.responseJSON.errors, function(i) {
                                $.each(err.responseJSON.errors[i], function(key, val) {
                                    error_text += '<li style="font-size:12px;">' + val + '</li>';
                              });
                            });                               
                                $('#datanotfetched').html(error_text);
                                $('#datanotfetched').css('display', 'block');
                            }            
                        }

                    });
        }       
    </script>
  



<script>
    (() => {
        const scheduleAll = document.getElementById('schedule_all');
        const singleScenario = document.getElementById('single-scenario-fields');
        function updateScheduleMode() {
            singleScenario.hidden = scheduleAll.checked;
            singleScenario.querySelectorAll('input, textarea, button').forEach(control => {
                control.disabled = scheduleAll.checked;
            });
        }
        scheduleAll.addEventListener('change', updateScheduleMode);
        updateScheduleMode();
    })();
</script>
@endsection