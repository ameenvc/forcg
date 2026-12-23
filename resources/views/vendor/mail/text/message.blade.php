@component('mail::layout')
    {{-- Header --}}
    @slot('header')
        @component('mail::header', ['url' => config('app.url')])
            cgbod
        @endcomponent
    @endslot

    {{-- Body --}}
    {{ $slot }}

    @if(!empty($workflowModule))
@php
$action = app(\App\Services\WorkflowEmailAction::class)->fallback($workflowModule, $slot, true);
@endphp
@if($action)
@component('mail::button', ['url' => $action['url']])
{{ $action['label'] }}
@endcomponent
@endif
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
