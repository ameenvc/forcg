@component('mail::button', ['url' => app(\App\Services\AuditNotificationLinks::class)->schedule($data)])
View audit schedule
@endcomponent
