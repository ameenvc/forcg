@if(config('mishal.enabled',true) && Route::has('mishal.index') && (Auth::check() || Auth::guard('admin')->check()))
@once
@php
    $mishalEmployee = Auth::user() ?? Auth::guard('admin')->user();
    $mishalAdmin = Auth::guard('admin')->check();
    $avatarPath = public_path('images/mishal-avatar.webp');
    $avatarUrl = asset('images/mishal-avatar.webp');
    $avatarFallback = is_readable($avatarPath)
        ? 'data:image/webp;base64,'.base64_encode(file_get_contents($avatarPath))
        : '';

    $checkInAccount = $mishalEmployee instanceof \App\User
        ? 'employee:'.$mishalEmployee->getAuthIdentifier()
        : 'admin:'.Auth::guard('admin')->id();
@endphp
<link rel="stylesheet" href="{{ asset('css/mishal.css') }}?v={{ filemtime(public_path('css/mishal.css')) }}">
<script defer src="{{ asset('js/mishal.js') }}?v={{ filemtime(public_path('js/mishal.js')) }}"></script>
<div id="mishal" class="mishal {{ ($mishalEmbedded??false)?'mishal-embedded':'' }}" data-daily-key="michael-check-in:{{ hash('sha256', url('/').'|'.$checkInAccount) }}" data-user-name="{{ $mishalEmployee->name ?? '' }}" data-avatar-url="{{ $avatarUrl }}" data-avatar-image-fallback="{{ $avatarFallback }}" data-context-url="{{ route('mishal.context') }}" data-chat-url="{{ route('mishal.chat') }}" data-actions-url="{{ route('mishal.actions') }}">
@if(!($mishalEmbedded??false))<button type="button" class="mishal-launcher" aria-controls="mishal-panel" aria-expanded="false"><span class="mishal-avatar-face" aria-hidden="true"><img src="{{ $avatarUrl }}" alt="" width="36" height="36" decoding="async"></span><strong>Ask Michael</strong><small class="mishal-unread-badge" data-mishal-unread aria-hidden="true" hidden>1</small></button><div class="mishal-backdrop" hidden></div>@endif
<section id="mishal-panel" class="mishal-panel" role="{{ ($mishalEmbedded??false)?'region':'dialog' }}" @if(!($mishalEmbedded??false))aria-modal="true" hidden @endif aria-labelledby="mishal-title">
<header class="mishal-header"><span class="mishal-avatar mishal-avatar-face" aria-hidden="true"><img src="{{ $avatarUrl }}" alt="" width="42" height="42" decoding="async"></span><div><h2 id="mishal-title">Michael</h2><p>System operations, quality and safety</p></div><div class="mishal-header-actions">@if(!($mishalEmbedded??false))<a href="{{ route('mishal.index') }}" title="Open workspace" aria-label="Open Michael workspace"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M14 3h7v7M21 3l-11 11M10 3H4a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1v-6"/></svg></a><button type="button" data-mishal-close aria-label="Close Michael">×</button>@endif</div></header>
<div class="mishal-tools" data-mishal-tools>
    <label @unless($mishalAdmin && $mishalEmployee instanceof \App\User) hidden @endunless>
        Scope
        <select data-mishal-scope aria-label="Michael information scope">
            <option value="personal">My assigned work</option>
            @if($mishalAdmin)
                <option value="organization" @unless($mishalEmployee instanceof \App\User) selected @endunless>Organization summary</option>
            @endif
        </select>
    </label>
    <button type="button" data-mishal-refresh hidden>Retry loading work</button>
    <button type="button" data-mishal-clear hidden>New chat</button>
</div>
<div class="mishal-scroll" tabindex="0" aria-label="Michael conversation and context">
<section class="mishal-check-in" data-mishal-check-in aria-label="Michael daily check-in" aria-live="polite" hidden></section>
<details class="mishal-coverage" data-mishal-question-history>
    <summary>Question history</summary>
    <p data-mishal-history-empty>No questions yet.</p>
    <ul data-mishal-history-list></ul>
    <button type="button" data-mishal-history-clear hidden>Clear question history</button>
</details>
<div class="mishal-prompts">
    @if(Route::has('mishal.wording') && app(\App\Services\Mishal\WordingSuggestions::class)->ready())
        <a href="{{ route('mishal.wording') }}">Suggest wording</a>
    @endif
    <button type="button" data-mishal-prompt="cgbod help">cgbod help</button>
    <button type="button" data-mishal-prompt="What needs my attention today?">{{ $mishalAdmin && !($mishalEmployee instanceof \App\User) ? 'Organization priorities' : 'My priorities' }}</button>
    @if($mishalEmployee instanceof \App\User)
        <button type="button" data-mishal-prompt="What changed since yesterday?">Recent changes</button>
        <button type="button" data-mishal-prompt="Help me raise an NCR">Draft an NCR</button>
    @endif
</div>
<div class="mishal-messages" role="log" aria-label="Conversation" aria-live="polite" aria-relevant="additions"></div>
</div>
<p class="mishal-feedback" role="status" aria-live="polite" hidden></p>
<form class="mishal-composer"><label class="mishal-input-label" for="mishal-message">Message Michael</label><div><textarea id="mishal-message" name="message" required minlength="1" maxlength="2000" rows="2" placeholder="Ask Michael…"></textarea><button type="submit">Send <span aria-hidden="true">↑</span></button></div></form>
</section></div>
@endonce
@endif
