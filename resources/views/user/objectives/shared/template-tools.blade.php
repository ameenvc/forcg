@if(isset($objectiveTemplates) && $objectiveTemplates->count())
<div class="objective-template-tools" data-objective-template data-endpoint="{{ route('objectives.draft-template','__id__') }}">
 <div><label for="objective-starting-point">Start from an existing objective <span class="text-muted">· Optional</span></label><select id="objective-starting-point" class="form-control js-select2"><option value="">Choose an objective</option>@foreach($objectiveTemplates as $template)<option value="{{ $template->Oid }}">{{ $template->objective_id }} · {{ $template->objectives }}</option>@endforeach</select></div>
 <button class="btn objective-secondary" type="button"><i class="fa fa-copy" aria-hidden="true"></i>Use details</button>
 <p>Your edits are preserved. This creates a separate objective; use “Repeat for another cycle” to keep annual records linked.</p>
</div>
@endif
