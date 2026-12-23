@extends('pages.datatables')
@section('content')
<div class="content hr-workspace risk-module-page" data-hr-register>
    @include('user.hr.shared.header',['hrTitle'=>'Job descriptions','hrSection'=>'jobs','hrAction'=>['/user/hr/addjob','Add job description']])
    <section class="hr-panel">
        @include('user.hr.shared.tools',['searchLabel'=>'Search job titles, codes or departments','filters'=>$data->map(function ($job) { return optional($job->department)->departmentname; })->filter()->unique()->sort(),'filterLabel'=>'All departments','filterColumn'=>2])
        <div class="table-responsive">
            <table class="table risk-module-table hr-table" data-hr-table>
                <thead><tr><th>Job code</th><th>Position title</th><th>Department</th><th>Reports to</th><th>Prepared / revised</th><th data-hr-action>Actions</th></tr></thead>
                <tbody>
                @foreach($data as $job)
                    <tr>
                        <td><button type="button" class="module-record-reference" data-hr-view="hr-job-{{ $job->id }}">{{ $job->job_code ?: 'View' }}</button></td>
                        <td><strong>{{ $job->position_title }}</strong></td><td>{{ optional($job->department)->departmentname ?: '—' }}</td>
                        <td>{{ $job->reports_to ?: '—' }}</td><td data-order="{{ $job->prepared_on }}">{{ \App\Helpers\SafetyDisplay::date($job->prepared_on) }}</td>
                        <td class="hr-actions"><button type="button" class="btn register-view-button" data-hr-view="hr-job-{{ $job->id }}" aria-label="View {{ $job->position_title }}"><i class="far fa-eye" aria-hidden="true"></i></button>
                            <a class="btn register-view-button" href="{{ route('hr.jobs.edit',$job) }}" aria-label="Edit {{ $job->position_title }}"><i class="fa fa-pen" aria-hidden="true"></i></a>
                            @if($canManage)<form method="POST" action="{{ route('deletejob') }}" data-hr-delete>@csrf @method('DELETE')<input type="hidden" name="val" value="{{ $job->id }}"><button type="submit" class="btn register-view-button" aria-label="Delete {{ $job->position_title }}"><i class="far fa-trash-alt" aria-hidden="true"></i></button></form>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @foreach($data as $job)
        <template id="hr-job-{{ $job->id }}" data-title="{{ $job->position_title }}">
            <dl class="hr-facts">
                @foreach(['job_code'=>'Job code','reports_to'=>'Reports to','prepared_on'=>'Prepared / revised','responsibilities'=>'Responsibilities','job_authorities'=>'Authorities','accountabilities'=>'Accountabilities','hse'=>'HSE responsibilities','internal'=>'Internal relationships','external'=>'External relationships','min_qual'=>'Minimum qualifications','training_skills'=>'Training and skills','min_exp'=>'Minimum experience'] as $field=>$label)
                    <div><dt>{{ $label }}</dt><dd>{{ $job->{$field} ?: '—' }}</dd></div>
                @endforeach
            </dl>
        </template>
    @endforeach
    @include('user.hr.shared.quick-view')
</div>
@endsection
