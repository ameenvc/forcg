@extends('layouts.backend')

@section('content')
<div class="content cgbod-form risk-register risk-module-page vendor-page">
    @include('user.vendor.workspace-header', ['vendorTitle' => 'Supplier scorecard', 'vendorEmbeddedHeader' => true])
    <div class="vendor-page-body admin-home">
        <section class="admin-home-panel mb-3">
            <div class="d-flex justify-content-between flex-wrap">
                <h2 class="h5">{{ $vendor->vendor_name }} · VEN{{ $vendor->id }}</h2>
                <a href="{{ route('vendor.detail', $vendor->id) }}">Vendor record</a>
            </div>
            @if(session('msg'))<p class="alert alert-success">{{ session('msg') }}</p>@endif
            @if($errors->any())<p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>@endif
            <form class="register-filters mb-3" method="get" action="{{ route('vendor.procurement.scorecard', $vendor->id) }}">
                <label>From<input type="date" class="form-control" name="from" required value="{{ $scorecard['from'] }}"></label>
                <label>To<input type="date" class="form-control" name="to" required value="{{ $scorecard['to'] }}"></label>
                <div class="align-self-end"><button class="btn btn-primary">Apply period</button></div>
            </form>
            @include('user.vendor._procurement-metrics')
        </section>
        @if($draft)
            <p class="alert alert-info">Evaluation evidence is ready for the {{ $draft->due_date }} due date. Start the evaluation from the Vendor Register to attach it.</p>
        @endif
        @if($canLinkRisk || $risks->isNotEmpty() || $ncrs->isNotEmpty())
            <section class="admin-home-panel mb-3">
                <h2 class="h5">Related risks and corrective actions</h2>
                @foreach($risks as $risk)
                    <p class="mb-2"><a href="{{ route('risk.detail', $risk->Rid) }}">{{ $risk->grp_id }} · {{ $risk->riskname }}</a></p>
                @endforeach
                @foreach($ncrs as $ncr)
                    <p class="mb-2"><a href="{{ route('corrective.detail', $ncr->id) }}">{{ $ncr->title }}</a> · {{ $ncr->processstage }}</p>
                @endforeach
                @if($canLinkRisk)
                    <form method="post" action="{{ route('vendor.procurement.link-risk', $vendor->id) }}" class="form-inline mt-3">
                        @csrf
                        <label for="supplier-risk-id" class="mr-2">Enterprise risk record number</label>
                        <input class="form-control mr-2" id="supplier-risk-id" type="number" name="risk_id" min="1" required>
                        <button class="btn btn-outline-primary">Link risk</button>
                    </form>
                @endif
            </section>
        @endif
        @if($qualificationTypes)
            <section class="admin-home-panel mb-3">
                <h2 class="h5">Qualification expiry</h2>
                @foreach($qualificationTypes as $kind => $label)
                    @php($document = $qualifications->get($kind))
                    <p class="mb-2"><strong>{{ $label }}</strong> ·
                        {{ $document ? $document->reference.' · Expires '.$document->expires_on : 'No evidence recorded' }}
                        @if($document && $document->expires_on < today()->toDateString())<span class="badge badge-danger">Expired</span>@endif
                    </p>
                @endforeach
                @if($canEditQualification)
                    <form class="register-filters" method="post" action="{{ route('vendor.automation.qualification', $vendor->id) }}">
                        @csrf
                        <label>Document type<select class="form-control" name="kind">@foreach($qualificationTypes as $kind => $label)<option value="{{ $kind }}">{{ $label }}</option>@endforeach</select></label>
                        <label>Evidence reference<input class="form-control" name="reference" maxlength="150" required></label>
                        <label>Expiry date<input class="form-control" name="expires_on" type="date" required></label>
                        <div><button class="btn btn-primary">Save qualification</button></div>
                    </form>
                @endif
            </section>
        @endif
        @if(config('risk_ai.enabled'))
            <section class="admin-home-panel mb-3">
                <form method="post" action="{{ route('vendor.procurement.review', $vendor->id) }}">
                    @csrf
                    <input type="hidden" name="from" value="{{ $scorecard['from'] }}">
                    <input type="hidden" name="to" value="{{ $scorecard['to'] }}">
                    <button class="btn btn-outline-primary"><i class="fa fa-magic mr-1" aria-hidden="true"></i> Draft evidence summary</button>
                    <button class="btn btn-outline-primary" type="submit" name="purpose" value="improvement">Draft supplier improvement action</button>
                </form>
                @isset($review)
                    <p class="mt-3">{{ $review['review']['summary'] }}</p>
                    @foreach(['gaps' => 'Evidence gaps', 'proposed_controls' => 'Suggested follow-up', 'questions' => 'Reviewer questions'] as $key => $label)
                        @if(!empty($review['review'][$key]))
                            <h3 class="h6">{{ $label }}</h3>
                            <ul>@foreach($review['review'][$key] as $item)<li>{{ $item }}</li>@endforeach</ul>
                        @endif
                    @endforeach
                    @if($canOpenCorrective)<a class="btn btn-outline-primary" href="{{ url('/user/corrective/addcorrective') }}">Open Add NCR</a>@endif
                @endisset
            </section>
        @endif
    </div>
</div>
@endsection
