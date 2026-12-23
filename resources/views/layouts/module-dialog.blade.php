<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>Update record</title>
<link rel="stylesheet" href="{{ asset('css/oneui.min.css') }}">
@include('shared.theme.assets')
<script src="{{ asset('js/core/jquery.min.js') }}"></script>
<link rel="stylesheet" href="{{ asset('js/plugins/select2/css/select2.min.css') }}">
<script src="{{ asset('js/plugins/select2/js/select2.full.min.js') }}"></script>
</head><body class="module-dialog-page"><main id="main-container">
            @include('user.record-workflow.notification-warning')
@hasSection('record-workflow-module')
    @include('user.record-workflow.assets')
    <div class="record-workflow risk-module-page">@yield('content')</div>
@else
    @yield('content')
@endif
</main>
<script src="{{ asset('js/core/bootstrap.bundle.min.js') }}"></script>@yield('js_after')@yield('js')
@hasSection('record-workflow-module')
    <script>
        jQuery(function ($) {
            $('.record-workflow select.js-select2:not(.select2-hidden-accessible)').select2({width: '100%'});
        });
    </script>
@endif
</body></html>
