@extends(request()->boolean('_dialog') ? 'layouts.module-dialog' : 'layouts.multiselect')
@section('record-workflow-module', 'corrective')
@section('record-workflow-title', 'Change responsibility')
@section('content')
    <!-- Page Content -->
    <div class="content">
        <!-- Horizontal -->
        <div class="block block-rounded record-intake-card">

            <div class="block-content block-content-full">
                <div class="row">
                    <div class="col-lg-12">
                        <!-- Form Horizontal - Default Style -->
                        <form class="record-workflow-form risk-module-form record-responsibility-form" enctype="multipart/form-data" action="{{url('/user/corrective/submitresp')}}" method="post" files="true">
                            @if(request()->boolean('_dialog'))
                                <input type="hidden" name="_dialog" value="1">
                            @endif
                            {{csrf_field()}}

                            @if(count($data)>0)
                            @foreach($data as $dat)
                @php
                    $category = App\Categories::find($dat->category);
                    $categoryName = in_array($dat->category, ['Legal Requirement', 'Management Review', 'Incident Investigation'], true)
                        ? $dat->category
                        : ($dat->cat->categoryname ?? '');
                    $typeName = in_array($dat->type, ['', '-', null], true) ? $dat->type : ($dat->typ->name ?? '');
                @endphp
                <input type="hidden" name="id" value="{{ $dat->id }}">
                @if(Session::has('msg'))
                    <div class="alert alert-primary">
                        <a class="close" data-dismiss="alert">×</a>
                        {!! Session::get('msg') !!}
                    </div>
                @endif
                <section class="rf-editor-section" aria-label="Issue details">
                    <div class="rf-detail-fields">
                        <div class="form-group">
                            <label for="category">Category</label>
                            <input type="text" class="form-control" id="category" name="category" value="{{ $categoryName }}" readonly>
                        </div>
                        <div class="form-group">
                            <label for="name">Issue ID</label>
                            <input type="text" class="form-control" id="name" name="name" value="{{ $dat->issueid }}" readonly>
                        </div>
                        <div class="form-group">
                            <label for="title">Title</label>
                            <input type="text" class="form-control" id="title" name="title" value="{{ $dat->title }}" readonly>
                        </div>
                        <div class="form-group">
                            <label for="type">Type</label>
                            <input type="text" class="form-control" id="type" name="type" value="{{ $typeName }}" readonly>
                        </div>
                        @if($category && $category->enable_source)
                            <div class="form-group rf-wide">
                                <label for="source">Source</label>
                                <input type="text" class="form-control" id="source" name="source" value="{{ $dat->source }}">
                            </div>
                        @endif
                    </div>
                </section>
                <section class="rf-editor-section">
                    <div class="rf-section-heading">
                        <h2>Correction assignment</h2>
                    </div>
                    <div class="rf-detail-fields">
                        <div class="form-group rf-wide">
                            <label for="correction-text">Correction</label>
                            <textarea id="correction-text" rows="3" class="form-control" name="correction" readonly>{{ $dat->correction }}</textarea>
                        </div>
                        <div class="form-group">
                            <label for="correction-department">Department <span class="text-danger">*</span></label>
                            <select id="correction-department" class="form-control" name="correction_department" required onchange="chooseDivision($(this).val())">
                                <option value="" disabled>Choose Department</option>
                                @foreach($departments as $item)
                                    <option value="{{ $item->id }}" {{ $dat->correction_department == $item->id ? 'selected' : '' }}>{{ $item->departmentname }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group d-none" id="division_col">
                            <label for="division_select">Division</label>
                            <select class="form-control" id="division_select" name="division" onchange="chooseArea($(this).val())"></select>
                        </div>
                        <div class="form-group d-none" id="area_col">
                            <label for="area_select">Sub Division</label>
                            <select class="form-control" id="area_select" name="area"></select>
                        </div>
                        <div class="form-group">
                            <label for="correction-responsibility">Responsibility <span class="text-danger">*</span></label>
                            @php
                                $correctionResponsibilities = explode(',', (string) $dat->correction_responsibility);
                            @endphp
                            <select data-people-select id="correction-responsibility" class="form-control js-select2" name="correction_responsibility[]" placeholder="Choose Responsibility" required multiple>
                                @foreach($user as $item)
                                    <option value="{{ $item->email }}" {{ in_array($item->email, $correctionResponsibilities) ? 'selected' : '' }}>{{ $item->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="target_date{{ $dat->id }}">Target date</label>
                            <input type="date" id="target_date{{ $dat->id }}" value="{{ $dat->correction_target_date }}" name="correction_target_date" class="form-control" data-week-start="1" data-autoclose="true" data-today-highlight="true" placeholder="dd/mm/yy" data-date-format="dd/mm/yy" readonly>
                        </div>
                    </div>
                    <input type="hidden" name="correction_status" id="cor_status_val{{ $dat->id }}" value="{{ $dat->correction_status }}">
                </section>
                @php
                    $target_date = explode(',', (string) $dat->target_date);
                    $rootcause = explode('$', $dat->rootcause);
                    $cnt = count($rootcause) + 1;
                    $correctiveaction = explode('$', $dat->correctiveaction);
                    $responsibility = explode(',', $dat->responsibility);
                    $department = explode(',', $dat->department);
                    $percent_status = explode(',', $dat->percent_status);
                    $count = 1;
                @endphp
                 @if($dat->is_req_rc_analysis_management_review=="yes" && !in_array($dat->processstage,['Awaiting actions','rejected','Entry Under Review','Correction Proposed- RC Awaiting']))
                <section class="rf-editor-section">
                    <div class="rf-section-heading"><h2>Corrective actions</h2></div>
                    <div class="table-responsive record-form-table">

                        <table class="table table-bordered table-striped table-vcenter" id="root_cause_table{{ $dat->id }}">
                            <thead class="bg-white">
                                <tr>
                                    <th class="text-center titleheading">S #</th>
                                    <th class="text-center titleheading" style="width:420px;">Root Cause</th>
                                    <th class="text-center titleheading" style="width:420px;">Corrective Action</th>
                                    <th class="text-center titleheading" style="width:270px;">Responsibility</th>
                                    <th class="text-center titleheading">Target Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rootcause as $item)
                                <tr id="tr{{ $dat->id }}{{ $count }}">
                                    @php
                                    $dept = isset($department[$count - 1]) ? App\Departments::where('id', $department[$count - 1])->value('departmentname') : '';
                                    $resp = isset($responsibility[$count - 1]) ?App\User::where('email', $responsibility[$count - 1])->value('name') : '';
                                    @endphp
                                    <td class="td-class" id="first_td{{ $dat->id }}{{ $count }}">{{ $count }}</td>
                                    <td class="td-class"><textarea class="form-control" cols="70" name="rootcause[]" id="rootcause{{ $count - 1}}{{ $dat->id }}" rows="5" style="font-size:13px;" readonly>{{ isset($rootcause[$count - 1]) ? $rootcause[$count - 1] : '' }}</textarea></td>
                                    <td class="td-class"><textarea class="form-control" cols="70" name="correctiveaction[]" id="correctiveaction{{ $count - 1 }}{{ $dat->id }}" rows="5" style="font-size:13px;" readonly>{{ isset($correctiveaction[$count - 1] ) ? $correctiveaction[$count - 1] : ''}}</textarea></td>
                                    <td class="td-class">
                                        <select class="form-control" name="department[]" style="font-size:13px;" required="true" placeholder="Choose Department">
                                            <option value="0" disabled selected ="font-size:13px;">Choose Department</option>
                                             <!-- Include active departments -->
                                                @if (count($departments) > 0)
                                                    @foreach ($departments as $dep)
                                                        <option value="{{ $dep->id }}" style="font-size:13px;" 
                                                            {{ isset($department[$count - 1]) && intval($department[$count - 1]) === $dep->id ? 'selected' : '' }}>
                                                            {{ $dep->departmentname }}
                                                        </option>
                                                    @endforeach
                                                @endif
                                                <!-- Include inactive department if already selected -->
                                                @if (isset($department[$count - 1]))
                                                    @php
                                                        $inactiveDept = App\Departments::where('id', $department[$count - 1])
                                                            ->where('is_active', false)
                                                            ->first();
                                                    @endphp
                                                    @if ($inactiveDept)
                                                        <option value="{{ $inactiveDept->id }}" style="font-size:13px;" selected>
                                                            {{ $inactiveDept->departmentname }}
                                                        </option>
                                                    @endif
                                                @endif
                                        </select>
                                        <select data-people-select class="form-control mt-2" name="responsibility[]" style="font-size:13px;" required="true" placeholder="Choose Responsibility">
                                            <option value="0" disabled selected style="font-size:13px;">Choose Responsibile Person</option>
                                            @if(count($user)> 0 )
                                            @foreach($user as $item)
                                            <option value="{{$item->email}}" style="font-size:13px;" {{ isset($responsibility[$count - 1]) && $responsibility[$count - 1] == $item->email ? 'selected' : '' }}>{{ $item->name }}</option><br>
                                            @endforeach
                                            @endif
                                        </select>

                                    </td>

                                    <td class="td-class">
                                        <input type="date" id="target_date{{ $count - 1}}{{ $dat->id }}" class="form-control" style="font-size:13px;" data-week-start="1" data-autoclose="true" data-today-highlight="true" placeholder="dd/mm/yy" data-date-format="dd/mm/yy" value="{{ isset($target_date[$count - 1]) ? $target_date[$count - 1] : ''}}" name="target_date[]" readonly />
                                    </td>


                                </tr>
                                @php
                                $count++;
                                @endphp
                                @endforeach
                                <input type="hidden" name="percent_status" id="percent_status" value="{{ $dat->percent_status }}" />
                            </tbody>
                        </table>
                    </div>
                </section>
                @endif

                <div class="record-intake-actions">
                    <button type="submit" class="btn btn-primary" onclick="return confirm('Do you want to proceed ? ')">Submit</button>
                </div>
                @endforeach
                @endif
                </form>
                <!-- END Form Horizontal - Default Style -->

            </div>
        </div>
    </div>
    </div>
    <!-- END Horizontal -->

    <!-- Apps Modal -->
    <!-- Opens from the modal toggle button in the header -->
    <div class="modal fade" id="one-modal-apps" tabindex="-1" role="dialog" aria-labelledby="one-modal-apps" aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content">
                <div class="block block-rounded block-themed block-transparent mb-0">
                    <div class="block-header bg-primary-dark">
                        <h3 class="block-title">Options</h3>
                        <div class="block-options">
                            <button type="button" class="btn-block-option" data-dismiss="modal" aria-label="Close">
                                <i class="si si-close"></i>
                            </button>
                        </div>
                    </div>
                    <div class="block-content block-content-full">
                        <div class="row gutters-tiny">
                            <div class="col-6">
                                <!-- Products -->
                                <a class="block block-rounded block-link-shadow bg-body" href="/user/corrective/corrissues">
                                    <div class="block-content text-center" style="height:130px">
                                        <i class="far fa-list-alt fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            Register
                                        </p>
                                    </div>
                                </a>
                                <!-- END Products -->
                            </div>
                            <div class="col-6">
                                <!-- Sales -->
                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/corrective/closedissue">
                                    <div class="block-content text-center" style="height:130px">
                                        <i class="fas fa-check-square fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            Closed Issues
                                        </p>
                                    </div>
                                </a>
                                <!-- END Sales -->
                            </div>
                            <div class="col-6">
                                <!-- Sales -->
                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/corrective/openissue">
                                    <div class="block-content text-center" style="height:130px">
                                        <i class="fas fa-clone fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            My Open Issues
                                        </p>
                                    </div>
                                </a>
                                <!-- END Sales -->
                            </div>
                            <div class="col-6">

                                <a class="block block-rounded block-link-shadow bg-body mb-0" href='/user/corrective/analysis' style="margin-top:6px">
                                    <div class="block-content text-center" style="height:130px">
                                        <i class="fas fa-chart-bar fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            Analysis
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


<script type="text/javascript">
    $(document).ready(function() {
        $('#sel').select2({});
        $('#sel_freq').select2({});
    });
    let CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
    $(document).ready(function() { 
        let divisionValue =  '{{ $dat->division_id }}';   
        let areaValue = '{{ $dat->area_id }}';
        let deptValue = '{{ $dat->correction_department }}'
        $('#division_col').addClass('d-none');
        $('#area_col').addClass('d-none');
        if(typeof divisionValue !== 'undefined' && divisionValue != 0){
            chooseDivision(deptValue);    
        }       
    });
    
    function chooseDivision(id) { 
        $('#division_select').val("");
        $('#area_select').val("");   
        $('#area_col').addClass('d-none');
        let divisionselectElement = $('#division_select');
        divisionselectElement.empty(); 
        divisionselectElement.append(`<option value="">Choose Divisions</option>`);      
        let divisionValue =  '{{ $dat->division_id }}';  
        let deptValue = '{{ $dat->correction_department }}' 
        let areaValue = '{{ $dat->area_id }}';
        if(id==deptValue){
            if (typeof areaValue !== 'undefined' && areaValue != 0) {                                        
                chooseArea(divisionValue);                                                 
            }
        }           
        $.ajax({
            data: {
                    "depts_id_value": id
                    , _token: CSRF_TOKEN
                }          
            , url: "{{ route('admin.selectdivisiondetails')}}"
            , type: "POST"
            , success:function(response) {
                if(response.status == 200){
                    let divisiondatalist = response.divisions;    
                        if(divisiondatalist.length>0){ 
                            $('#division_col').removeClass('d-none');
                            $.each(divisiondatalist, function (index, option) {
                                divisionselectElement.append(
                                    $('<option>', { value: option.id, text: option.name })
                                );
                            }); 
                            if(id==deptValue){                                     
                                if (typeof divisionValue !== 'undefined' && divisionValue != 0) {                                        
                                    divisionselectElement.val(divisionValue);                                                
                                }
                            }
                        }else{
                            $('#division_col').addClass('d-none');
                        }                        
                            
                }
            },
            error: function(xhr, status, error) {
                    console.error('Error fetching divisions:', error);
                    alert('Failed to fetch division details. Please try again.');
            }
        });
    }

    function chooseArea(divid){
        let subdivisionselectElement = $('#area_select');
        subdivisionselectElement.empty(); 
        subdivisionselectElement.append(`<option value="">Choose Sub Division</option>`);  
        $('#area_select').val("");
        let areaValue =  Number('{{ $dat->area_id }}');
        $.ajax({
            data: {
                    "division_id_value": divid
                    , _token: CSRF_TOKEN
                }          
            , url: "{{ route('admin.selectsubdivisiondetails')}}"
            , type: "POST"
            , success:function(response) {
                if(response.status == 200){
                    let subdivisiondatalist = response.subdivisions;    
                        if(subdivisiondatalist.length>0){ 
                            $('#area_col').removeClass('d-none');
                            $.each(subdivisiondatalist, function (index, option) {
                                subdivisionselectElement.append(
                                    $('<option>', { value: option.id, text: option.name })
                                );
                            });                                      
                            if (typeof areaValue !== 'undefined' && areaValue != 0) {                                        
                                subdivisionselectElement.val(areaValue);                                               
                            }
                        }else{
                            $('#area_col').addClass('d-none');
                        }                                                       
                }
            },
            error: function(xhr, status, error) {
                    console.error('Error fetching divisions:', error);
                    alert('Failed to fetch division details. Please try again.');
            }
        });
    }
</script>
@endsection
