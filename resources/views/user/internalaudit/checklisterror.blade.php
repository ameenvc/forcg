@extends('pages.datatables')
@section('content')
<div class="content risk-module-page audit-workspace risk-form-page" data-audit-legacy="checklisterror">
@include('user.audit.shared.legacy',['auditLegacyView'=>'user.internalaudit.checklisterror'])
<div class="audit-legacy-content">
<div class="content">
@include('user.internalaudit.checklistheader')
    <div class="block block-rounded" >
        <div class="block-content block-content-full">
                <div class="content">
                    <div class="block block-rounded" >
                        <div class="block-content block-content-full">
                        <div class="row">
                                <div class="col-lg-12 col-md-6">
                                    <div class="text-danger text-center">
                                        No matching records
                                    </div>
                                    <div class="text-dark text-center">
                                        <i class="fa fa-backward"></i>
                                        <a class="link-fx text-black" href="{{url('/user/internalaudit/checklistdetails/'.$checklist->id)}}">Back</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
        </div>
    </div>
</div>

</div>
</div>
@endsection

