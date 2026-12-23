@php
    $awardEvidence = json_decode($recipient->evidence, true) ?: [];
    $overall = $recipient->category === 'overall';
    $visibleEvidence = array_filter($awardEvidence, function ($item) use ($awardSources, $overall, $evidenceModules) {
        if ($overall) return isset($evidenceModules[$item['module_key'] ?? '']) && !empty($item['url']);
        return isset($awardSources[$item['source'] ?? '']) && !empty($item['record_id']);
    });
@endphp
<tr>
    <td class="align-middle">
        @include('shared.people.person', ['person' => $recipient, 'employeeIdentity' => $recipient->user_id])
        <span class="badge badge-primary">{{ $awardTitles[$recipient->category] }}</span>
        <small class="d-block">{{ $recipient->deptid }}</small>
    </td>
    <td>
        <strong>{{ $recipient->points }} {{ $overall ? 'verified records' : 'points' }}</strong>
        <small class="d-block">{{ $recipient->period }} · {{ $recipient->confirmed_by === 'system' ? 'Earned automatically' : 'Confirmed' }}</small>
    </td>
    <td>
        @if($visibleEvidence)
            <details>
                <summary>View verified records<span class="sr-only"> for {{ $recipient->name }}</span></summary>
                <ul class="mt-2">
                    @foreach($visibleEvidence as $item)
                        <li>
                            @if($overall)
                                <a href="{{ $item['url'] }}">{{ $item['reference'] }} · {{ $item['title'] }}</a>
                            @else
                                @php($source = $awardSources[$item['source']])
                                <a href="{{ url(str_replace('{id}', $item['record_id'], $source[4])) }}">{{ $source[0] }} #{{ $item['record_id'] }}</a>
                            @endif
                            @if(!empty($item['date'])) · {{ $item['date'] }} @endif
                        </li>
                    @endforeach
                </ul>
            </details>
        @elseif($awardEvidence)
            <small>Source module access is required to view records.</small>
        @else
            <small>No linked records.</small>
        @endif
    </td>
</tr>
