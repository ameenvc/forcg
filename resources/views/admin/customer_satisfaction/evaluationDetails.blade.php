@extends('admin.datatable')
@section('content')
@include('user.customer.shared.assets')
<div class="content cs-workspace risk-module-page">
    @include('user.customer.shared.header',['csTitle'=>'Survey settings','csAction'=>[route('customer.register'),'Customer register']])
    @if(session('msg') || session('message'))<p class="alert alert-success" role="status">{{ session('msg') ?: session('message') }}</p>@endif
    @if($errors->any())<p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>@endif
    <div class="cs-settings-grid">
        <section class="cs-panel cs-padded">
            <h2>Import customers</h2>
            <form action="{{ route('customer.excel_upload') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @include('user.customer.shared.import-fields')
                <button class="btn btn-primary mt-3" type="submit">Import workbook</button>
            </form>
        </section>
        @if($config)
        <section class="cs-panel cs-padded">
            <h2>Survey configuration</h2>
            <form action="{{ route('config.customer.editName') }}" method="POST" data-cs-config>
                @csrf
                <input type="hidden" name="id" value="{{ $config->id }}">
                <label for="cs-display-name">Product survey title *</label>
                <input class="form-control" id="cs-display-name" name="name" value="{{ ucfirst($config->name) }}" maxlength="255" required>
                <button class="btn btn-primary mt-3" type="submit">Save title</button>
                <p class="cs-inline-feedback mt-3" data-cs-config-feedback role="status" hidden></p>
            </form>
        </section>
        @endif
    </div>
    @foreach(['product'=>[$customer_product_type_details, ucfirst($config->name ?? 'Product')], 'service'=>[$customer_service_type_details,'Service'], 'project'=>[$customer_project_type_details,'Project']] as $key=>$group)
        <section class="cs-panel mb-3">
            <div class="cs-toolbar justify-content-between">
                <h2 class="mb-0">{{ $group[1] }} questions</h2>
                <a class="btn btn-outline-primary" href="{{ route('admin.customer.addQstn',$key) }}"><i class="fa fa-plus mr-1" aria-hidden="true"></i>Add question</a>
            </div>
            <div class="table-responsive">
                <table class="table risk-module-table cs-question-table">
                    <thead><tr><th>Question</th><th>Weight</th><th>Actions</th></tr></thead>
                    <tbody>
                    @forelse($group[0] as $question)
                        <tr><td>{{ $question->question }}</td><td>
                            @if(in_array((int) $question->score, [5, 10, 15], true)){{ $question->score }}@else<span class="status status-warning">Weight required</span>@endif
                        </td><td><div class="cs-row-actions">
                            <a class="btn register-view-button" href="{{ route('admin.customer.editQstn',$question->id) }}" aria-label="Edit question"><i class="fa fa-pen" aria-hidden="true"></i></a>
                            <form action="{{ route('admin.customer.deleteQstn',$question->id) }}" method="POST" data-cs-delete-question>
                                @csrf @method('DELETE')
                                <button class="btn register-view-button" type="submit" aria-label="Delete question"><i class="far fa-trash-alt" aria-hidden="true"></i></button>
                            </form>
                        </div></td></tr>
                    @empty<tr><td colspan="3">No questions configured.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
</div>
@endsection
