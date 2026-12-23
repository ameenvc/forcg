@if(Auth::user() instanceof \App\User && !request()->routeIs('elearning.*'))
    <link rel="stylesheet" href="{{ asset('css/microlearning.css') }}?v={{ sha1_file(public_path('css/microlearning.css')) }}">
    <aside class="learning-reminder" hidden data-learning-reminder="{{ route('elearning.micro.due') }}" aria-label="Learning reminder" role="status">
        <strong>Next lesson is due</strong>
        <p data-lesson-name></p>
        <div class="learning-actions">
            <a class="learning-button learning-primary" data-lesson-link>Start lesson</a>
            <a class="learning-button" href="{{ route('elearning.micro.assigned') }}">My assignments</a>
            <button class="learning-button" type="button" data-lesson-dismiss>Dismiss</button>
        </div>
    </aside>
    <script defer src="{{ asset('js/learning-reminder.js') }}?v={{ sha1_file(public_path('js/learning-reminder.js')) }}"></script>
@endif
