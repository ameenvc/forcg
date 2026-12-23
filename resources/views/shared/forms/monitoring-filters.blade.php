<form method="get" class="risk-monitoring-filter" data-native-select>
    @if($risk)<input type="hidden" name="risk" value="{{ $risk->Rid }}">@endif
    <div class="monitoring-filter-search">
        <label class="sr-only" for="{{ $filterSearchId }}">{{ $filterSearchLabel }}</label>
        <i class="fa fa-search" aria-hidden="true"></i>
        <input type="search" class="form-control" id="{{ $filterSearchId }}" name="q" maxlength="190" value="{{ request('q') }}" placeholder="{{ $filterSearchLabel }}">
    </div>
    <div class="monitoring-filter-state"><label for="{{ $filterStateId }}">State</label><select class="form-control" name="state" id="{{ $filterStateId }}"><option value="active">Active</option><option value="archived" {{ request('state')==='archived'?'selected':'' }}>Archived</option></select></div>
    <button type="submit" class="btn btn-outline-primary">Apply</button>
</form>
