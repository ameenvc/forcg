<header class="module-form-banner">
    @include('user.record-workflow.register-banner-title', ['bannerModule'=>$workspaceModule,'bannerIcon'=>$workspaceIcon,'bannerTitle'=>$workspaceTitle])
    @if(!empty($workspaceLinks))
        <nav class="module-form-links" aria-label="{{ $workspaceModule }}">
            @foreach($workspaceLinks as [$label,$url,$current])
                <a class="btn {{ $current ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ $url }}" @if($current) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    @endif
</header>
