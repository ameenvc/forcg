@can('change-objective-reviewer-approver')
<div class="modal fade" id="objective-assignment-modal" tabindex="-1" role="dialog" aria-labelledby="objective-assignment-title" aria-hidden="true">
 <div class="modal-dialog modal-dialog-centered"><form class="modal-content objective-assignment-form" novalidate data-reviewer-url="{{ route('objectives.changeReviewer') }}" data-approver-url="{{ route('objectives.changeApprover') }}">
  @csrf
  <div class="modal-header"><h2 class="modal-title" id="objective-assignment-title">Change assignment</h2><button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button></div>
  <div class="modal-body"><p data-assignment-reference></p><div class="alert alert-warning" role="alert" data-assignment-error hidden></div><label for="objective-assignment-users">Assigned people</label><select data-people-select class="form-control" id="objective-assignment-users" name="reviewers[]" data-force-lookup="true" aria-describedby="objective-assignment-help" required>
  @foreach($assignmentUsers as $person)<option value="{{ $person->id }}" data-reviewer="{{ in_array((string)$person->id,$reviewerIds,true)?'1':'0' }}" data-approver="{{ in_array((string)$person->id,$approverIds,true)?'1':'0' }}">{{ $person->name }}</option>@endforeach
  </select><small class="text-muted" id="objective-assignment-help" data-assignment-help>Search and select assigned people.</small></div>
  <div class="modal-footer"><button class="btn objective-secondary" type="button" data-dismiss="modal">Cancel</button><button class="btn objective-primary" type="submit">Save assignment</button></div>
 </form></div>
</div>
@endcan
