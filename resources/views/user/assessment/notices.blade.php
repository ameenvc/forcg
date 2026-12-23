@include('shared.forms.submission-errors')

@foreach (['msg', 'assessment_decision_saved', 'assessment_photo_saved'] as $noticeKey)
    @if (session()->has($noticeKey))
        <div class="alert alert-success" role="status" data-module-notice>{{ session($noticeKey) }}</div>
    @endif
@endforeach
