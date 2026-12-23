@extends('pages.datatables')
@section('content')
@include('user.objectives.shared.assets')
<div class="content objective-workspace risk-module-page">
@include('user.objectives.shared.header',['objectivePageTitle'=>'Link objectives','objectivePageKind'=>'table','objectiveGlobalPage'=>true,'objectiveShowAi'=>false,'objectiveNav'=>'strategy'])
<section class="block block-rounded">
    <div class="block-content block-content-full">
        <h2 class="h4">{{ $record->title }}</h2>
        @if($errors->any())
            <ul class="alert alert-warning" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        @endif
        <form id="strategy-link-filters" method="get" action="{{ route('objectives.strategy.link',$record->id) }}"></form>
        <form method="post" action="{{ route('objectives.strategy.link.save',$record->id) }}">
            @csrf
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead><tr>
                        <th scope="col">Select</th>
                        <th scope="col"><label class="mb-0">Objective<input type="search" form="strategy-link-filters" name="q" class="form-control form-control-sm" maxlength="100" value="{{ $filters['q'] ?? '' }}" placeholder="Search name or ID…" onchange="this.form.requestSubmit()"></label></th>
                        <th scope="col"><label class="mb-0">Department<select name="department" form="strategy-link-filters" class="form-control form-control-sm" onchange="this.form.requestSubmit()">
                            <option value="">All departments</option>
                            @foreach($departments as $department)
                                <option value="{{ $department->id }}" @if((string)($filters['department'] ?? '') === (string)$department->id) selected @endif>{{ $department->departmentname }}</option>
                            @endforeach
                        </select></label></th>
                        <th scope="col">Current strategic objective</th>
                    </tr></thead>
                    <tbody>
                    @forelse($objectives as $objective)
                        <tr>
                            <td>
                                @if((int)$objective->strategic_objective_id === (int)$record->id)
                                    <span class="badge badge-light">Linked</span>
                                @else
                                    <input id="link-objective-{{ $objective->Oid }}" type="checkbox" name="objective_ids[]" value="{{ $objective->Oid }}" @if(in_array((string)$objective->Oid, (array) old('objective_ids',[]), false)) checked @endif>
                                @endif
                            </td>
                            <td><label class="mb-0" @if((int)$objective->strategic_objective_id !== (int)$record->id) for="link-objective-{{ $objective->Oid }}" @endif>{{ $objective->objective_id ?: '#'.$objective->Oid }} · {{ $objective->objectives }}</label></td>
                            <td>{{ $objective->departmentname ?: '—' }}</td>
                            <td>{{ $objective->current_strategy ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No matching objectives.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($objectives->count())
                <div class="mb-3"><label><input type="checkbox" name="move_links" value="1" @if(old('move_links')) checked @endif> Move selected objectives that already belong to another strategy</label></div>
            @endif
            <div class="objective-strategy-actions">
                @if($objectives->count())<button type="submit" class="btn objective-primary">Link selected objectives</button>@endif
                <a class="btn objective-secondary" href="{{ route('objectives.strategy') }}">Back to Strategic Objectives</a>
            </div>
        </form>
        <div class="mt-3">{{ $objectives->links() }}</div>
    </div>
</section>
</div>
@endsection
