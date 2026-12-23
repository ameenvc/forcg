@php($strategyChoices = app(\App\Services\StrategicObjectives::class)->choices())
@if($strategyChoices->isNotEmpty())
<div class="row">
    <div class="form-group col-sm-6">
        <label class="col-sm-12 col-form-label" for="strategic-objective">Strategic objective</label>
        <div class="col-sm-12">
            <select id="strategic-objective" name="strategic_objective_id" class="form-control">
                <option value="">None</option>
                @foreach($strategyChoices as $strategy)
                    <option value="{{ $strategy->id }}" @if((string) old('strategic_objective_id', $dat1->strategic_objective_id ?? '') === (string) $strategy->id) selected @endif>{{ $strategy->title }} ({{ $strategy->planning_year }})</option>
                @endforeach
            </select>
        </div>
    </div>
</div>
@endif
