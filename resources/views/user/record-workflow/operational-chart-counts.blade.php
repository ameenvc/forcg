<div class="table-responsive safety-analysis-table-scroll">
    <table class="table safety-analysis-table mb-0">
        <thead><tr><th scope="col">{{ $categoryLabel }}</th>@foreach($chart['series'] as $series => $values)<th scope="col">{{ $series }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach($chart['labels'] as $index => $label)
                <tr><th scope="row">{{ $label }}</th>@foreach($chart['series'] as $values)<td>{{ $values[$index] }}</td>@endforeach</tr>
            @endforeach
        </tbody>
    </table>
</div>
