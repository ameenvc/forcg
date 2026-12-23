@php
    $intakeDetails = ['Contact person' => $vendor->contact_name, 'Previous approval reference' => $vendor->prior_approval_reference,
        'Trial order reference' => $vendor->trial_order_reference, 'Intake notes' => $vendor->comments_of_added_person];
@endphp
@if(array_filter($intakeDetails))
    <div class="vendor-form-section"><h2>Intake evidence</h2></div>
    <dl class="row">
        @foreach(array_filter($intakeDetails) as $label => $value)
            <dt class="col-sm-4">{{ $label }}</dt>
            <dd class="col-sm-8">{{ $value }}</dd>
        @endforeach
    </dl>
@endif
