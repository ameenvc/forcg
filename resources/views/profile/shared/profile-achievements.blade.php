<section class="profile-card profile-achievements" aria-labelledby="profile-achievements-title" data-achievement-branding
    data-poster-brand-logo="{{ parse_url(asset('media/brand/cgbod-wordmark-hd.png'), PHP_URL_PATH) }}"
    data-poster-company-logo="{{ $posterCompanyLogo ?? '' }}">
    <h2 id="profile-achievements-title">Achievements</h2>
    @unless(app(\App\Services\QuarterlyChampionAwards::class)->ready())
    <div class="profile-achievement">
        <h3 class="profile-achievement-heading">
            @if($champion)<span class="profile-achievement-medal profile-achievement-medal-champion" title="CG Champion" aria-hidden="true"><i class="fas fa-award"></i></span>@endif
            CG Champion
        </h3>
        @if($champion)
            <span class="profile-status">Badge earned</span>
            <p class="profile-field-help">{{ $champion['total'] }} verified records in the last 90 days.</p>
            @include('profile.shared.share-achievement')
        @else
            <p class="profile-field-help">Earn this badge with verified work on five distinct records in 90 days.</p>
        @endif
    </div>
    @endunless
    @if($champion && in_array('Cross-module contributor', $champion['badges'], true))
        <div class="profile-achievement">
            <h3 class="profile-achievement-heading">
                <span class="profile-achievement-medal profile-achievement-medal-contributor" title="Cross-module Contributor" aria-hidden="true"><i class="fas fa-layer-group"></i></span>
                Cross-module Contributor
            </h3>
            @include('profile.shared.share-achievement', [
                'shareId' => 'cross-module-contributor-announcement',
                'posterTitle' => 'Cross-module Contributor',
                'posterTheme' => 'contributor',
                'announcement' => 'I earned the Cross-module Contributor badge in cgbod for verified contributions across multiple modules.',
            ])
        </div>
    @endif
    <div class="profile-achievement">
        @if($onTimeStreak)
            @include('shared.on-time-streak', ['streak' => $onTimeStreak, 'streakId' => 'profile-streak', 'showEarnedMedal' => true, 'compactStreak' => true])
            @if($onTimeStreak['earned'])
                @include('profile.shared.share-achievement', [
                    'shareId' => 'on-time-streak-announcement',
                    'posterTitle' => 'On-Time Streak',
                    'posterTheme' => 'streak',
                    'announcement' => 'I earned the On-Time Streak badge in cgbod for completing five consecutive assigned actions on time.',
                ])
            @endif
        @else
            <h3>On-Time Streak</h3>
            <p class="profile-field-help">No connected streak data is available for this profile.</p>
        @endif
    </div>
    @foreach($quarterlyAwards ?? [] as $award)
        @php($awardTitle = $quarterlyAwardTitles[$award->category])
        <div class="profile-achievement" id="quarterly-award-{{ $award->category }}-{{ $award->period }}">
            <h3 class="profile-achievement-heading">
                <span class="profile-achievement-medal profile-achievement-medal-{{ $award->category }}" title="{{ $awardTitle }} · {{ $award->period }}" aria-hidden="true">
                    <i class="fas {{ ['overall' => 'fa-award', 'safety' => 'fa-hard-hat', 'environment' => 'fa-leaf', 'quality' => 'fa-check-circle'][$award->category] }}"></i>
                </span>
                {{ $awardTitle }}
            </h3>
            <p class="profile-field-help">{{ $award->period }} · {{ $award->confirmed_by === 'system' ? 'Earned automatically' : 'Quarterly award' }}</p>
            @include('profile.shared.share-achievement', [
                'shareId' => 'quarterly-award-share-'.$award->category.'-'.$award->period,
                'posterTitle' => $awardTitle,
                'posterPeriod' => $award->period,
                'posterTheme' => $award->category === 'overall' ? 'champion' : $award->category,
                'announcement' => 'I was recognized as '.$awardTitle.' for '.$award->period.' in cgbod.',
            ])
        </div>
    @endforeach
</section>
