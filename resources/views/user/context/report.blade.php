<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 23mm 16mm 16mm; }
        body { font: 10pt "DejaVu Sans", sans-serif; color: #172844; margin: 0; }
        .brand { min-height: 34px; margin-bottom: 16px; padding-bottom: 8px; border-bottom: 1px solid #ccd6e8; }
        .brand img { max-width: 110px; max-height: 38px; vertical-align: middle; margin-right: 12px; }
        h1 { font-size: 17pt; margin: 0 0 14px; }
        h2 { font-size: 13pt; margin: 18px 0 8px; }
        h3 { font-size: 10pt; margin: 12px 0 4px; }
        h2, h3 { page-break-after: avoid; }
        table { width: 100%; table-layout: fixed; border-collapse: collapse; }
        th, td { border: 1px solid #dce4ee; padding: 6px; vertical-align: top; text-align: left; overflow-wrap: break-word; word-wrap: break-word; }
        th { width: 28%; background: #f2f5fa; }
        td { white-space: pre-wrap; }
        tr { page-break-inside: avoid; }
        @media screen { body { max-width: 860px; margin: 30px auto; padding: 0 20px; } }
        @media print { button { display: none; } }
    </style>
</head>
<body>
    @if(request()->route('format') === 'print')<button type="button" onclick="window.print()">Print report</button>@endif
    <div class="brand">
        @if($brand['logo'])<img src="{{ $brand['logo'] }}" alt="">@endif
        <strong>{{ $brand['name'] }}</strong>
    </div>
    <h1>{{ $title }}</h1>
    @php
        $formatter = app(\App\Services\ContextReport::class);
    @endphp
    @forelse($reports as $report)
        <article>
            <h2>{{ $report['reference'] }} · {{ $report['title'] }}</h2>
            @foreach($report['groups'] as $group => $fields)
                <h3>{{ $group }}</h3>
                <table aria-label="{{ $group }}">
                    @foreach($fields as $label => $value)
                        @foreach($formatter->reportSegments($value) as $segment)
                            <tr><th scope="row">{{ $label }}{{ $loop->first ? '' : ' (continued)' }}</th><td>{{ $segment }}</td></tr>
                        @endforeach
                    @endforeach
                </table>
            @endforeach
        </article>
    @empty
        <p>No records match this view.</p>
    @endforelse
</body>
</html>
