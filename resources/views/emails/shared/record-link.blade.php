@component('mail::button', ['url' => app(\App\Services\NotificationRecordLinks::class)->url($notificationModule,$data)])
{{ ['risk'=>'View risk','objectives'=>'View objective','compliance'=>'View legal requirement','compliance-review'=>'Review compliance','finding'=>'View NCR','licenses'=>'View licences & permits'][$notificationModule] }}
@endcomponent
