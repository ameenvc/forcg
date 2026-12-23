<select class="assessment-column-filter" name="{{ $filterName }}" form="assessment-register-filters"
    aria-label="Filter by {{ strtolower($filterLabel) }}" onchange="this.form.requestSubmit()">
    <option value="">{{ $filterLabel }}</option>
    @foreach($filterOptions as $optionValue => $optionLabel)
        <option value="{{ $optionValue }}" @if((string) $selectedFilter === (string) $optionValue) selected @endif>{{ $optionLabel }}</option>
    @endforeach
</select>
