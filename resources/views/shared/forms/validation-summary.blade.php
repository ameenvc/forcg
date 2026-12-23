@if($errors->any())
<div class="alert alert-danger" role="alert">
    <strong>Check the highlighted information</strong>
    <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
</div>
@endif
<div class="alert alert-danger" role="alert" data-validation-summary hidden>
    <strong>Complete the required fields</strong>
    <ul class="mb-0"></ul>
</div>
