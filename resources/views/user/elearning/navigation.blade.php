<li class="nav-main-item">
    <a class="nav-main-link {{ request()->routeIs('elearning.micro.*') ? 'active' : '' }}" href="{{ route('elearning.micro.index') }}"
        @if(request()->routeIs('elearning.micro.*')) aria-current="page" @endif>
        <i class="nav-main-link-icon fas fa-book-reader" aria-hidden="true"></i>
        <span class="nav-main-link-name">My Learning</span>
    </a>
</li>
