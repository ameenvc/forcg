<section class="profile-card" aria-labelledby="profile-linkedin-heading">
    <h2 id="profile-linkedin-heading">LinkedIn connection</h2>
    @if($linkedinConnected)
        <p class="profile-field-help">{{ $linkedinAccount->display_name ? 'Connected as '.$linkedinAccount->display_name : 'Connected' }}.</p>
    @elseif($linkedinAccount)
        <p class="profile-field-help">Your authorization expired. Reconnect to renew access.</p>
    @elseif($linkedinAvailable)
        <p class="profile-field-help">Authorize your LinkedIn account. Connecting does not publish a post.</p>
    @else
        <p class="profile-field-help">LinkedIn connection is unavailable. You can still download posters and copy announcements.</p>
    @endif
    @if($isProfileAdmin && !empty($linkedinSetupIssues))
        <ul class="profile-field-help pl-3 mb-2">
            @foreach($linkedinSetupIssues as $issue)
                <li>{{ $issue }}</li>
            @endforeach
        </ul>
    @endif
    <div class="profile-actions">
        @if($linkedinAvailable && !$linkedinConnected)
            <form method="post" action="{{ route('profile.linkedin.connect') }}">
                @csrf
                <button type="submit" class="btn profile-primary"><i class="fab fa-linkedin" aria-hidden="true"></i> {{ $linkedinAccount ? 'Reconnect LinkedIn' : 'Connect LinkedIn' }}</button>
            </form>
        @endif
        @if($linkedinAccount)
            <form method="post" action="{{ route('profile.linkedin.disconnect') }}">
                @csrf
                <button type="submit" class="btn profile-secondary">Disconnect</button>
            </form>
        @endif
    </div>
</section>
