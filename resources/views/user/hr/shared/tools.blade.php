<div class="hr-toolbar">
    <label class="register-search"><i class="fa fa-search" aria-hidden="true"></i><span class="sr-only">{{ $searchLabel }}</span><input type="search" class="form-control" data-hr-search value="{{ request('keyword') }}" placeholder="{{ $searchLabel }}"></label>
    @if(isset($filters))
        <label class="sr-only" for="hr-filter">{{ $filterLabel }}</label>
        <select class="form-control hr-filter" id="hr-filter" data-hr-filter="{{ $filterColumn }}">
            <option value="">{{ $filterLabel }}</option>
            @foreach($filters as $filter)<option value="{{ $filter }}">{{ $filter }}</option>@endforeach
        </select>
    @endif
    @if(!empty($canManageQuestions))<a class="btn btn-outline-primary" href="{{ url('/user/hr/addqstn') }}">Evaluation questions</a>@endif
    <div class="dropdown ml-sm-auto">
        <button type="button" class="btn btn-outline-primary dropdown-toggle" data-toggle="dropdown"><i class="fa fa-download mr-1" aria-hidden="true"></i>Export</button>
        <div class="dropdown-menu dropdown-menu-right">
            <button type="button" class="dropdown-item" data-hr-export="excel">Excel</button>
            <button type="button" class="dropdown-item" data-hr-export="word">Word</button>
            <button type="button" class="dropdown-item" data-hr-export="pdf">PDF</button>
            <button type="button" class="dropdown-item" data-hr-export="print">Print</button>
        </div>
    </div>
    <label class="hr-row-limit">Rows <select class="form-control" data-hr-rows><option>10</option><option selected>25</option><option>50</option><option>100</option></select></label>
</div>
