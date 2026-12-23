<select class="assessment-column-filter" aria-label="Filter by {{ strtolower($label) }}" data-directory-column="{{ $metric }}" hidden>
    <option value="">{{ $label }}</option>
    <option value="present">{{ $present ?? 'At least one' }}</option>
    <option value="absent">{{ $absent ?? 'None' }}</option>
</select>
<span data-directory-column-label>{{ $label }}</span>
