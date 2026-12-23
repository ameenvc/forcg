<link rel="stylesheet" href="{{ asset('css/user/achievement-streak.css') }}?v={{ filemtime(public_path('css/user/achievement-streak.css')) }}">
<section class="achievement-streak{{ !empty($compactStreak) ? ' achievement-streak-compact' : '' }}" aria-labelledby="{{ $streakId }}-title">
    <div class="achievement-streak-emblem">
        <i class="fas fa-fire" aria-hidden="true"></i>
        @if(empty($compactStreak))
            <strong id="{{ $streakId }}-current">{{ $streak['current'] }}</strong>
        @endif
    </div>
    <div class="achievement-streak-content">
        <div class="achievement-streak-overview">
            <div class="achievement-streak-summary">
                <h3 id="{{ $streakId }}-title" @if($showEarnedMedal ?? false) class="profile-achievement-heading justify-content-center" @endif>
                    @if(($showEarnedMedal ?? false) && $streak['earned'])
                        <span class="profile-achievement-medal profile-achievement-medal-streak" title="On-Time Streak badge earned" aria-hidden="true"><i class="fas fa-award"></i></span>
                    @endif
                    On-Time Streak
                </h3>
                @if(!empty($compactStreak))
                    <dl class="achievement-streak-metrics">
                        <div>
                            <dt>Current streak</dt>
                            <dd id="{{ $streakId }}-current">{{ $streak['current'] }}</dd>
                        </div>
                    </dl>
                @endif
            </div>
            <div class="achievement-streak-progress-group">
                <div id="{{ $streakId }}-progress" class="achievement-streak-flames" role="progressbar"
                    aria-label="Current streak toward {{ $streak['target'] }} on-time completions" aria-valuemin="0" aria-valuemax="{{ $streak['target'] }}"
                    aria-valuenow="{{ min($streak['current'], $streak['target']) }}">
                    @for($step = 1; $step <= $streak['target']; $step++)
                        <i class="fas fa-fire{{ $step <= $streak['current'] ? ' is-earned' : '' }}" aria-hidden="true"></i>
                    @endfor
                </div>
                <p class="achievement-streak-status">
                    @if(!empty($compactStreak))<i class="fas fa-award" aria-hidden="true"></i>@endif
                    <span id="{{ $streakId }}-status">{{ $streak['earned'] ? 'Badge earned' : (!empty($compactStreak) ? 'Badge at '.$streak['target'] : $streak['target'].' on-time completions in a row earn the badge.') }}</span>
                </p>
            </div>
        </div>
        <details class="achievement-streak-rule">
            <summary>How the streak works</summary>
            <p>Finishing on or before the due date adds one to your streak.</p>
            <p>A late completion resets your current streak.</p>
            <p>@if(empty($compactStreak))The numbered flame shows your current streak. @endif A streak of {{ $streak['target'] }} earns the badge.</p>
        </details>
    </div>
</section>
