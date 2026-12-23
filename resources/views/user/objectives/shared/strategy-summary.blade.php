<div class="table-responsive">
    <table class="table table-sm">
        <thead><tr><th scope="col">Strategic objective</th><th scope="col">Management owner</th><th scope="col" class="text-right">Linked</th><th scope="col" class="text-right">Approved</th><th scope="col" class="text-right">Awaiting decision</th><th scope="col" class="text-right">Closed</th></tr></thead>
        <tbody>
            @foreach($strategySummary as $strategy)
                <tr>
                    <th scope="row"><a href="{{ route('objectives.analysis',['strategy'=>$strategy->id,'period'=>'all']) }}">{{ $strategy->title }}</a></th>
                    <td>{{ $strategy->owner ?: 'Unassigned' }}</td>
                    <td class="text-right"><a href="{{ route('objectives.portfolio',['strategy'=>$strategy->id,'period'=>'all']) }}" aria-label="View linked objectives for {{ $strategy->title }}">{{ $strategy->linked }}</a></td>
                    <td class="text-right">{{ $strategy->approved }}</td>
                    <td class="text-right">{{ $strategy->pending }}</td>
                    <td class="text-right">{{ $strategy->closed }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
