<div class="block block-rounded assessment-results-card">
    @if(count($directoryItems))
        <div class="table-responsive">
            <table class="assessment-register department-directory-table table table-vcenter mb-0">
                <thead><tr><th scope="col">{{ $directoryColumn }}</th></tr></thead>
                <tbody>
                    @foreach($directoryItems as $item)
                        <tr>
                            <th scope="row"><a href="{{ url($directoryPath.'/'.rawurlencode((string) $item)) }}">{{ $item }}</a></th>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="block-content block-content-full text-center py-4">
            <h2 class="h5 mb-2">{{ $directoryEmptyTitle }}</h2>
            @if(!empty($directoryEmptyDetail))
                <p class="text-muted mb-3">{{ $directoryEmptyDetail }}</p>
            @endif
            @if(!empty($directoryActionUrl))
                <a class="btn btn-primary" href="{{ $directoryActionUrl }}">{{ $directoryActionLabel }}</a>
            @endif
        </div>
    @endif
</div>
