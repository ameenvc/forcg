@once
<link rel="stylesheet" href="{{ versionedCache('css/module-analysis-toolbar.css') }}">
@endonce
<div class="module-analysis-toolbar {{ $analysisToolbarClass ?? '' }}" @if(isset($analysisToolbarId)) id="{{ $analysisToolbarId }}" @endif>
    <p class="module-analysis-date">{{ $analysisToolbarText ?? 'As of '.today('Asia/Riyadh')->format('d M Y') }}</p>
    {{ $slot ?? '' }}
</div>
