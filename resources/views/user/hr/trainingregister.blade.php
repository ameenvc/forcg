@extends('pages.datatables')
@section('content')
<div class="content hr-workspace risk-module-page" data-hr-register>
    @include('user.hr.shared.header',['hrTitle'=>'Training schedule','hrSection'=>'training','hrAction'=>['/user/hr/addtraining','Schedule training']])
    <div class="hr-summary" aria-label="Training status">
        @foreach($trainingStates as $state=>$count)<button type="button" data-hr-state="{{ $state === 'All sessions' ? '' : $state }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $state }} <strong>{{ $count }}</strong></button>@endforeach
    </div>
    <section class="hr-panel">
        @include('user.hr.shared.tools',['searchLabel'=>'Search training, trainer or participant','filters'=>$data1->pluck('inhouse_outside')->filter()->unique()->sort(),'filterLabel'=>'All delivery types','filterColumn'=>2])
        <div class="table-responsive">
            <table class="table risk-module-table hr-table" data-hr-table data-hr-state-column="5">
                <thead><tr><th>Training title</th><th>Type</th><th>Delivery</th><th>Trainer</th><th>Training date</th><th>Status</th><th data-hr-action>Actions</th></tr></thead>
                <tbody>
                @foreach($data1 as $training)
                    @php($people = $participants->get($training->id))
                    <tr>
                        <td data-search="{{ $training->training_title }} {{ $people->pluck('name')->implode(' ') }}"><button type="button" class="hr-text-button" data-hr-view="hr-training-{{ $training->id }}">{{ $training->training_title }}</button><small class="d-block">{{ $people->count() }} {{ \Illuminate\Support\Str::plural('participant',$people->count()) }}</small></td>
                        <td>{{ $training->training_type ?: '—' }}</td><td>{{ $training->inhouse_outside ?: '—' }}</td><td>{{ $training->training_provider ?: '—' }}</td>
                        <td data-order="{{ $training->periods }}">{{ \App\Helpers\SafetyDisplay::date($training->periods) }}</td>
                        <td data-search="{{ $training->hr_state }}"><span class="status {{ ['Evaluated'=>'status-success','Awaiting evaluation'=>'status-warning','Scheduled'=>'status-blue','Date missing'=>'status-secondary'][$training->hr_state] }}">{{ $training->hr_state }}</span>@if($training->hr_state === 'Evaluated')<small class="d-block">{{ round((float)$training->status, 1) }}%</small>@endif</td>
                        <td class="hr-actions"><button type="button" class="btn register-view-button" data-hr-view="hr-training-{{ $training->id }}" aria-label="View training details"><i class="far fa-eye" aria-hidden="true"></i></button>
                            <div class="dropdown"><button type="button" class="btn register-view-button" data-toggle="dropdown" data-boundary="viewport" data-display="static" aria-label="Training actions"><i class="fa fa-ellipsis-v" aria-hidden="true"></i></button>
                                <div class="dropdown-menu dropdown-menu-right">
                                    <a class="dropdown-item" href="{{ url('/user/hr/edittraining?val='.$training->id) }}">Edit training</a>
                                    <a class="dropdown-item" href="{{ url('/user/hr/evaluate?val='.$training->id) }}">{{ $training->hr_state === 'Evaluated' ? 'Re-evaluate training' : 'Evaluate training' }}</a>
                                    @if($canManage)
                                        <a class="dropdown-item" href="{{ url('/user/hr/updatestatus?val='.$training->id) }}">Update score manually</a>
                                        <form method="POST" action="{{ route('deletetraining') }}" data-hr-delete>@csrf @method('DELETE')<input type="hidden" name="val" value="{{ $training->id }}"><button class="dropdown-item text-danger" type="submit">Delete training</button></form>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @foreach($data1 as $training)
        <template id="hr-training-{{ $training->id }}" data-title="{{ $training->training_title }}">
            <dl class="hr-facts">
                @foreach(['training_provider'=>'Trainer','training_agency'=>'Agency','training_duration'=>'Duration','benefits'=>'Expected benefits','evaluated_at'=>'Evaluated on'] as $field=>$label)
                    <div><dt>{{ $label }}</dt><dd>{{ $training->{$field} ?: '—' }}</dd></div>
                @endforeach
            </dl>
            <h3>Participants</h3>
            @forelse($participants->get($training->id) as $person)
                <div class="hr-person-row"><strong>{{ $person['name'] }}</strong><span>{{ $person['number'] }}</span><span>{{ $person['position'] }}</span><span>{{ $person['department'] }}</span></div>
            @empty<p class="text-muted">No participants recorded.</p>@endforelse
        </template>
    @endforeach
    @include('user.hr.shared.quick-view')
</div>
@endsection
