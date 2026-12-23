<nav class="record-workflow-navigation record-detail-navigation" aria-label="Record sections">
    @foreach($detailLinks as $anchor => $label)
        <a href="#{{ $anchor }}">{{ $label }}</a>
    @endforeach
</nav>
