<div class="dropdown d-print-none{{ empty($exportClass) ? '' : ' '.$exportClass }}">
    <button class="btn {{ $exportButtonClass ?? 'btn-outline-primary risk-header-button' }} dropdown-toggle"
        type="button" id="{{ $exportId }}" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
        @include('user.audit.shared.icon', ['auditIcon' => 'download']) Export
    </button>
    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="{{ $exportId }}">
        {{ $slot }}
    </div>
</div>
