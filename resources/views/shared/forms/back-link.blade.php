<a class="rf-back {{ $backLinkClass ?? '' }}" href="{{ $backLinkUrl }}" @if($backLinkFixed ?? false) data-audit-fixed-back @endif>
    @include('user.audit.shared.icon', ['auditIcon' => 'arrow-left']) {{ $backLinkLabel }}
</a>
