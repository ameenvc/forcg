@php($badgeIcon = ['champion' => 'fa-award', 'safety' => 'fa-hard-hat', 'environment' => 'fa-leaf', 'quality' => 'fa-check-circle'][$badgeCategory] ?? 'fa-award')
<section class="mb-card mb-champion-badge mb-champion-badge--{{ $badgeCategory }}" aria-label="{{ $badgeTitle }}">
    <span class="mb-champion-medal" aria-hidden="true"><i class="fas {{ $badgeIcon }}"></i></span>
    <div>
        <h2>{{ $badgeTitle }}</h2>
        <p>{{ $badgeNote }}</p>
        <a href="{{ $badgeUrl }}">View badge<span class="sr-only"> for {{ $badgeTitle }}</span></a>
    </div>
</section>
