@if($rows)
<table class="assessment-pdf{{ $itemView ? ' assessment-pdf-items' : '' }}">
    <thead><tr>
        @foreach($headings as $heading)<th>{{ $heading }}</th>@endforeach
    </tr></thead>
    <tbody>
    @foreach($rows as $row)
        <tr>@foreach($row as $value)<td>{!! nl2br(e((string) $value)) !!}</td>@endforeach</tr>
    @endforeach
    </tbody>
</table>
@else
<p>No records match these filters.</p>
@endif
