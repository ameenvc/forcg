<style>
    .bg-purple {
        background-color: #430AFA;
        font-size: 0.80rem;
    }
    .sortable-field {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 0;
        border: 1px solid #ddd;
    }

    .field-group {
        display: grid;
        grid-template-columns: 140px 1fr;
        border-bottom: 1px solid #ddd;
        cursor: move;
    }

    .field-label {
        background: #f1f1f1;
        padding: 10px;
        font-weight: 500;
        font-size: 0.75rem;
        cursor: default;
    }

    .field-value {
        background: #fff;
        padding: 10px;
        font-size: 0.75rem;
        cursor: default;
    }

    .field-group.sortable-ghost {
        opacity: 0.4;
    }
</style>
<head>
    <link rel="stylesheet" href="{{asset('css/user/customer/show_question.css')}}">
    <link rel="stylesheet" href="{{asset('css/user/vendor/gauge_chart.css')}}">
    <link rel="stylesheet" href="{{asset('js/plugins/flatpickr/flatpickr.min.css')}}">
</head>
<div>
    @php
        $clientDetails = App\ClientDetail::first();
    @endphp
    <div class="d-flex justify-content-between" style="opacity: 0.6;">
        <div style="width: 25%">
            <img style="width: 5rem; height: 5rem;" id="imgPreview" src="{{ asset("storage/clientlogos/". $clientDetails->client_logo) }}" alt="CompanyLogo">
        </div>
        <div style="width: 50%" class="d-flex flex-column align-items-center justify-content-end">
            <h5 style="margin: 0 0 10px 0">{{ $clientDetails->company_name }}</h5>
            <span class="font-weight-bold  bg-purple text-white pr-5 pl-5 m-0">Customer Satisfaction Survey</span>
        </div>
        <div style="width: 25%" class="d-flex flex-column justify-content-center align-items-end">
            <span style="font-size: 0.75rem">Date: <span style="font-weight: 600">{{now()->format('d M Y')}}</span></span>
        </div>
    </div>
    <div style="margin-top: 2rem;">
        <div id="sortable-field" class="sortable-field">

            <div class="field-group" data-group="customer_name" data-index="{{array_shift($field_index)}}">
                <div class="field-label">
                    <i class="drag-handle fa fa-grip-vertical"></i>
                    <div  style="display: inline-block">Customer Name</div>
                </div>
                <div class="field-value">
                    Customer ABC
                </div>
            </div>

            <div class="field-group" data-group="location" data-index="{{array_shift($field_index)}}">
                <div class="field-label">
                    <i class="drag-handle fa fa-grip-vertical"></i>
                    <div  style="display: inline-block">Location</div>
                </div>
                <div class="field-value">
                    Location 1
                </div>
            </div>

            <div class="field-group" data-group="products" data-index="{{array_shift($field_index)}}">
                <div class="field-label">
                    <i class="drag-handle fa fa-grip-vertical"></i>
                    <div style="display: inline-block">Product/Services</div>
                </div>
                <div class="field-value">
                    Product ABC
                </div>
            </div>
            {!!$fields!!}
            {!!$addonfield!!}
        </div>
    </div>
    <div  style="margin-top: 2rem; opacity: 0.6;">
        @php
            $customer_details = [
                (object)[
                    'question' => "Question 1?",
                    'score' => 10
                ],
                (object)[
                    'question' => "Question 2?",
                    'score' => 5
                ],
                (object)[
                    'question' => "Question 3?",
                    'score' => 15
                ],
            ];
        @endphp
        <table class="table table-bordered table-vcenter js-dataTable-full" id="main_table">
            <thead id="end_user_thead">
                <tr class="z-index-class">
                    <th class="text-center" style="font-size:10px;text-transform:capitalize;">Sl.no</th>
                    <th class="text-center" style="font-size:10px;text-transform:capitalize;">
                        Questions
                    </th>
                    <th class="text-center" style="font-size:10px;text-transform:capitalize;">
                        Excellent
                    </th>
                    <th class="text-center" style="font-size:10px;text-transform:capitalize;">Good</th>
                    <th class="text-center" style="font-size:10px;text-transform:capitalize;">Average
                    </th>
                    <th class="text-center" style="font-size:10px;text-transform:capitalize;">Poor</th>
                    <th class="text-center" style="font-size:10px;text-transform:capitalize;">N/A</th>
                    <th class="text-center" style="font-size:10px;text-transform:capitalize">Weightage
                    </th>
                    <th class="text-center" style="font-size:10px;text-transform:capitalize">Comment</th>
                </tr>
            </thead>
            @php $no = 0;@endphp
            <tbody id="hse_thead">
                @foreach($customer_details as $c)
                    <tr>
                        <td class="text-center font-size-sm">{{ $no + 1 }}</td>
                        <td class="text-left font-size-sm">
                            <label for="qp" style="font-size:10px;">{{ $c->question }}</label>
                        </td>
                        <td class="text-center font-size-sm big">
                            <label>
                                <input type="radio" name="qstn{{ $no }}" class="bigger-radio"
                                    value="0.4" disabled
                                >
                            </label>
                        </td>
                        <td class="text-center font-size-sm big" >
                            <label>
                                <input type="radio" name="qstn{{ $no }}" class="bigger-radio"
                                    value="0.3" disabled
                                >
                            </label>
                        </td>
                        <td class="text-center font-size-sm big" >
                            <label>
                                <input type="radio" name="qstn{{ $no }}" class="bigger-radio"
                                    value="0.2" disabled
                                >
                            </label>
                        </td>
                        <td class="text-center font-size-sm big">
                            <label>
                                <input type="radio" name="qstn{{ $no }}" class="bigger-radio"
                                        value="0.1" disabled
                                >
                            </label>
                        </td>
                        <td class="text-center font-size-sm big">
                            <label>
                                <input type="radio" name="qstn{{ $no }}" class="bigger-radio"
                                        value="{{ $c->score }}" disabled
                                >
                            </label>
                        </td>
                        <td class="text-center " style="font-size:10px;width: 50px;">
                            <label for="score" style="font-size: 10px;"> {{ $c->score }}</label>
                        </td>
                        <td>
                            <Button
                                class="btn btn-outline-primary comment-btn"
                                style="font-size:0.65rem"
                                disabled
                                type="button"
                            >Add
                                <svg class="accordion-chevron" style="width: 12px; height: 12px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </Button>
                        </td>
                    </tr>
                    @php $no++; @endphp
                @endforeach
            </tbody>
        </table>
        <br>
         <div class="form-group row">
            <div class="ml-auto mr-2">
                <button type="button" disabled class="btn btn-danger /*ml-auto d-flex*/" id="add_btn">
                    View score
                </button>
            </div>
        </div>
        <div class="form-group row" id="show_chart">
            <div class="col-4">
                <table class="table table-bordered">
                    <tbody class="bg-light small-font font-weight-bold">
                    <tr>
                        <th scope="row" class="bg-excellent"></th>
                        <td>89-100</td>
                        <td>Excellent</td>
                    </tr>
                    <tr>
                        <th scope="row" class="bg-good"></th>
                        <td>74-89</td>
                        <td>Good</td>
                    </tr>
                    <tr>
                        <th scope="row" class="bg-fair"></th>
                        <td>59-74</td>
                        <td>Fair</td>
                    </tr>
                    <tr>
                        <th scope="row" class="bg-below-average"></th>
                        <td>39-59</td>
                        <td>Below Average</td>
                    </tr>
                    <tr>
                        <th scope="row" class="bg-poor"></th>
                        <td>0-39</td>
                        <td>Poor</td>
                    </tr>

                    </tbody>
                </table>

            </div>
            <div class="col-4 mt-4">
                <div class="text-center font-weight-bold" style="font-size:30px;" id="total_score">
                    <canvas class="js-chartjs-donut" id="score_chart"></canvas>
                    <p class="total-score">The actual score is <span id="full_score">0</span>%</p>
                </div>
            </div>
            <div class="col-4"></div>
        </div>
        <br>
        <div class="form-group row">
            <div class="col">
                <label for="comment">Comment:<span class="text-danger">*</span></label>
                <textarea type="text" class="form-control" style="font-size: 13px;" id="comment" name="qstn_comment" rows="4" readonly placeholder="Enter Comment"></textarea>
            </div>

        </div>
        <div class="form-group row">
            <div class="col">
                <label for="filled_by_name">Filled by(Name):<span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="filled_by_name" id="filled_by_name"  readonly/>
            </div>
            <div class="col">
                <label for="filled_by_position">Filled by(Position):</label>
                <input type="text" class="form-control" name="filled_by_position" id="filled_by_position" readonly/>
            </div>
        </div>
    </div>
</div>
<script src="{{ asset('js/jquery.min.js') }}"></script>
<script src="{{ asset('js/plugins/chart.js/Chart.bundle.min.js') }}"></script>

<script type="text/javascript" src="{{ asset('js/gauge.min.js')}}"></script>

<script>
    // new Sortable(document.getElementById('sortable-field'), {
    //     animation: 150,
    //     draggable: '.field-group',
    //     onEnd: function () {
    //         let order = [];

    //         document.querySelectorAll('.field-group').forEach(function (group) {
    //             order.push(group.dataset.index);
    //         });

    //         console.log(order);
    //     }
    // });
</script>
