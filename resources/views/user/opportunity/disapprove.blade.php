@extends(request()->boolean('_dialog') ? 'layouts.module-dialog' : 'layouts.multiselect')
@section('record-workflow-module', 'opportunity')
@section('record-workflow-title', 'Decline opportunity')
@section('record-workflow-record', 'true')
@section('content')
<div class="content">
    <div class="block block-rounded record-intake-card">
        <div class="block-content block-content-full">
            <form class="record-workflow-form risk-module-form" action="{{ route('opportunity.disapproveopp_post') }}" method="post">
                @if(request()->boolean('_dialog'))
                    <input type="hidden" name="_dialog" value="1">
                @endif
                @csrf
                <input type="hidden" name="id" value="{{ $id }}">
                <p class="record-intake-hint">Record why the opportunity is being declined.</p>
                @include('shared.forms.submission-errors')
                <div class="form-group">
                    <label for="decline-reason">Reason for declining</label>
                    <textarea id="decline-reason" rows="5" class="form-control" name="reason" required></textarea>
                </div>
                <div class="form-group">
                    <label for="example-select2-multiple">Additional email notification</label>
                    <select data-people-select class="js-select2 form-control" id="example-select2-multiple" name="additional[]" multiple>
                        @foreach($user as $u)
                            <option value=" {{ $u->email }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="record-intake-actions">
                    <button type="submit" class="btn btn-primary">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="one-modal-apps" tabindex="-1" role="dialog" aria-labelledby="one-modal-apps" aria-hidden="true">
                <div class="modal-dialog modal-sm" role="document">
                    <div class="modal-content">
                        <div class="block block-rounded block-themed block-transparent mb-0">
                            <div class="block-header bg-primary-dark">
                                <h3 class="block-title">Options</h3>
                                <div class="block-options">
                                    <button type="button" class="btn-block-option" data-dismiss="modal" aria-label="Close">
                                        <i class="si si-close"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="block-content block-content-full">
                                <div class="row gutters-tiny">
                                   
                                    <div class="col-6">
                                       <a class="block block-rounded block-link-shadow bg-body" href="{{ route('opportunity.oppindex') }}">
                                            <div class="block-content text-center">
                                                <i class="far fa-list-alt fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                    Register
                                                </p>
                                            </div>
                                        </a>
                                       </div>
                                       <div class="col-6">
                                        <a class="block block-rounded block-link-shadow bg-body mb-0" href="/{{ route('opportunity.oppaccomplished') }}">
                                            <div class="block-content text-center">
                                                <i class="fas fa-check-circle fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                    Accomplished
                                                </p>
                                            </div>
                                        </a>
                                         </div>
                                                                      
                                    <div class="col-6">
                                        <a class="block block-rounded block-link-shadow bg-body mb-0" href='{{ route('opportunity.oppanalysis') }}'>
                                            <div class="block-content text-center">
                                                <i class="fas fa-chart-bar fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                    Analysis
                                                </p>
                                            </div>
                                        </a>
                                        <!-- END Payments -->
                                    </div> 
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
<!-- END Apps Modal -->

@endsection
