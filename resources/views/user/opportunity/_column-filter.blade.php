<th data-orderable="false" data-opportunity-toggle-column="{{ $label }}" class="{{ !empty($dateColumn) ? 'opportunity-date' : '' }}">
    <select class="headingselect" aria-label="Filter by {{ strtolower($label) }}" data-opportunity-filter="{{ $column }}">
        <option value="">{{ $label }}</option>
        @foreach (array_filter(explode(',', $values)) as $value)
            <option value="{{ $tagged ? 'd_'.$value.'_s' : $value }}">{{ $value }}</option>
        @endforeach
    </select>
</th>
