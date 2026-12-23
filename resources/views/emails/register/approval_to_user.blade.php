@component('mail::message')
Dear {{ $name }},<br>

Congratulations! We are pleased to inform you that your account has been successfully approved by the administrator.<br>

@component('mail::button', ['url'=>route('getlogin')])
Sign in to cgbod
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent
