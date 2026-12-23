@extends('layouts.simple')
@section('content')
@include('user.customer.shared.assets')
<div class="content cs-workspace cs-survey">
    @include('user.customer.shared.header',['csLabel'=>'Customer feedback','csTitle'=>'Customer satisfaction survey','csSubtitle'=>$data->customer.($type ? ' · '.ucfirst($type).' survey' : '')])
    @if($brand['name'] || $brand['logo'])
        <div class="d-flex align-items-center mb-3">
            @if($brand['logo'])<img class="mr-3" src="{{ $brand['logo'] }}" alt="{{ $brand['name'] ? '' : 'Organization logo' }}" style="max-width:150px;max-height:56px">@endif
            @if($brand['name'])<strong>{{ $brand['name'] }}</strong>@endif
        </div>
    @endif
    @if($customer_details->isEmpty())
        <section class="cs-panel cs-padded"><p class="mb-0">This survey has no questions yet. Please contact the sender for an updated link.</p></section>
    @else
        <form class="cs-panel cs-padded" data-cs-survey data-url="{{ route('customer.ajax_evaluation') }}" data-id="{{ $data->id }}" data-type="{{ $type }}" data-version="{{ $questionnaireVersion }}" data-invitation="{{ $invitation->survey_register_uid ?? '' }}" novalidate>
            @csrf
            @if($invitation && $displayFields->isNotEmpty())
                <dl class="cs-answer-list">
                    @foreach($displayFields as $field)
                        @include('user.customer.shared.custom-field-value', [
                            'fieldInvitation' => $invitation,
                            'fileRoute' => 'customer.survey-attachment',
                            'fileParameters' => ['id' => $data->id, 'type' => $type, 'invitation' => $invitation->survey_register_uid],
                        ])
                    @endforeach
                </dl>
            @endif
            <div class="cs-progress">
                <div><strong data-cs-progress-label>0 of {{ $customer_details->count() }} answered</strong><progress data-cs-progress value="0" max="{{ $customer_details->count() }}" aria-label="Survey progress"></progress></div>
                <span data-cs-score-label hidden><strong>Score preview</strong> <output data-cs-score></output></span>
            </div>
            <div class="cs-inline-feedback" data-cs-survey-feedback role="status" aria-live="polite" tabindex="-1" hidden></div>
            <div data-cs-survey-fields>
                <p>Choose one rating per question. Use Not applicable for up to half of the questions.</p>
                <div class="cs-form-grid">
                    <div class="form-group"><label for="cs-name">Your name *</label><input class="form-control" id="cs-name" name="filled_by_name" maxlength="255" autocomplete="name" required></div>
                    <div class="form-group"><label for="cs-position">Position</label><input class="form-control" id="cs-position" name="filled_by_position" maxlength="255" autocomplete="organization-title"></div>
                </div>
                @foreach($customer_details as $question)
                    <fieldset class="cs-rating" data-cs-question="{{ $question->id }}" data-weight="{{ $question->score }}">
                        <legend>{{ $question->question }}</legend>
                        <div class="cs-rating-options">
                            @foreach(['0.4'=>'Excellent','0.3'=>'Good','0.2'=>'Average','0.1'=>'Poor','na'=>'Not applicable'] as $value=>$label)
                                <label><input type="radio" name="rating-{{ $question->id }}" value="{{ $value === 'na' ? $question->score : $value }}" required> {{ $label }}</label>
                            @endforeach
                        </div>
                        <button type="button" class="btn btn-link px-0" data-cs-comment-toggle aria-expanded="false" aria-controls="cs-question-comment-{{ $question->id }}">Add comment</button>
                        <div id="cs-question-comment-{{ $question->id }}" data-cs-question-comment hidden>
                            <label for="cs-comment-{{ $question->id }}">Comment <span data-cs-required-comment hidden>(required)</span></label>
                            <textarea class="form-control" id="cs-comment-{{ $question->id }}" name="question_comments[{{ $question->id }}]" maxlength="1000" rows="3"></textarea>
                        </div>
                    </fieldset>
                @endforeach
                <div class="form-group mt-4"><label for="cs-comment">Additional comments</label><textarea class="form-control" id="cs-comment" name="comment" maxlength="1000" rows="4"></textarea></div>
                <div class="cs-form-actions"><button type="submit" class="btn btn-primary">Submit feedback</button></div>
            </div>
        </form>
    @endif
</div>
@endsection
