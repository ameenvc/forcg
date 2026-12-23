@component('mail::layout')
{{-- Header --}}
@slot('header')
@component('mail::header', ['url' => config('app.url')])
cgbod
@endcomponent
@endslot

{{-- Body --}}
@php
$notice = !empty($workflowModule) ? app(\App\Services\WorkflowEmailPresentation::class)->legacy($workflowModule, $slot) : null;
@endphp
@if($notice !== null)
{!! $notice !!}
@else
{{ $slot }}
@endif

@if(!empty($workflowModule))
@php
$action = app(\App\Services\WorkflowEmailAction::class)->fallback($workflowModule, $slot);
@endphp
@if($action)
@component('mail::button', ['url' => $action['url']])
{{ $action['label'] }}
@endcomponent
@endif
@endif

@if($notice !== null)
<p class="mail-notice-footnote">Sign in to cgbod to open the record or continue the workflow.</p>
@endif

{{-- Subcopy --}}
@isset($subcopy)
@slot('subcopy')
@component('mail::subcopy')
{{ $subcopy }}
@endcomponent
@endslot
@endisset

{{-- Footer --}}
@slot('footer')
@component('mail::footer')
© {{ date('Y') }} cgbod. @lang('All rights reserved.')
@endcomponent
@endslot
@endcomponent
