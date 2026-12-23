<nav class="assessment-section-navigation" aria-label="{{ $assessmentModule }} sections">
    @foreach($assessmentTabs as [$section, $icon, $label, $href])
        <a href="{{ $href }}" @if($assessmentActive === $section) aria-current="page" @endif>
            @include('user.audit.shared.icon', ['auditIcon' => $icon])
            {{ $label }}
        </a>
    @endforeach
</nav>
