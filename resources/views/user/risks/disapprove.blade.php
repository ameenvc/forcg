@extends(request()->boolean('_dialog') ? 'layouts.module-dialog' : 'layouts.backend')

@section('content')
@include('shared.forms.risk-assets')
<div class="content risk-form-page risk-form-shell risk-module-page">
    @include('shared.forms.risk-page-header', ['formTitle' => 'Request changes', 'formDescription' => 'Explain the changes required so the risk owner can respond.'])
    @include('shared.forms.submission-errors')
    <div class="block block-rounded">
        <div class="block-content block-content-full">
            <p><strong>{{ $risk->grp_id }}</strong> · {{ $risk->riskname }}</p>
            <form class="risk-module-form" action="{{ route('risk.disapprovingg', [], false) }}" method="post">
                @csrf
                <input type="hidden" name="id" value="{{ $risk->Rid }}">
                <input type="hidden" name="_record_version" value="{{ app(AppServicesModuleRecordVersion::class)->token($risk) }}">
                <div class="form-group">
                    <label for="risk-change-reason">Changes required</label>
                    <textarea rows="6" class="form-control @error('reason') is-invalid @enderror" id="risk-change-reason" name="reason" maxlength="2000" required>{{ old('reason') }}</textarea>
                    @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="risk-form-actions">
                    <a class="btn btn-outline-primary" href="{{ route('risk.detail', $risk->Rid) }}">Cancel</a>
                    <button type="submit" class="btn btn-primary">Request changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
