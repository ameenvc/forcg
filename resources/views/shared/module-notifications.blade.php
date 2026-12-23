@if(Route::has('user.module-notifications'))
@once
<link rel="stylesheet" href="{{ asset('css/governance-notifications.css') }}?v={{ filemtime(public_path('css/governance-notifications.css')) }}">
<script defer src="{{ asset('js/module-notifications.js') }}?v={{ filemtime(public_path('js/module-notifications.js')) }}"></script>
@endonce
<div class="dropdown d-inline-block ml-2 governance-notifications" data-module-notifications="{{ route('user.module-notifications') }}">
    <button type="button" class="btn btn-sm btn-dual governance-notification-toggle" id="module-notifications" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Notifications across modules">
        <i class="far fa-bell" aria-hidden="true"></i>
    </button>
    <section class="dropdown-menu dropdown-menu-right governance-notification-panel" aria-labelledby="module-notifications">
        <header class="governance-notification-heading">
            <h2>Notifications</h2>
            <label class="mb-0" hidden data-notification-filter-wrap><span class="sr-only">Filter by module</span><select data-notification-filter class="form-control form-control-sm"><option value="">All modules</option></select></label>
        </header>
        <p class="governance-notification-empty mb-0" role="status" data-module-notification-status>Open My Work to see your updates.</p>
        <ul class="governance-notification-list" data-module-notification-list></ul>
        <footer class="governance-notification-heading governance-notification-footer">
            <a href="{{ route('user.my-board') }}">Open My Work</a>
            <small data-module-notification-coverage hidden>Some module feeds are unavailable.</small>
        </footer>
    </section>
</div>
@endif
