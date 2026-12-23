@if($links || isset($viewRecordUrl) || isset($deleteRecordId) || isset($toolsModalId))
    <div class="dropdown risk-module-page">
        <button type="button" class="btn register-action-menu" data-toggle="dropdown" data-boundary="viewport" aria-expanded="false" aria-label="{{ $label }}">
            <i class="fas fa-ellipsis-v" aria-hidden="true"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-right">
            @if(isset($viewRecordUrl))
                <a class="dropdown-item" href="{{ $viewRecordUrl }}" data-assessment-preview
                    @if(isset($viewRecordItem)) data-preview-item="{{ $viewRecordItem }}" @endif>View</a>
            @endif
            @foreach($links as $text => $url)
                <a class="dropdown-item" href="{{ $url }}" @if($text === 'Edit assessment') data-assessment-edit @endif
                    @if(($editInNewTab ?? false) && in_array($text, ['Edit aspect', 'Edit risk'], true)) target="_blank" rel="noopener" aria-label="{{ $text }} (opens in a new tab)" @endif>{{ $text }}</a>
            @endforeach
            @if(isset($toolsModalId))
                <button type="button" class="dropdown-item" data-toggle="modal" data-target="#{{ $toolsModalId }}">Item tools</button>
            @endif
            @if(isset($deleteRecordId))
                <form method="post" action="{{ route($environmental ? 'deleteenviaspects' : 'deleteohs') }}" onsubmit="return confirm('Delete this item from the assessment?')">
                    @csrf
                    <input type="hidden" name="val" value="{{ $deleteRecordId }}">
                    <input type="hidden" name="return_to_record" value="1">
                    <button type="submit" class="dropdown-item text-danger">{{ $environmental ? 'Delete aspect' : 'Delete risk' }}</button>
                </form>
            @endif
        </div>
    </div>
@endif
