<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $reportTitle }}</title>
    <style>
        body { color: #203451; font: 11px DejaVu Sans, sans-serif; }
        header { margin-bottom: 18px; padding: 12px; border-top: 4px solid #365fd1; background: #eef2ff; }
        header h1 { font-size: 19px; margin: 4px 0; }
        h2 { font-size: 14px; margin: 14px 0 4px; page-break-after: avoid; }
        table { width: 100%; border-collapse: collapse; }
        td, th { border-bottom: 1px solid #dbe3f0; padding: 5px; }
        tr { page-break-inside: avoid; }
        .chart-value { font-weight: bold; text-align: right; }
        .bar { background-color: #4969d8; height: 7px; }
    </style>
</head>
<body>
<header>
    <strong>{{ $brand['name'] }}</strong>
    <h1>{{ $reportTitle }}</h1>
    <p>{{ $exportScope }}</p>
</header>
@foreach($exportTables as [$title, $values])
    <h2>{{ $title }}</h2>
    @if($values)
        @php
            $maximum = max(1, max($values));
        @endphp
        <table>
            <thead><tr><th colspan="2" align="left">Category</th><th align="right">Records</th></tr></thead>
            @foreach($values as $label => $count)
                <tr>
                    <td width="44%">{{ $label }}</td>
                    <td width="44%"><div class="bar" style="width: {{ round(100 * $count / $maximum, 2) }}%"></div></td>
                    <td width="12%" class="chart-value">{{ number_format($count) }}</td>
                </tr>
            @endforeach
        </table>
    @else
        <p>No matching records.</p>
    @endif
@endforeach
</body>
</html>
