<div class="register-header-main">
    <div class="register-header-copy">
        <div class="register-title-line">
            <span class="register-title-icon" aria-hidden="true"><i class="fa {{ $bannerIcon }}"></i></span>
            <div>
                @include('shared.forms.module-label', ['moduleName' => $bannerModule])
                <h1>{{ $bannerTitle }}</h1>
                @if(filled($bannerDescription ?? null))<p>{{ $bannerDescription }}</p>@endif
            </div>
        </div>
    </div>
</div>
