@component('shared.forms.analysis-toolbar', ['analysisToolbarText' => 'Reporting year '.$year])
    <form method="get" action="{{ route(request()->route()->getName()) }}" class="d-print-none">
        <label for="management-review-year">Review year</label>
        <select class="form-control" name="year" id="management-review-year">
            @foreach($years as $option)
                <option value="{{ $option }}" @if($year === (int) $option) selected @endif>{{ $option }}</option>
            @endforeach
        </select>
        <button class="btn btn-sm btn-outline-primary" type="submit">Apply</button>
    </form>
@endcomponent
