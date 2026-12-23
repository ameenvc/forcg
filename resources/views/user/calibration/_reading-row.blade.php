<tr>
    <th scope="row" data-test-point>{{ $index + 1 }}</th>
    <td><input type="number" step="any" class="form-control" name="doc[{{ $index }}][ins_mreading]" data-reference value="{{ $reading['ins_mreading'] ?? '' }}" aria-label="Reference reading" required></td>
    <td><input type="number" step="any" class="form-control" name="doc[{{ $index }}][ins_reading]" data-reading value="{{ $reading['ins_reading'] ?? '' }}" aria-label="Instrument reading" required></td>
    <td><output data-error aria-label="Calculated error">—</output></td>
    <td><button type="button" class="btn btn-sm btn-outline-secondary" data-remove-reading>Remove</button></td>
</tr>
