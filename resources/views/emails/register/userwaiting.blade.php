@component('mail::message')

A user is waiting admin approval.

Username: <strong>{{$data->name}} </strong><br> employee id: <strong>{{$data->employeeid}}</strong>.



@component('mail::button', ['url'=>route('app.view')])
Review pending accounts
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent





