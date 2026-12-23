<div class="modal fade" id="assessment-item-tools-{{ $record->item_id }}" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="assessment-item-tools-title-{{ $record->item_id }}">
    <div class="modal-dialog modal-dialog-scrollable modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="assessment-item-tools-title-{{ $record->item_id }}">Item tools · {{ $record->subject ?: $record->reference }}</h2>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                @if($environmental && $obligationsAvailable && $canEditItems)
                        <details class="mt-2">
                            <summary>Edit obligation reference</summary>
                            <form method="post" action="{{ route('assessment.obligation.save', [$assessment->Eid, $record->item_id]) }}">
                                @csrf
                                <label class="d-block">Requirement, permit condition, or legal register reference
                                    <textarea name="obligation_reference" class="form-control" maxlength="2000">{{ $record->obligation_reference }}</textarea>
                                </label>
                                <button class="btn btn-sm btn-primary">Save reference</button>
                            </form>
                        </details>
                    @endif
                @if($followupsAvailable)
                    @include('user.assessment.followups', ['itemFollowups' => $followups->get($record->item_id, collect())])
                @endif
                @if($illustrationChoices->isNotEmpty())
                    <details class="mt-2">
                        <summary>Choose illustration</summary>
                        <form method="post" action="{{ route('assessment.illustration.store', [$environmental ? 'aspect' : 'risk', $environmental ? $assessment->Eid : $assessment->id, $record->item_id]) }}">
                            @csrf
                            @include('user.assessment.illustration-select', ['standardEntries' => $illustrationChoices, 'pickerLabel' => 'No illustration selected', 'selectedIllustration' => $record->standard_visual ?? null])
                            <button class="btn btn-sm btn-primary mt-2" type="submit">Save illustration</button>
                        </form>
                    </details>
                @endif
                @if($canEditItems ?? false)
                    <details class="assessment-photo-upload mt-2">
                        <summary>Add or replace photo</summary>
                        <form method="post" enctype="multipart/form-data" action="{{ route('assessment.photo.store', [$environmental ? 'aspect' : 'risk', $environmental ? $assessment->Eid : $assessment->id, $record->item_id]) }}">
                            @csrf
                            <label for="assessment-photo-{{ $record->item_id }}">JPEG, PNG or WebP, up to 5 MB</label>
                            <input class="form-control-file" type="file" name="assessment_photo" id="assessment-photo-{{ $record->item_id }}" accept="image/jpeg,image/png,image/webp" required>
                            <button class="btn btn-sm btn-primary mt-2" type="submit">Save photo</button>
                        </form>
                    </details>
                @endif
            </div>
        </div>
    </div>
</div>
