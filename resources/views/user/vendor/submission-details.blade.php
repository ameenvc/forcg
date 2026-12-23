@php $answers = json_decode($submission->answers, true) ?: []; @endphp
<ul>
    @foreach((json_decode($submission->criteria) ?: []) as $criterion)
        @php
            $answer = $answers[$criterion->id] ?? null;
            $requiredRating = $vendor->vendor_type === 'critical' ? ($criterion->critical_min_rating ?? null) : null;
            $mandatoryFailure = $requiredRating && (!is_numeric($answer) || (int) $answer < $requiredRating);
        @endphp
        <li @if($mandatoryFailure || (is_numeric($answer) && (int) $answer <= 1)) class="text-danger" @endif>
            {{ $criterion->question }} · {{ $answer === 'na' ? 'Not applicable' : ($answer !== null ? $answer.'/4' : '—') }}
            @if($mandatoryFailure)<strong class="d-block">Required rating missed · minimum {{ $requiredRating }}/4</strong>@endif
        </li>
    @endforeach
</ul>
@if($submission->notes)
    <h4 class="h6">Notes and evidence references</h4>
    <p class="vendor-submission-notes">{{ $submission->notes }}</p>
@endif
@if($submissionFiles->isNotEmpty())<h4 class="h6">Evidence attachments</h4>@endif
@foreach($submissionFiles as $file)
    <a class="d-block" href="{{ route('vendor.cycle.evidence', $file->id) }}">{{ $file->original_name }}</a>
@endforeach
