@once
<link rel="stylesheet" href="{{ asset('css/governance-notifications.css') }}?v={{ filemtime(public_path('css/governance-notifications.css')) }}">
<script defer src="{{ asset('js/governance-notifications.js') }}?v={{ filemtime(public_path('js/governance-notifications.js')) }}"></script>
@endonce
<div class="dropdown d-inline-block ml-2 governance-notifications" data-governance-notifications data-read-url="{{ route('doc.updateusercommentnotification') }}" data-kind="{{ $notificationKind }}">
    <button type="button" class="btn btn-sm btn-dual governance-notification-toggle" id="governance-comments-{{ $notificationKind }}" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="{{ $notificationTitle }}{{ $commentFeed['unread'] ? ', '.count($commentFeed['unread']).' unread' : '' }}" data-title="{{ $notificationTitle }}">
        <i class="far fa-comments" aria-hidden="true"></i>
        <span class="governance-notification-count" aria-hidden="true" data-unread-count {{ $commentFeed['unread'] ? '' : 'hidden' }}>{{ count($commentFeed['unread']) }}</span>
    </button>
    <section class="dropdown-menu dropdown-menu-right governance-notification-panel" aria-labelledby="governance-comments-{{ $notificationKind }}">
        <header class="governance-notification-heading">
            <h2>{{ $notificationTitle }}</h2>
            <button type="button" class="btn btn-sm" data-mark-read {{ $commentFeed['unread'] ? '' : 'hidden' }}>Mark all as read</button>
        </header>
        <ul class="governance-notification-list">
            @forelse($commentFeed['items'] as $comment)
                @php
                    $unread = in_array($comment->id,$commentFeed['unread']);
                    $author = optional($comment->user ?? $comment->admin)->name ?: 'Former team member';
                    $preview = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u',' ',strip_tags(html_entity_decode((string)$comment->comment)))),110);
                    $link = $notificationKind === 'published'
                        ? url('/user/doc/procedures/?'.http_build_query(['id'=>$comment->commentable_id,'comment'=>$comment->id]))
                        : route('doc.procedures_draft',['id'=>$comment->commentable_id,'comment'=>$comment->id]);
                @endphp
                <li @if($unread)data-unread-id="{{ $comment->id }}"@endif>
                    <a href="{{ $link }}" data-comment-link="{{ $comment->id }}" class="dropdown-item governance-notification-item">
                        <span class="governance-notification-icon"><i class="far fa-comment-dots" aria-hidden="true"></i></span>
                        <span class="governance-notification-body">
                            <strong>{{ $comment->documentdetails->document_name }}</strong>
                            <span class="governance-notification-meta">{{ $author }} @if($comment->created_at)<time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->diffForHumans() }}</time>@endif</span>
                            @if($preview)<span class="governance-notification-preview">{{ $preview }}</span>@endif
                        </span>
                        <span class="governance-notification-unread"><span class="sr-only">Unread</span></span>
                    </a>
                </li>
            @empty
                <li class="governance-notification-empty">No recent comments.</li>
            @endforelse
        </ul>
        <p class="governance-notification-feedback mb-0" role="status" data-notification-feedback hidden></p>
    </section>
</div>
