@if($findingPolicy->maySelect())
    <div class="register-selection-bar module-standard-selection" data-finding-selection-bar hidden>
        <strong data-finding-selection-count aria-live="polite"></strong>
        <button type="button" class="module-selection-clear" data-finding-selection-clear>Clear selection</button>
        @component('shared.record-management-menu')
            @foreach(['edit'=>['Edit','edit'],'archive'=>['Archive','archive'],'restore'=>['Restore','undo']] as $action=>[$label,$icon])
                <a class="module-record-management-action" data-finding-management-action="{{ $action }}" hidden><i class="fa fa-{{ $icon }}" aria-hidden="true"></i> {{ $label }}</a>
            @endforeach
            @if($findingPolicy->mayArchive())
                <button type="button" class="module-record-management-action" data-finding-bulk="archive" hidden><i class="fa fa-archive" aria-hidden="true"></i> Archive</button>
                <button type="button" class="module-record-management-action" data-finding-bulk="restore" hidden><i class="fa fa-undo" aria-hidden="true"></i> Restore</button>
            @endif
            <span class="text-muted px-2" data-finding-selection-note>Select one finding to manage it.</span>
        @endcomponent
    </div>
    @if($findingPolicy->mayArchive())
        <dialog class="module-selection-dialog" data-finding-bulk-dialog aria-labelledby="audit-bulk-management-title">
            <form method="post" action="{{ route('audit.finding.manage-selected') }}">
                @csrf
                <h2 class="h5" id="audit-bulk-management-title"></h2>
                <input type="hidden" name="operation">
                <div data-finding-bulk-ids></div>
                <label for="finding-bulk-reason">Reason</label>
                <textarea class="form-control" id="finding-bulk-reason" name="reason" rows="3" maxlength="900" required></textarea>
                <div class="d-flex justify-content-end mt-3">
                    <button class="btn btn-outline-primary mr-2" type="button" data-finding-bulk-cancel>Cancel</button>
                    <button class="btn btn-primary" type="submit" data-finding-bulk-confirm></button>
                </div>
            </form>
        </dialog>
    @endif
@endif
