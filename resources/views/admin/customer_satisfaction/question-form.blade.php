@include('user.customer.shared.assets')
<div class="content cs-workspace risk-module-page">
    @include('user.customer.shared.header', ['csTitle'=>$questionRecord ? 'Edit survey question' : 'Add survey question','csSubtitle'=>ucfirst($surveyType ?: 'general').' survey','csAction'=>[route('admin.customer.evaluationDetails'),'Survey settings']])
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form class="cs-panel cs-padded cs-question-form" action="{{ route($questionRecord ? 'admin.customer.updateQstn' : 'admin.customer.insertQstn') }}" method="POST">
        @csrf
        @if($questionRecord)<input type="hidden" name="id" value="{{ $questionRecord->id }}">@else<input type="hidden" name="type" value="{{ $surveyType }}">@endif
        <div class="form-group"><label for="cs-question">Question *</label><textarea class="form-control" id="cs-question" name="qstn" rows="4" maxlength="1000" required>{{ old('qstn',$questionRecord->question ?? '') }}</textarea></div>
        <div class="form-group"><label for="cs-weight">Weight *</label><select class="form-control" id="cs-weight" name="score" required><option value="">Select weight</option>@foreach([5,10,15] as $weight)<option value="{{ $weight }}" {{ (int) old('score',$questionRecord->score ?? 0) === $weight ? 'selected' : '' }}>{{ $weight }}</option>@endforeach</select></div>
        <div class="cs-form-actions"><button class="btn btn-primary" type="submit">Save question</button></div>
    </form>
</div>
