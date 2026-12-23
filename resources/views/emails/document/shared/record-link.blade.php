@component('mail::button',['url'=>app(\App\Services\DocumentNotificationLinks::class)->url($data,$documentLinkKind)])
{{ $documentLinkKind==='draft'?'View draft':($documentLinkKind==='request'?'View request':'View document') }}
@endcomponent
