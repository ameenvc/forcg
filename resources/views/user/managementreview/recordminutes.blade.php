@extends('layouts.backend')
@section('content')
@component('user.managementreview.frame', ['reviewTitle' => 'Meeting minutes', 'reviewIcon' => 'fa-clipboard-list', 'reviewBack' => route('management.meetings')])

@if(session('management_review_message'))
    <p class="alert alert-success" role="status">{{ session('management_review_message') }}</p>
@endif
@if($errors->has('topic_kind') || $errors->has('topic_id') || $errors->has('reviewer_id'))
    <p class="alert alert-danger" role="alert">{{ $errors->first('reviewer_id') ?: ($errors->first('topic_id') ?: $errors->first('topic_kind')) }}</p>
@endif
<section class="management-review-card mb-3" aria-labelledby="meeting-summary-title">
    <h2 id="meeting-summary-title"><i class="fa fa-calendar-alt" aria-hidden="true"></i>Meeting details</h2>
    <dl class="management-review-meeting-facts">
        <div><dt>Date</dt><dd>{{ \Carbon\Carbon::parse($data->date)->format('d M Y') }}</dd></div>
        <div><dt>Time</dt><dd>{{ $data->time }}</dd></div>
        <div><dt>Location</dt><dd>{{ (is_numeric($data->location) ? optional($data->managementLocation)->name : $data->location) ?: 'Not recorded' }}</dd></div>
        <div><dt>Agenda types</dt><dd>{{ $agendaTypeNames ?: 'Not recorded' }}</dd></div>
        <div><dt>Status</dt><dd>@include('shared.tables.workflow-status', ['workflowStatus' => $data->status])</dd></div>
    </dl>
</section>

<section class="management-review-card mb-3" aria-labelledby="minutes-agenda-title" data-review-table>
    <h2 id="minutes-agenda-title"><i class="fa fa-list-ul" aria-hidden="true"></i>Standing agenda and notes</h2>
    @if($agendapoints->isNotEmpty())
        @include('user.managementreview.table-filters', [
            'filterPlaceholder' => 'Search agenda topics…',
            'filterOptions' => ['recorded' => 'Notes recorded', 'missing' => 'No notes recorded'],
        ])
        @php
            $topicNotes = $notes->groupBy('agenda_list_id');
        @endphp
        <div class="management-review-table table-responsive" role="region" aria-label="Standing agenda table" tabindex="0">
            <table class="table table-vcenter risk-module-table mb-0">
                <thead><tr><th scope="col">No.</th><th scope="col">Agenda topic</th><th scope="col">Notes</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                    @foreach($agendapoints as $point)
                        @php
                            $noteCount = $topicNotes->get($point->id, collect())->count();
                        @endphp
                        <tr id="standing-agenda-{{ $point->id }}" data-review-row="{{ $noteCount ? 'recorded' : 'missing' }}">
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                {{ $point->points }}
                                @include('user.managementreview.agenda-review-controls', ['topicKind' => 'standing', 'topicId' => $point->id, 'topicTitle' => $point->points])
                            </td>
                            <td>{{ $noteCount ? trans_choice(':count note|:count notes', $noteCount) : 'No notes' }}</td>
                            <td>
                                <div class="management-review-note-actions">
                                    @if($data->status === 'Scheduled' && $canManageConclusions)
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#addminuteModal"
                                        onclick="agendadisplay(this.dataset.topic); agendaidvalue(this.dataset.ids)"
                                        data-topic="{{ $point->points }}" data-ids="{{ $data->id }},{{ $point->id }}">Add note</button>
                                    @endif
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#viewminuteModal"
                                        onclick="viewnotes(this.dataset.ids)" data-ids="{{ $data->id }},{{ $point->id }}">View notes</button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="management-review-empty mt-2" data-review-no-match hidden>No agenda topics match these filters.</p>
    @else
        <p class="management-review-empty">This meeting has no standing agenda topics.</p>
    @endif
</section>

@include('user.managementreview.decisions')
@include('user.managementreview.iso-conclusions')
@if($data->status === 'Scheduled' && $canManageConclusions)
    <section class="management-review-card mb-3" id="review-closeout" aria-labelledby="review-closeout-title">
        <h2 id="review-closeout-title">Meeting closeout</h2>
        @if($errors->any())
            <ul class="alert alert-danger">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        @endif
        @if($closeoutGaps)
            <ul class="mb-0">@foreach($closeoutGaps as $gap)<li>{{ $gap }}</li>@endforeach</ul>
        @else
            <form method="post" action="{{ route('management.meetingcompleted', $data->id) }}">
                @csrf
                <label for="review-attendance">Actual attendance, including management participants</label>
                <textarea class="form-control mb-2" rows="3" id="review-attendance" name="attendance" maxlength="4000" required>{{ old('attendance') }}</textarea>
                <label class="d-block"><input type="checkbox" name="signoff" value="1" required> I approve these minutes and the recorded decisions.</label>
                <button class="btn btn-sm btn-primary" type="submit">Approve minutes and complete meeting</button>
            </form>
        @endif
    </section>
@endif

@if($data->brief_snapshot)
    <div class="mb-3">
        <details class="block block-rounded p-3 mb-0" id="saved-review-snapshot" open>
            <summary class="font-w600">Review brief saved at completion</summary>
            <p class="text-muted mt-2">{{ \Carbon\Carbon::parse($data->brief_snapshot['captured_at'])->format('d M Y H:i') }} · Riyadh time</p>
            @if(!empty($data->brief_snapshot['approved_by']))
                <p><strong>Approved by</strong> {{ $data->brief_snapshot['approved_by'] }}</p>
                <p><strong>Actual attendance</strong><br>{{ $data->brief_snapshot['attendance'] }}</p>
            @endif
            @if(!empty($data->brief_snapshot['agenda_topics']))
                @php
                    $savedNotes = collect($data->brief_snapshot['minutes'] ?? [])->groupBy('agenda_list_id');
                @endphp
                @foreach($data->brief_snapshot['agenda_topics'] as $topic)
                    <p><strong>{{ $topic['points'] }}</strong></p>
                    @foreach($savedNotes->get($topic['id'], []) as $note)
                        <p>{{ $note['minute_notes'] }}</p>
                    @endforeach
                @endforeach
            @elseif(!empty($data->brief_snapshot['agenda']))
                <ul>
                    @foreach($data->brief_snapshot['agenda'] as $point)
                        <li>{{ $point }}</li>
                    @endforeach
                </ul>
            @endif
            @foreach($data->brief_snapshot['decisions'] ?? [] as $decision)
                <p><strong>{{ $decision['title'] }}</strong>@if(($decision['disposition'] ?? null) === 'deferred') · Deferred @endif<br>{{ $decision['decision'] ?: 'No decision recorded.' }}</p>
            @endforeach
            @foreach($data->brief_snapshot['iso_conclusions'] ?? [] as $conclusion)
                <h3>{{ $conclusion['standard'] }} · {{ $conclusion['edition'] }}</h3>
                <dl>
                    @foreach(['suitability' => 'Suitability', 'adequacy' => 'Adequacy', 'effectiveness' => 'Effectiveness', 'changes' => 'Approved changes and improvements', 'resources' => 'Approved resources'] as $field => $label)
                        @if(!empty($conclusion[$field]))<dt>{{ $label }}</dt><dd>{{ $conclusion[$field] }}</dd>@endif
                    @endforeach
                </dl>
            @endforeach
            @if(!empty($data->brief_snapshot['review_inputs']))
                <h3>Live source counts captured at closeout</h3>
                <ul>
                    @foreach($data->brief_snapshot['review_inputs'] as $input)
                        @if(isset($decisionSourceLinks[$input['source']]))
                            <li>{{ $input['label'] }} · {{ $input['count'] }} · <a href="{{ $decisionSourceLinks[$input['source']] }}">View current source</a></li>
                        @endif
                    @endforeach
                </ul>
            @endif
            @include('user.managementreview.brief-actions', ['actions' => $data->brief_snapshot['actions']])
        </details>
    </div>
@endif

    <!-- add minutes starts-->
    <div class="modal fade" id="addminuteModal" tabindex="-1" role="dialog" aria-labelledby="addminuteLabel" aria-hidden="true">
         <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h6 class="modal-title" id="addminuteLabel"></h6>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <form id="add_minutes_notes" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="alert alert-success" id="successBtntitle" style="display:none">
                            Notes Added Successfully
                        </div>

                        <div class="alert alert-danger" id="dangerValidationtitle" style="display:none">
                            Some server errors happened, we are trying to fix them soon
                        </div>         
                             
                    <div class="block block-rounded">               
                        <div class="block-content block-content-full">
                            <div class="form-group">
                               <textarea class="js-summernote" id="add_minutes" name="add_minutes" required>
                                  <p id="displaynotesinside">

                                  </p>
                               </textarea>
                            </div>
                        </div>
                    </div>
                      <input type="hidden" name="agendalistid" id="agendalistid" value=""/>
                      <input type="hidden" name="scheduleid" id="scheduleid" value="{{$data->id}}"/>
                    </div>
                    
                
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal" style="font-size:12px">Close</button>
                        <button type="submit" class="btn btn-primary" style="font-size:12px">Save Note</button>
                    </div>
                </form>
                </div>
            </div>
        </div>

<!-- add minutes  ends-->

 <!-- view minutes starts-->
 <div class="modal fade" id="viewminuteModal" tabindex="-1" role="dialog" aria-labelledby="viewminuteLabel" aria-hidden="true">
         <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h6 class="modal-title" id="viewminuteLabel">View Minutes</h6>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <div class="modal-body">
                                <div class="form-group"  style="border:1px solid #f1f1f1;">
                                     <div id="shownotes"></div> 
                                </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal" style="font-size:12px">Close</button>
                    </div>
                   
                </div>
            </div>
        </div>

<!-- view minutes  ends-->
<!-- view minutes  ends-->
@include('user.managementreview.header_options')      


<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>

<script>
  
  let CSRF_TOKEN = "";
        window.onload = function() {
            CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
        }

function agendadisplay(details)
{
    document.getElementById('addminuteLabel').textContent = details;
}

function agendaidvalue(bothids)
{
    //document.getElementById('agendalistid').value=id;
        var allids = bothids;
        var id_array = allids.split(',');
        var schedule_id = id_array[0];
        var agenda_list_id = id_array[1];
        document.getElementById('agendalistid').value=agenda_list_id;

        $.ajax({
                    data: {
                            "schedule_id": schedule_id,
                            "agenda_list_id":agenda_list_id,
                            _token: CSRF_TOKEN
                        }          
                    , url: "{{ route('management.displayminutenotesajax')}}"
                    , type: "POST"
                    , success:function(response) {
                        //console.log(response.data)
                        if(response.status == 200)
                                {
                                    var noteslist = response.data;        
                                    var noteshtmldatas='';
                                    if(noteslist.length>0)
                                     { 
                                        for(let i=0;i<noteslist.length;i++)
                                          {  
                                            noteshtmldatas+='<div>'+noteslist[i]['minute_notes']+'</div>';
                                                            
                                          }
                                     }
                                    else
                                    {
                                        noteshtmldatas+='<div></div>';
                                    }                                   
                                    $('#displaynotesinside').html(noteshtmldatas); 
                                
                                }
                        
                        }

                    });

}

    $(document).on('submit','#add_minutes_notes',function(e){
    e.preventDefault();

    var agendalistid = $('#agendalistid').val();
    var scheduleid = $('#scheduleid').val();
    var add_minutes = $('#add_minutes').val(); 
      
    $.ajax({
              data: {
                   "agendalistid_value" : agendalistid,
                   "scheduleid_value" : scheduleid,
                   "add_minutes_value": add_minutes
                   , _token: CSRF_TOKEN
              }
            , url: "{{ route('management.addminutesajax')}}"
            , type: "POST"
            , success: function(response) {
                //console.log(response.data);
                if(response.status == 200)
                {
                    $('#successBtntitle').css('display', 'block');
                    setTimeout(function() 
                        {
                           window.location.reload();
                        }, 1000);
                }
                else if(response.status == 500)
                {
                    $('#dangerValidationtitle').css('display', 'block');
                    setTimeout(function() 
                        {
                           window.location.reload();
                        }, 1000);
                }                
            }          
        });
    });


function viewnotes(ids)
{
        var allids = ids;
        var id_array = allids.split(',');
        var schedule_id = id_array[0];
        var agenda_list_id = id_array[1];
         
        $.ajax({
                    data: {
                            "schedule_id": schedule_id,
                            "agenda_list_id":agenda_list_id,
                            _token: CSRF_TOKEN
                        }          
                    , url: "{{ route('management.getminutenotesajax')}}"
                    , type: "POST"
                    , success:function(response) {
                        console.log(response.data)
                        if(response.status == 200)
                                {
                                    var noteslist = response.data;        
                                    var noteshtmldatas='';
                                    if(noteslist.length>0)
                                     { 
                                        for(let i=0;i<noteslist.length;i++)
                                          {  
                                            noteshtmldatas+='<div class="col-12" style="margin-top:5px;">'+noteslist[i]['minute_notes']+'</div>';
                                          }
                                     }
                                    else
                                    {
                                        noteshtmldatas+='<div class="col-12 text-danger" style="font-size:12px;">No Minutes Added</div>';
                                    }                                
                                    $('#shownotes').html(noteshtmldatas); 
                                
                                }
                        
                        }

                    });
}
</script>

@endcomponent
@endsection
