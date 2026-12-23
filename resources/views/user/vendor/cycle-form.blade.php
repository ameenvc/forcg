@extends('layouts.backend')
@section('content')
<div class="content cgbod-form risk-register risk-module-page vendor-page">
    @include('user.vendor.workspace-header', ['vendorTitle' => $submitted ? 'Vendor evaluation submission' : 'Evaluate vendor', 'vendorEmbeddedHeader' => true])
    <div class="admin-home vendor-page-body">
    <section class="admin-home-panel vendor-form-panel">
        <div class="admin-home-panel-heading">
            <div><h2>{{ $vendor->vendor_name }}</h2><p>{{ $roleLabel }} · Cycle {{ $cycle->id }}</p></div>
            <a class="btn btn-sm btn-outline-primary" href="{{ route('vendor.my-evaluations') }}">My evaluations</a>
        </div>
        @if(session('msg'))<p class="alert alert-success" role="status">{{ session('msg') }}</p>@endif
        @if($cycle->due_date ?? null)<p>Cycle due {{ \App\Helpers\SafetyDisplay::date($cycle->due_date) }}</p>@endif
        @if($previous)
            <div class="alert alert-info"><strong>Returned for revision</strong><p class="mb-0">{{ $previous->reason }}</p></div>
        @endif
        @include('user.vendor.linked-correctives')
        @if(!empty($procurementEvidence))
            <h3 class="h5">Procurement evidence for this cycle</h3>
            @include('user.vendor._procurement-metrics', ['scorecard' => $procurementEvidence])
        @endif
        @if($submitted)
            <div class="vendor-submission-summary">
                @include('user.vendor.score-gauge', ['score' => $submitted->score, 'scoreLabel' => 'Submitted score'])
                <div>
                    <h3 class="h5">Submitted ratings</h3>
                    @include('user.vendor.submission-details', ['submission' => $submitted, 'submissionFiles' => $submittedEvidence])
                </div>
            </div>
        @else
            @if($errors->any())<p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>@endif
            @if(!empty($cycle->rubric_type))
                <p>Evaluation type · {{ $cycle->rubric_type === 'service' ? 'Service provider' : 'Product' }}</p>
            @else
            <form method="get" class="mb-3">
                <label for="rubric-type">Evaluation type</label>
                <select id="rubric-type" name="rubric_type" class="form-control">
                    <option value="product">Product</option>
                    <option value="service" {{ request('rubric_type') === 'service' ? 'selected' : '' }}>Service provider</option>
                </select>
                <button type="submit" class="btn btn-outline-primary mt-2">Load criteria</button>
            </form>
            @endif
            @if($criteria->isEmpty())<p>No scoring criteria are configured for this role and evaluation type.</p>@else
            <form method="post" enctype="multipart/form-data" action="{{ route('vendor.cycle.save', [$cycle->id, $role]) }}">
                @csrf
                <input type="hidden" name="version" value="{{ $version }}">
                <input type="hidden" name="rubric_type" value="{{ request('rubric_type') }}">
                <h3 class="h5">Scoring criteria</h3>
                <p>The approved score is the average of the three role scores. Each role carries equal weight.</p>
                <p>Rate each criterion from 0 (not met) to 4 (fully met). Select Not applicable where needed.</p>
                @php
                    $priorAnswers = json_decode($previous->answers ?? '{}', true) ?: [];
                    $draftAnswers = json_decode($draft->answers ?? '{}', true) ?: [];
                @endphp
                @foreach($criteria as $criterion)
                    @php
                        $selectedAnswer = (string) old('answers.'.$criterion->id, $draftAnswers[$criterion->id] ?? $priorAnswers[$criterion->id] ?? '');
                    @endphp
                    <fieldset class="vendor-rating-question">
                        <legend>{{ $criterion->question }}</legend>
                        @if($vendor->vendor_type === 'critical' && !empty($criterion->critical_min_rating))
                            <p class="mb-2 text-muted">Required rating for critical vendors {{ $criterion->critical_min_rating }}/4</p>
                        @endif
                        <div class="vendor-rating-options">
                            @foreach(['0' => 'Not met', '1' => 'Mostly unmet', '2' => 'Partly met', '3' => 'Mostly met', '4' => 'Fully met', 'na' => 'Not applicable'] as $value => $meaning)
                                <label class="vendor-rating-option">
                                    <input type="radio" name="answers[{{ $criterion->id }}]" value="{{ $value }}"
                                           @if($loop->first) required @endif @if($selectedAnswer === (string) $value) checked @endif>
                                    <span class="vendor-rating-value">{{ $value === 'na' ? 'N/A' : $value }}<small>{{ $meaning }}</small></span>
                                </label>
                            @endforeach
                        </div>
                        @if(isset($priorAnswers[$criterion->id]))<small class="text-muted">Previous rating {{ $priorAnswers[$criterion->id] === 'na' ? 'Not applicable' : $priorAnswers[$criterion->id].'/4' }}</small>@endif
                    </fieldset>
                @endforeach
                <div class="form-group"><label for="evaluation-notes">Notes and evidence references</label><textarea class="form-control" id="evaluation-notes" name="notes" maxlength="2000" rows="3">{{ old('notes', $draft->notes ?? $previous->notes ?? '') }}</textarea></div>
                <div class="form-group">
                    <label for="evaluation-evidence">Evidence attachments</label>
                    <input class="form-control" type="file" id="evaluation-evidence" name="evidence[]" accept=".pdf,.jpg,.jpeg,.png" multiple aria-describedby="evaluation-evidence-help">
                    <small id="evaluation-evidence-help" class="form-text text-muted">Up to five PDF, JPG or PNG files, 5 MB per file. Attachments are saved when you submit.</small>
                    @foreach(array_merge($errors->get('evidence'), ...array_values($errors->get('evidence.*'))) as $error)
                        <p class="text-danger mb-1">{{ $error }}</p>
                    @endforeach
                </div>
                <div class="record-intake-actions workflow-decision" role="group" aria-label="Evaluation actions">
                    @if($draftReady)
                        <button class="btn workflow-decision-button workflow-decision-button--secondary" type="submit" name="operation" value="draft" formnovalidate>Save draft</button>
                    @endif
                    <button class="btn workflow-decision-button workflow-decision-button--primary" type="submit">Submit evaluation</button>
                </div>
            </form>
            @endif
        @endif
    </section>
    </div>
</div>
@endsection
