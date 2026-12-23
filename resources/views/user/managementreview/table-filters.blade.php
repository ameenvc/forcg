<div class="register-toolbar management-review-table-filters d-print-none">
    <label class="register-search">
        <i class="fa fa-search" aria-hidden="true"></i>
        <span class="sr-only">{{ $filterPlaceholder }}</span>
        <input type="search" placeholder="{{ $filterPlaceholder }}" data-review-search>
    </label>
    <label class="management-review-table-status-filter">
        Status
        <select class="form-control form-control-sm" data-review-status>
            <option value="">All statuses</option>
            @foreach($filterOptions as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
    </label>
</div>
