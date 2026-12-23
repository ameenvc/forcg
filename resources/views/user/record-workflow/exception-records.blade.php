<details class="corrective-trend-counts" @isset($recordGroupId) id="{{ $recordGroupId }}" @endisset>
    <summary>{{ $label }} <strong>{{ number_format(count($records)) }}</strong>@isset($countNote) · {{ $countNote }} @endisset</summary>
    @if($records)
        <ul class="list-unstyled mt-2 mb-2">
            @foreach($records as $record)
                <li class="py-1">
                    <a href="{{ $record['url'] }}">{{ $record['reference'] ?: 'View record' }} · {{ $record['title'] }}</a>
                    @if(!empty($record['high'])) <strong class="corrective-analysis-overdue">· High risk</strong> @endif
                    @if(!empty($record['due'])) · {{ \Carbon\Carbon::parse($record['due'])->format('d M Y') }} @endif
                    @if(isset($record['type']))
                        · {{ $record['type'] }} · {{ $record['age'] === null ? 'Submission date unavailable' : $record['age'].' days since submission' }}
                    @endif
                </li>
            @endforeach
        </ul>
    @else
        <p class="corrective-workload-caption mt-2">No matching records.</p>
    @endif
</details>
