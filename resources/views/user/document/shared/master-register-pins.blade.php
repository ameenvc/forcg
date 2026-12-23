@php
    $currentType = (string) ($registerFilters['document_type_id'] ?? '');
    $hasTypeFilter = $currentType !== '' || !empty($registerFilters['type']) || !empty($registerFilters['document_type']);
    $pinFilters = \Illuminate\Support\Arr::only($registerFilters, ['rows', 'sort']);
    $pinsInvalid = $errors->has('pins') || $errors->has('pins.*');
@endphp
<div class="document-master-pins d-print-none">
    <nav class="document-categories" aria-label="Master List views">
        <a class="document-category" href="{{ route('doc.home', $pinFilters) }}" @if(!$hasTypeFilter) aria-current="page" @endif>Master List</a>
        @foreach($documentTypePins as $typeId)
            <a class="document-category" href="{{ route('doc.home', $pinFilters + ['document_type_id' => $typeId]) }}"
                @if($currentType === (string) $typeId) aria-current="page" @endif>{{ $doctypes->find($typeId)->typename }}</a>
        @endforeach
    </nav>
    @if($documentTypePinsAvailable && $doctypes->isNotEmpty())
        <span class="document-master-pin-trigger">
            <button class="btn document-secondary" type="button" data-master-pins-open
                aria-haspopup="dialog" aria-label="Manage pins">
                <i class="fa fa-thumbtack" aria-hidden="true"></i>
            </button>
            <span class="document-master-pin-tooltip" aria-hidden="true">Manage pins</span>
        </span>
        <dialog class="document-master-pin-editor" aria-labelledby="master-pins-title" data-master-pins-dialog
            @if($pinsInvalid) data-master-pins-invalid @endif>
            <h2 id="master-pins-title">Manage document type pins</h2>
            <form data-document-register-controls method="post" action="{{ route('doc.master-pins.save', $registerFilters) }}">
                @csrf
                <p>Choose up to five document types in the order they should appear.</p>
                @if($pinsInvalid)
                    <p class="text-danger" role="alert">{{ $errors->first('pins') ?: $errors->first('pins.*') }}</p>
                @endif
                @for($slot = 0; $slot < 5; $slot++)
                    <label for="document-pin-{{ $slot }}">Pin {{ $slot + 1 }}</label>
                    <select class="form-control" name="pins[{{ $slot }}]" id="document-pin-{{ $slot }}">
                        <option value="">No pin</option>
                        @foreach($doctypes->sortBy('typename', SORT_NATURAL | SORT_FLAG_CASE) as $type)
                            <option value="{{ $type->id }}" @if(old('pins.'.$slot, $documentTypePins[$slot] ?? null) == $type->id) selected @endif>{{ $type->typename }}</option>
                        @endforeach
                    </select>
                @endfor
                <div class="document-master-pin-actions">
                    <button class="btn document-secondary" type="button" data-master-pins-close>Cancel</button>
                    <button class="btn document-primary" type="submit">Save pins</button>
                </div>
            </form>
        </dialog>
    @endif
</div>
