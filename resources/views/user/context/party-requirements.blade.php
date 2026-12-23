@php
    $canManage = $access->representative();
    $showReview = app(\App\Services\ContextReview::class)->ready();
    $register = app(\App\Services\ContextRegister::class);
@endphp
<section class="rd-card" id="party-requirements" tabindex="-1" aria-labelledby="party-requirements-heading" @if($canManage) data-context-manage-requirements @endif>
    <div class="rd-section-heading"><h2 id="party-requirements-heading">Requirements</h2></div>
    @if($report['requirements']->isEmpty())
        <p class="context-secondary mb-0">No requirements have been recorded for this interested party.</p>
    @else
        @if($canManage && empty($isPreview))
            <div class="context-toolbar-actions mb-2" data-context-bulk data-edit-url="{{ route('editparty') }}" data-selection="context-requirement-selection" hidden>
                <span data-context-selected role="status">0 selected</span>
                <button type="button" class="btn btn-sm btn-outline-primary" data-context-edit-selected disabled>Edit selected</button>
            </div>
        @endif
        <div class="table-responsive" role="region" aria-label="Interested party requirements table" tabindex="0">
            <table class="table risk-module-table context-requirement-table">
                <thead><tr>
                    @if($canManage && empty($isPreview))<th scope="col"><span class="sr-only">Select</span></th>@endif
                    <th scope="col">Reference</th>
                    <th scope="col">Requirement</th>
                    <th scope="col">Monitoring methodology</th>
                    <th scope="col">Accountability</th>
                    @if($showReview)<th scope="col">Next review</th>@endif
                    @if($canManage)<th scope="col">Actions</th>@endif
                </tr></thead>
                <tbody>
                    @foreach($report['requirements'] as $requirement)
                        <tr id="requirement-{{ $requirement->id }}">
                            @if($canManage && empty($isPreview))
                                <td><input type="checkbox" value="{{ $requirement->id }}" aria-label="Select requirement {{ $requirement->reqid ?: $requirement->id }}" data-context-selection="context-requirement-selection"></td>
                            @endif
                            <th scope="row" class="context-requirement-ref">{{ $report['reference'] }}/{{ $requirement->reqid ?: $requirement->id }}</th>
                            <td>
                                {{ filled($requirement->reqip) ? $requirement->reqip : 'Requirement text missing' }}
                                @if(!empty($requirement->source_reference))<small class="d-block">Source {{ $requirement->source_reference }}</small>@endif
                                @if(!empty($requirement->applicability))<small class="d-block">{{ $requirement->applicability }}</small>@endif
                                @if(!empty($requirement->applicability_reason))<small class="d-block">{{ $requirement->applicability_reason }}</small>@endif
                            </td>
                            <td>{{ filled($requirement->monitoring) ? $requirement->monitoring : '—' }}</td>
                            <td>{{ filled($requirement->accountability) ? $requirement->accountability : '—' }}</td>
                            @if($showReview)
                                @php
                                    [$reviewLabel, $reviewTone] = app(\App\Services\ContextReview::class)->schedule($requirement->next_review_on ?? null);
                                @endphp
                                <td>
                                    @include('shared.tables.workflow-status', ['workflowStatus' => $reviewLabel, 'workflowTone' => $reviewTone])
                                    @if(!empty($requirement->next_review_on))<small class="d-block">{{ $register->date($requirement->next_review_on) }}</small>@endif
                                </td>
                            @endif
                            @if($canManage)
                                <td class="context-requirement-actions">
                                    @if($showReview)
                                        <a class="btn btn-sm btn-outline-primary mb-1" href="{{ route('user.context.review-record', ['requirements', $requirement->id]) }}">Record review</a>
                                    @endif
                                    <a class="btn btn-sm btn-outline-primary mb-1" href="{{ route('editparty', ['val' => $requirement->id]) }}">Edit</a>
                                    <form method="POST" action="{{ route('deleteparty') }}" data-context-confirm="Remove this requirement?">
                                        @csrf
                                        <input type="hidden" name="val" value="{{ $requirement->id }}">
                                        <button class="btn btn-sm btn-outline-danger mb-1" type="submit">Remove</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
