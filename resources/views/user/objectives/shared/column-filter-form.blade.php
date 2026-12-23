<form id="objective-column-filters" method="get" action="{{ route('objectives.portfolio') }}" class="objective-column-filter-form">
<input type="hidden" name="period" value="{{ $filters['period']??'current' }}">
@if(!empty($filters['series']))<input type="hidden" name="series" value="{{ $filters['series'] }}">@endif
@foreach(['division', 'area', 'cycle_start_year'] as $scope)
    @if(!empty($filters[$scope]))<input type="hidden" name="{{ $scope }}" value="{{ $filters[$scope] }}">@endif
@endforeach
<button type="submit" class="sr-only">Apply column filters</button>
</form>
