@component('mail::message', ['workflowModule' => 'vendormanagement'])
Module: Vendor Management.

Dear {{ $data['name'] }},<br/>

@if(!empty($data['reminder']))
You have a pending vendor evaluation. Please complete the remaining assigned questions.
@else
{!! nl2br($data['email_content']) !!}
@endif

Vendor ID: {{ $data['vendor_id'] }}<br>
Vendor Name: {{ $data['vendor_name'] }}
@if(!empty($data['cycle_due_date']))
<br>Cycle due date: {{ \App\Helpers\SafetyDisplay::date($data['cycle_due_date']) }}
@endif

@forelse(($data['evaluation_links'] ?? []) as $roleLabel => $url)
@component('mail::button', ['url' => $url])
Open {{ $roleLabel }} evaluation
@endcomponent
@empty
@component('mail::button', ['url' => $data['action_url'] ?? route('vendor.detail', $data['vendor_id'])])
{{ $data['action_label'] ?? 'Open vendor record' }}
@endcomponent
@endforelse

Thanks,<br> 
{{ config('app.name') }}
@endcomponent
