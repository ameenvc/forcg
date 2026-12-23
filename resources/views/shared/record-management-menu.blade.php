<details class="module-record-management" data-management-menu @if(!empty($selectionSource)) data-record-management hidden @endif>
    <summary><span data-management-label>{{ $label ?? 'Manage selected' }}</span><i class="fa fa-chevron-down" aria-hidden="true"></i></summary>
    <div class="module-record-management-controls">{{ $slot }}</div>
</details>
