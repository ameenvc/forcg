@extends('layouts.backend')
@section('content')
<div class="content hr-workspace risk-module-page">
    @include('user.hr.shared.header',['hrTitle'=>'Training evaluation questions','hrSection'=>'training'])
    <section class="hr-form-panel">
        <form method="POST" action="{{ url('/user/hr/submitqstn') }}">
            @csrf
            <label for="qstn">New question *</label>
            <div class="input-group"><input class="form-control" id="qstn" name="qstn" value="{{ old('qstn') }}" maxlength="255" required><div class="input-group-append"><button class="btn btn-primary" type="submit">Add question</button></div></div>
        </form>
        <hr>
        @forelse($data as $question)
            <div class="hr-question-row">
                <form method="POST" action="{{ url('/user/hr/editqstns') }}" class="flex-grow-1">
                    @csrf
                    <input type="hidden" name="id" value="{{ $question->id }}">
                    <label for="question-{{ $question->id }}" class="sr-only">Question {{ $loop->iteration }}</label>
                    <div class="input-group"><input class="form-control" id="question-{{ $question->id }}" name="item" value="{{ (string) old('id') === (string) $question->id ? old('item') : $question->item }}" maxlength="255" required><div class="input-group-append"><button class="btn btn-outline-primary" type="submit">Save</button></div></div>
                </form>
                <form method="POST" action="{{ url('/user/hr/CarryQstnID') }}" data-hr-delete>
                    @csrf @method('DELETE')
                    <input type="hidden" name="val" value="{{ $question->id }}">
                    <button class="btn btn-outline-danger" aria-label="Delete question {{ $loop->iteration }}" type="submit"><i class="far fa-trash-alt" aria-hidden="true"></i></button>
                </form>
            </div>
        @empty<p class="text-muted mb-0">No questions yet.</p>@endforelse
    </section>
</div>
@endsection
