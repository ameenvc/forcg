@extends('pages.datatables')
@section('content')
@include('user.customer.shared.assets')
@php
    $statuses = ['poor'=>['Poor','status-red'],'below_average'=>['Below average','status-warning'],'fair'=>['Fair','status-warning'],'good'=>['Good','status-blue'],'excellent'=>['Excellent','status-success']];
    $ratings = ['0.4'=>'Excellent','0.3'=>'Good','0.2'=>'Average','0.1'=>'Poor','5'=>'Not applicable','10'=>'Not applicable','15'=>'Not applicable'];
@endphp
<div class="content cs-workspace risk-module-page" data-cs-history>
    @include('user.customer.shared.header',['csTitle'=>'Survey history','csSubtitle'=>$customer->customer,'csAction'=>[route('customer.register'),'Back to customers']])
    @include('user.customer.shared.nav',['csPage'=>'history'])
    <div class="cs-summary" aria-label="Survey summary">
        <div><span>Responses</span><strong>{{ $data->count() }}</strong></div>
        <div><span>Latest score</span><strong>{{ $data->isEmpty() ? '—' : round((float) $data->first()->overall_score, 2).'%' }}</strong></div>
        <div><span>Average score</span><strong>{{ $data->isEmpty() ? '—' : round((float) $data->avg('overall_score'), 2).'%' }}</strong></div>
    </div>
    <section class="cs-panel">
        <div class="cs-toolbar">
            <label class="register-search"><i class="fa fa-search" aria-hidden="true"></i><span class="sr-only">Search responses</span><input type="search" class="form-control" data-cs-search placeholder="Search survey responses"></label>
            <label class="sr-only" for="cs-history-type">Survey type</label><select id="cs-history-type" class="form-control cs-type" data-cs-type-filter><option value="">All survey types</option><option>Product</option><option>Service</option><option>Project</option><option>General</option></select>
            <div class="dropdown ml-sm-auto">
                <button class="btn btn-outline-primary dropdown-toggle" type="button" data-toggle="dropdown"><i class="fa fa-download mr-1" aria-hidden="true"></i>Export</button>
                <div class="dropdown-menu dropdown-menu-right">@foreach(['excel'=>'Excel','word'=>'Word','pdf'=>'PDF'] as $key=>$label)<button type="button" class="dropdown-item" data-cs-export="{{ $key }}">{{ $label }}</button>@endforeach</div>
            </div><button type="button" class="btn btn-outline-primary" data-cs-print><i class="fa fa-print mr-1" aria-hidden="true"></i>Print page</button>
            <label class="cs-rows">Rows <select class="form-control" data-cs-rows><option>10</option><option selected>25</option><option>50</option><option>100</option></select></label>
        </div>
        <div class="table-responsive">
            <table class="table risk-module-table cs-table" data-cs-history-table>
                <thead><tr><th scope="col">Survey date</th><th scope="col">Type</th><th scope="col">Respondent</th><th scope="col">Position</th><th scope="col">Score</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                @foreach($data as $response)
                    @php($status = $statuses[$response->status] ?? ['Unclassified','status-secondary'])
                    <tr>
                        <td data-order="{{ $response->evaluation_date }}">{{ \App\Helpers\SafetyDisplay::date($response->evaluation_date) }}</td>
                        <td>{{ ucfirst($response->type ?: 'general') }}</td><td>{{ $response->filled_by_name ?: '—' }}</td><td>{{ $response->filled_by_position ?: '—' }}</td>
                        <td data-order="{{ $response->overall_score }}"><strong>{{ round((float) $response->overall_score, 2) }}%</strong> <span class="status {{ $status[1] }}">{{ $status[0] }}</span></td>
                        <td><button type="button" class="btn register-view-button" aria-label="View survey response" data-cs-view-response="cs-response-{{ $response->id }}"><i class="far fa-eye" aria-hidden="true"></i></button></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @foreach($data as $response)
        <template id="cs-response-{{ $response->id }}">
            <p><strong>{{ $response->filled_by_name ?: 'Respondent' }}</strong> · {{ ucfirst($response->type ?: 'general') }} · {{ round((float) $response->overall_score, 2) }}%</p>
            @if($response->comment)<h3>Comments</h3><p class="cs-wrap">{{ $response->comment }}</p>@endif
            @if($response->customerSurveyRegister && $displayFields->isNotEmpty())
                <dl class="cs-answer-list">
                    @foreach($displayFields as $field)
                        @include('user.customer.shared.custom-field-value', [
                            'fieldInvitation' => $response->customerSurveyRegister,
                            'fileRoute' => 'customer.history-attachment',
                            'fileParameters' => ['id' => $customer->id, 'response' => $response->id],
                        ])
                    @endforeach
                </dl>
            @endif
            <h3>Answers</h3>
            <dl class="cs-answer-list">
                @forelse((array) $response->answers as $index=>$answer)
                    <div><dt>{{ is_array($answer) ? $answer['question'] : 'Question '.($loop->iteration) }}</dt><dd>{{ $ratings[(string) (is_array($answer) ? $answer['rating'] : $answer)] ?? 'Unavailable' }}@if(is_array($answer) && !empty($answer['comment']))<p class="cs-wrap mb-0">{{ $answer['comment'] }}</p>@endif</dd></div>
                @empty<p>No answers were recorded for this survey.</p>@endforelse
            </dl>
        </template>
    @endforeach
    <div class="modal fade cs-dialog" id="cs-response" tabindex="-1" role="dialog" aria-labelledby="cs-response-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document"><div class="modal-content">
            <div class="modal-header"><h2 class="modal-title" id="cs-response-title">Survey response</h2><button type="button" class="close" data-dismiss="modal" aria-label="Close">×</button></div>
            <div class="modal-body" data-cs-response-body></div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button></div>
        </div></div>
    </div>
</div>
@endsection
