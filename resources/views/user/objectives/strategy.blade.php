@extends('pages.datatables')
@section('content')
@include('user.objectives.shared.assets')
<div class="content objective-workspace risk-module-page">
@include('user.objectives.shared.header',['objectivePageTitle'=>'Strategic objectives','objectivePageKind'=>'table','objectiveGlobalPage'=>true,'objectiveShowAi'=>false,'objectiveNav'=>'strategy','objectiveStrategicAdd'=>true])
<div class="block block-rounded">
    <div class="block-content block-content-full">
        @if(session('msg'))<p role="status">{{ session('msg') }}</p>@endif
        @if($errors->any())
            <ul class="alert alert-warning">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        @endif
        <form id="strategy-table-filters" method="get" action="{{ route('objectives.strategy') }}"></form>
        <div class="table-responsive">
            <table class="table table-striped objective-strategy-table">
                <thead><tr>
                    @foreach(['title'=>'Strategic objective','owner'=>'Management owner','planning_period'=>'Planning period'] as $column=>$label)
                        <th scope="col" data-native-select>
                            <select class="objective-column-filter" form="strategy-table-filters" name="{{ $column }}" aria-label="Filter by {{ strtolower($label) }}" onchange="this.form.requestSubmit()">
                                <option value="">{{ $label }}</option>
                                @foreach(($filterOptions[$column] ?? []) as $option)
                                    <option value="{{ $option }}" @if(($filter[$column] ?? '') === $option) selected @endif>{{ $option }}</option>
                                @endforeach
                            </select>
                        </th>
                    @endforeach
                    <th>Management assessment</th><th class="text-nowrap">Linked objectives</th><th class="text-nowrap">Measured</th><th class="text-nowrap">Not measured</th><th class="text-nowrap">Target met</th><th class="text-nowrap">Target not met</th><th class="text-nowrap">Actions</th></tr></thead>
                <tbody>
                @forelse($records as $record)
                    @php
                        $counts = $measurementCounts[$record->id] ?? [
                            'linked'=>isset($linkedCounts) ? $linkedCounts->get($record->id,0) : 0,
                            'measured'=>'—','not_measured'=>'—','met'=>'—','below'=>'—',
                        ];
                    @endphp
                    <tr>
                        <td>{{ $record->title }}</td><td>{{ $record->owner ?: "Unassigned" }}</td><td class="text-nowrap">{{ $periods[$record->id] ?? (\Carbon\Carbon::parse($record->planning_start ?? ($record->planning_year.'-01-01'))->format('M Y').' – '.\Carbon\Carbon::parse($record->planning_end ?? ($record->planning_year.'-12-01'))->format('M Y')) }}</td>
                        <td>{{ $record->assessment ?: 'Pending assessment' }}</td>
                        <td>
                            <a class="objective-strategy-count" href="{{ route('objectives.portfolio',['strategy'=>$record->id,'period'=>'all']) }}" aria-label="View {{ $counts['linked'] }} linked objectives for {{ $record->title }}">{{ $counts['linked'] }}</a>
                        </td>
                        <td>{{ $counts['measured'] }}</td>
                        <td>{{ $counts['not_measured'] }}</td>
                        <td>{{ $counts['met'] }}</td>
                        <td>{{ $counts['below'] }}</td>
                        <td>
                            <div class="objective-strategy-actions" role="group" aria-label="Actions for {{ $record->title }}">
                                @if(Auth::guard('admin')->check())
                                    <a class="btn btn-sm objective-primary" href="{{ route('objectives.strategy.link',$record->id) }}">Link objectives</a>
                                    <a class="btn btn-sm objective-secondary" href="{{ route('objectives.strategy',['edit'=>$record->id]) }}#strategy-form">Edit</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10">No strategic objectives recorded.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($records->isNotEmpty())
            <p class="text-muted font-size-sm mb-0">Counts cover linked records across all reporting cycles. Measurement uses the latest result for each cycle. Target counts include approved objectives with an assessed result.</p>
        @endif
    </div>
</div>
@if(Auth::guard('admin')->check() && ($selected || request()->boolean('add')))
<section class="block block-rounded objective-strategy-form" id="strategy-form" aria-labelledby="strategy-form-title">
    <div class="block-content block-content-full">
            <form method="post" action="{{ route('objectives.strategy.save',$selected ? ['id'=>$selected->id] : []) }}">
                @csrf
                <h2 class="h4" id="strategy-form-title">{{ $selected ? 'Edit strategic objective' : 'Add strategic objective' }}</h2>
                <div class="form-group"><label for="strategy-title">Title</label><input id="strategy-title" name="title" class="form-control" required maxlength="200" value="{{ old('title',$selected->title ?? '') }}"></div>
                <div class="form-row">
                    <div class="form-group col-md-8">
                        <label for="strategy-owner">Management owner (optional)</label>
                        @if($ownerSelectionReady)
                            @php
                                $retainedOwner = $selected && $selected->owner && !$owners->contains('id', $selected->owner_user_id ?? null);
                            @endphp
                            <select data-people-select id="strategy-owner" name="owner_user_id" class="form-control">
                                @if($retainedOwner)
                                    <option value="" disabled @if(!old('owner_user_id')) selected @endif>Current owner · {{ $selected->owner }}</option>
                                @endif
                                <option value="">Unassigned</option>
                                @foreach($owners as $owner)
                                    <option value="{{ $owner->id }}" @if((string) old('owner_user_id', $selected->owner_user_id ?? '') === (string) $owner->id) selected @endif>{{ $owner->name }} · {{ $owner->email }}</option>
                                @endforeach
                            </select>
                        @else
                            <input id="strategy-owner" class="form-control" value="{{ $selected->owner ?? '' }}" readonly>
                        @endif
                    </div>
                    @if($ownerSelectionReady)
                        <div class="form-group col-md-2">
                            <label for="strategy-start">From month</label>
                            <input id="strategy-start" type="month" name="planning_start" class="form-control" required min="1900-01" max="9998-12" value="{{ old('planning_start', substr($selected->planning_start ?? (($selected->planning_year ?? now()->year).'-01'), 0, 7)) }}">
                        </div>
                        <div class="form-group col-md-2">
                            <label for="strategy-end">To month</label>
                            <input id="strategy-end" type="month" name="planning_end" class="form-control" required min="1900-01" max="9998-12" value="{{ old('planning_end', substr($selected->planning_end ?? (($selected->planning_year ?? now()->year).'-12'), 0, 7)) }}">
                        </div>
                    @else
                        <div class="form-group col-md-4"><label for="strategy-year">Planning year</label><input id="strategy-year" type="number" name="planning_year" class="form-control" required min="1900" max="9998" value="{{ old('planning_year',$selected->planning_year ?? now()->year) }}"></div>
                    @endif
                </div>
                <div class="form-group"><label for="strategy-assessment">Management assessment</label><textarea id="strategy-assessment" name="assessment" class="form-control" rows="3" maxlength="4000">{{ old('assessment',$selected->assessment ?? '') }}</textarea></div>
                <div class="objective-strategy-actions">
                    <button type="submit" class="btn objective-primary">Save</button>
                    <a class="btn objective-secondary" href="{{ route('objectives.strategy') }}">Cancel</a>
                </div>
            </form>
    </div>
</section>
@endif
</div>
@endsection
