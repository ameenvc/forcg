<details class="mb-3 text-left" data-achievement-share
    data-poster-title="{{ $posterTitle ?? 'CG Champion' }}" data-poster-period="{{ $posterPeriod ?? '' }}"
    data-poster-theme="{{ $posterTheme ?? 'champion' }}" data-poster-name="{{ $account['name'] }}"
    data-poster-photo="{{ !empty($account['has_avatar']) ? parse_url($account['avatar_url'], PHP_URL_PATH) : '' }}">
    <summary class="btn btn-sm profile-secondary profile-share-toggle">
        <i class="fas fa-share-alt" aria-hidden="true"></i> Share achievement
    </summary>
    @if(in_array($posterTheme ?? 'champion', ['champion', 'safety', 'environment', 'quality'], true))
        <label class="d-block mt-2">
            Poster design
            <select class="form-control" data-achievement-design>
                <option value="shield">Champion shield</option>
                <option value="laurel">Gold laurel</option>
                <option value="classic">Classic portrait</option>
            </select>
        </label>
    @endif
    <div class="profile-achievement-poster mt-2">
        <canvas width="1080" height="1080" data-achievement-poster role="img"
            aria-label="Award poster for {{ $account['name'] }} · {{ $posterTitle ?? 'CG Champion' }}"></canvas>
        @if(!empty($account['has_avatar']))
            <label class="d-block mt-2"><input type="checkbox" data-achievement-photo checked> Include my profile photo</label>
        @endif
        @if($posterCompanyLogo ?? null)
            <label class="d-block mt-2"><input type="checkbox" data-achievement-company-logo checked> Include my company logo</label>
        @endif
        <button type="button" class="btn btn-sm profile-secondary mt-2" data-achievement-download disabled>Download poster</button>
    </div>
    <div class="form-group mt-2 mb-2">
        <label for="{{ $shareId ?? 'achievement-announcement' }}">Preview and edit your announcement</label>
        <p class="profile-field-help mb-1">The poster shows the first 180 characters. LinkedIn also receives the full caption when you publish directly.</p>
        <textarea id="{{ $shareId ?? 'achievement-announcement' }}" class="form-control" rows="5" maxlength="3000" data-achievement-text>{{ $announcement ?? 'I earned the CG Champion badge for verified contributions to our management system over the last 90 days.' }}</textarea>
    </div>
    <div class="d-flex flex-wrap">
        <button type="button" class="btn btn-sm profile-primary mr-2 mb-2" hidden data-achievement-device-share>Share achievement</button>
        <button type="button" class="btn btn-sm profile-secondary mr-2 mb-2" data-achievement-copy>Copy announcement</button>
        <a class="btn btn-sm profile-secondary mb-2" href="https://www.linkedin.com/feed/?shareActive=true" target="_blank" rel="noopener noreferrer" data-achievement-linkedin>Share on LinkedIn manually</a>
    </div>
    @if($linkedinPublishing ?? false)
        <button type="button" class="btn btn-sm profile-primary mb-2" data-linkedin-review disabled>Review LinkedIn post</button>
        <div class="profile-linkedin-confirmation mb-2" data-linkedin-confirmation hidden>
            <p class="profile-field-help">The poster and caption above will be published together to your connected LinkedIn account.</p>
            <label for="{{ $shareId ?? 'achievement-announcement' }}-audience">Audience</label>
            <select id="{{ $shareId ?? 'achievement-announcement' }}-audience" class="form-control mb-2" data-linkedin-audience>
                <option value="CONNECTIONS">Connections only</option>
                <option value="PUBLIC">Anyone</option>
            </select>
            <button type="button" class="btn btn-sm profile-primary" data-linkedin-publish="{{ route('profile.linkedin.publish') }}">Publish to LinkedIn</button>
            <button type="button" class="btn btn-sm profile-secondary" data-linkedin-cancel>Back to editing</button>
        </div>
    @elseif(($linkedinAvailable ?? false) && !($linkedinConnected ?? false))
        <p class="profile-field-help"><a href="#profile-linkedin-heading">Connect LinkedIn</a> to publish directly.</p>
    @endif
    <p class="profile-field-help mb-0">For manual sharing, paste the copied caption in LinkedIn and use Add media to attach the downloaded poster.</p>
    <p class="profile-field-help mb-0" data-achievement-status role="status"></p>
</details>
