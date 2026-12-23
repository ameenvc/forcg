<details class="corrective-trend-counts">
    <summary>{{ $summary ?? 'View chart counts' }}</summary>
    <table class="risk-review-counts">
        <thead><tr><th scope="col">{{ $groupLabel }}</th><th scope="col">{{ $countLabel ?? 'Risks' }}</th></tr></thead>
        <tbody>
            @foreach($values as $label => $value)
                <tr><th scope="row">{{ $label }}</th><td>{{ number_format($value) }}</td></tr>
            @endforeach
        </tbody>
    </table>
</details>
