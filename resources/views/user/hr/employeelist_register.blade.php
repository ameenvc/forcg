@extends('pages.datatables')
@section('content')
<div class="content hr-workspace risk-module-page" data-hr-register>
    @include('user.hr.shared.header',['hrTitle'=>'Employee directory','hrSection'=>'people'])
    <section class="hr-panel">
        @include('user.hr.shared.tools',['searchLabel'=>'Search employees, numbers or positions','filters'=>$data->pluck('department_label')->filter()->unique()->sort(),'filterLabel'=>'All departments','filterColumn'=>2])
        <div class="table-responsive">
            <table class="table risk-module-table hr-table" data-hr-table>
                <thead><tr><th>Employee number</th><th>Employee name</th><th>Department</th><th>Position</th><th>Joined on</th><th data-hr-action>Actions</th></tr></thead>
                <tbody>
                @foreach($data as $employee)
                    <tr><td>{{ $employee->emp_number }}</td><td><strong>{{ $employee->emp_name }}</strong></td><td>{{ $employee->department_label ?: '—' }}</td><td>{{ $employee->emp_position ?: '—' }}</td><td data-order="{{ $employee->joining_date }}">{{ \App\Helpers\SafetyDisplay::date($employee->joining_date) }}</td><td><button type="button" class="btn register-view-button" data-hr-view="hr-employee-{{ $employee->id }}" aria-label="View training history for {{ $employee->emp_name }}"><i class="far fa-eye" aria-hidden="true"></i></button></td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @foreach($data as $employee)
        <template id="hr-employee-{{ $employee->id }}" data-title="{{ $employee->emp_name }}">
            <dl class="hr-facts"><div><dt>Employee number</dt><dd>{{ $employee->emp_number }}</dd></div><div><dt>Department</dt><dd>{{ $employee->department_label ?: '—' }}</dd></div><div><dt>Position</dt><dd>{{ $employee->emp_position ?: '—' }}</dd></div></dl>
            <h3>Training history</h3>
            @forelse($trainingHistory->get($employee->id, collect()) as $session)
                <div class="hr-person-row"><strong>{{ $session->training_title }}</strong><span>{{ \App\Helpers\SafetyDisplay::date($session->periods) }}</span><span>{{ is_numeric($session->status) ? 'Evaluated · '.round((float)$session->status, 1).'%' : $session->hr_state }}</span></div>
            @empty<p>No training sessions recorded for this employee.</p>@endforelse
        </template>
    @endforeach
    @include('user.hr.shared.quick-view')
</div>
@endsection
