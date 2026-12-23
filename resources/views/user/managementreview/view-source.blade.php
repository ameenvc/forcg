@if(isset($decisionSourceLinks[$item->source]))
    <a class="btn btn-sm btn-outline-primary" href="{{ $decisionSourceLinks[$item->source] }}"
        aria-label="View source for {{ $item->title }}">
        <i class="fa fa-external-link-alt mr-1" aria-hidden="true"></i>View source
    </a>
@endif
