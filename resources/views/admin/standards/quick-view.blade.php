<dialog data-standard-quick-view aria-labelledby="standard-quick-view-title" class="border rounded shadow p-4" style="width: min(42rem, 92vw); max-height: 82vh;">
    <div class="d-flex align-items-start justify-content-between mb-3">
        <h2 id="standard-quick-view-title" class="h4 mb-0" data-standard-quick-view-title></h2>
        <form method="dialog">
            <button type="submit" class="btn btn-sm btn-outline-secondary" autofocus>Close</button>
        </form>
    </div>
    <div data-standard-quick-view-body></div>
    <p data-standard-quick-view-empty hidden>cgbod has no module mapping for this edition yet.</p>
</dialog>
@php
    $register = app(\App\Services\StandardsRegister::class);
    $modules = config('my_board.modules');
@endphp
@foreach($standardRows as $row)
    @php
        $entry = $row['entry'];
        $saved = $row['saved'];
        $code = $entry[1] ?? $saved->code ?? null;
        $edition = $entry[2] ?? $saved->edition ?? null;
        $framework = $frameworks[trim((string) $code).':'.trim((string) $edition)] ?? null;
        $coverage = $register->moduleCoverage($code);
        $moduleKeys = array_unique(array_merge(...array_values($coverage)));
    @endphp
    <template data-standard-mapping="{{ $loop->index }}">
        <p>{{ $framework['purpose'] ?? $entry[3] ?? $row['name'] }}</p>
        @if($framework)
            <p><strong>Documentation</strong><br>{{ $framework['manual'] }}</p>
            <h3 class="h5">Module coverage</h3>
            <dl>
                @foreach($framework['module_usage'] as $module => $usage)
                    <dt>{{ $module }}</dt><dd>{{ $usage }}</dd>
                @endforeach
            </dl>
            <p><strong>Indicative clause families</strong><br>{{ implode(', ', array_values($framework['clauses'])) }}</p>
        @endif
        <h3 class="h5">Suggested evidence sources</h3>
        <p>Review these modules for records relevant to your audit scope. Verify clause requirements against the publisher’s edition.</p>
        <ul class="mb-0">
            @foreach($moduleKeys as $key)
                @if(isset($modules[$key]))<li>{{ $modules[$key][0] }}</li>@endif
            @endforeach
        </ul>
    </template>
@endforeach
