@if(session()->has('record_notification_warning'))
    <div class="alert alert-warning" role="alert">
        {{ session('record_notification_warning') }}
    </div>
@endif
