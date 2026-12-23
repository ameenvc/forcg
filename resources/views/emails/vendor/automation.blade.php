@component('mail::message', ['workflowModule' => 'vendormanagement'])
# Vendor workflow update

{{ $notice }}

@component('mail::button', ['url' => $destination])
Open cgbod
@endcomponent
@endcomponent
