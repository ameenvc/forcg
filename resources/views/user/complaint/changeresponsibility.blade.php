<div id="responsibilityModal" class="modal fade risk-module-form record-responsibility-dialog" aria-labelledby="responsibilityModalLabel" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" onsubmit="changeResponsibility(); return false;">
            <div class="modal-header">
                <h2 class="modal-title" id="responsibilityModalLabel">Change responsibility</h2>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="alert alert-success d-none" id="success_resp" role="status">Responsibility has been changed.</div>
                <div class="alert alert-danger d-none" id="error_resp" role="alert">Could not change responsibility. Try again.</div>
                <ul class="alert alert-warning d-none" id="validation_error_resp" role="alert"></ul>
                <input type="hidden" id="complaint_id" name="complaint_id" value="{{ $data->id }}">
                <dl class="corrective-detail-facts mb-3">
                    <div><dt>Complaint ID</dt><dd>{{ $data->trackno }}</dd></div>
                    <div><dt>Complaint title</dt><dd>{{ $data->title }}</dd></div>
                    @if($categoryNames)
                        <div><dt>Complaint category</dt><dd>{{ $categoryNames }}</dd></div>
                    @endif
                </dl>
                <div class="form-group">
                    <label for="complaint-description">Complaint description</label>
                    <textarea class="form-control" id="complaint-description" rows="3" readonly>{{ trim(html_entity_decode(strip_tags($data->complaint ?? ''))) }}</textarea>
                </div>
                <div class="rf-detail-fields">
                    <div class="form-group">
                        <label for="maindept">Responsible department <span class="text-danger">*</span></label>
                        <select class="form-control" id="maindept" name="maindept" required onchange="chooseDivision(this.value)">
                            <option value="" disabled selected>Choose department</option>
                            @foreach($departments as $dep)
                                <option value="{{ $dep->id }}" {{ $data->dept == $dep->id ? 'selected' : '' }}>{{ $dep->departmentname }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="mainresp">Responsible person <span class="text-danger">*</span></label>
                        <select data-people-select class="form-control" id="mainresp" name="mainresp" required>
                            <option value="" disabled selected>Choose responsibility</option>
                            @foreach($user as $person)
                                <option value="{{ $person->email }}" {{ $data->responsibility == $person->email ? 'selected' : '' }}>{{ $person->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group d-none" id="division_col">
                        <label for="division_select">Division</label>
                        <select class="form-control" id="division_select" name="division" onchange="chooseArea(this.value)"></select>
                    </div>
                    <div class="form-group d-none" id="area_col">
                        <label for="area_select">Sub Division</label>
                        <select class="form-control" id="area_select" name="area"></select>
                    </div>
                    <div class="form-group">
                        <label for="complaint-target-date">Target date</label>
                        <input type="date" class="form-control" id="complaint-target-date" name="date" readonly value="{{ $data->tardate }}">
                    </div>
                </div>
                @foreach($rootcausedetails as $root)
                    @php
                        $inactiveDept = isset($root->department)
                            ? App\Departments::where('id', $root->department)->where('is_active', false)->first()
                            : null;
                        $fieldId = 'complaint-action-'.$root->id;
                    @endphp
                    <fieldset class="record-responsibility-action rf-detail-fields">
                        <legend>Corrective action {{ $loop->iteration }}</legend>
                        <input type="hidden" name="rid[]" value="{{ $root->id }}">
                        <div class="form-group">
                            <label for="{{ $fieldId }}-cause">Root cause</label>
                            <textarea class="form-control" id="{{ $fieldId }}-cause" rows="3" readonly>{{ $root->root_cause }}</textarea>
                        </div>
                        <div class="form-group">
                            <label for="{{ $fieldId }}-action">Corrective action</label>
                            <textarea class="form-control" id="{{ $fieldId }}-action" rows="3" readonly>{{ $root->corrective_action }}</textarea>
                        </div>
                        <div class="form-group">
                            <label for="{{ $fieldId }}-department">Responsible department <span class="text-danger">*</span></label>
                            <select class="form-control select-dept" id="{{ $fieldId }}-department" name="department[]" required>
                                <option value="" disabled selected>Choose department</option>
                                @foreach($departments as $dep)
                                    <option value="{{ $dep->id }}" {{ $root->department == $dep->id ? 'selected' : '' }}>{{ $dep->departmentname }}</option>
                                @endforeach
                                @if($inactiveDept)
                                    <option value="{{ $inactiveDept->id }}" selected>{{ $inactiveDept->departmentname }}</option>
                                @endif
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="{{ $fieldId }}-owner">Responsible person <span class="text-danger">*</span></label>
                            <select data-people-select class="form-control select-resp" id="{{ $fieldId }}-owner" name="responsibility[]" required>
                                <option value="" disabled selected>Choose responsibility</option>
                                @foreach($user as $person)
                                    <option value="{{ $person->id }}" {{ $root->responsibility == $person->id ? 'selected' : '' }}>{{ $person->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="{{ $fieldId }}-date">Target date</label>
                            <input type="date" class="form-control" id="{{ $fieldId }}-date" name="corr_tardate[]" value="{{ $root->target_date }}" readonly>
                        </div>
                    </fieldset>
                @endforeach
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary">Submit</button>
            </div>
        </form>
    </div>
</div>
<script>

    $(document).ready(function() {
        let divisionValue =  '{{ $data->division_id }}';
        let areaValue = '{{ $data->area_id }}';
        let deptValue = '{{ $data->dept }}'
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
        let divisionValue =  '{{ $data->division_id }}';
        let deptValue = '{{ $data->dept }}'
        let areaValue = '{{ $data->area_id }}';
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
        //$('#area_col').removeClass('d-none');
        let areaValue =  Number('{{ $data->area_id }}');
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
