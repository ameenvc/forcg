<style>
    .link-style {
        font-size: 12px;
        background-color: #F1F3F4;
        /*margin: auto;*/
        text-align: center;
        border: solid 1px #F1F3F4;
        border-radius: 5px;
        padding: 5px;
        width: 80%;
    }

    .link-input {
        border: none;
        background-color: #F1F3F4;
        /*width: inherit;*/
        width:230px;
    }

    .cursor_pointer {
        cursor: pointer;
    }

    .border-none {
        border: none !important;
    }

    .tooltip1 {
        position: relative;
        display: inline-block;
    }

    .tooltip1 .tooltiptext {
        visibility: hidden;
        width: 140px;
        background-color: #555;
        color: #fff;
        text-align: center;
        border-radius: 6px;
        padding: 5px;
        position: absolute;
        z-index: 1;
        bottom: 150%;
        left: 50%;
        margin-left: -75px;
        opacity: 0;
        transition: opacity 0.3s;
    }

    .tooltip1 .tooltiptext::after {
        content: "";
        position: absolute;
        top: 100%;
        left: 50%;
        margin-left: -5px;
        border-width: 5px;
        border-style: solid;
        border-color: #555 transparent transparent transparent;
    }

    .tooltip1:hover .tooltiptext {
        visibility: visible;
        opacity: 1;
    }

    .survey-type-chips .chips{
        font-size: 0.75rem;
    }


    .email-chip-container {
        min-height: 38px;
        border: 1px solid #d8d8d8;
        border-radius: 4px;
        padding: 4px 6px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 5px;
        background: #fff;
    }

    .email-chip-container:focus-within {
        border-color: #80bdff;
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, .15);
    }

    .email-chip-input {
        border: none;
        outline: none;
        flex: 1;
        min-width: 180px;
        font-size: 0.75rem;
        padding: 5px;
    }

    .email-chip {
        display: inline-flex;
        align-items: center;
        background: #e8eefc;
        color: #25499c;
        border-radius: 15px;
        padding: 4px 9px;
        font-size: 0.75rem;
    }

    .email-chip-remove {
        margin-left: 6px;
        cursor: pointer;
        font-weight: bold;
        color: #25499c;
    }

    /* .email-chip-remove:hover {
        color: #bb2124;
    } */

</style>
<div class="d-flex justify-content-center">
    <div class="col-sm-10 card p-2">
        <h5>Request Survey</h5>
        <div class="row sortable-field">
            <div class="form-group col-sm-12" data-index="{{array_shift($field_index)}}">
                <i class="drag-handle fa fa-grip-vertical"></i>
                <label class="col-sm-9 col-form-label pl-1" style="font-size: 12px;">Survey forms<span style="color:red">*</span></label>
                <div class="survey-type-chips" style="opacity: 0.6">
                    <span class="btn btn-outline-primary disabled chips">Product</span>
                    <span class="btn btn-outline-primary disabled chips">Service</span>
                    <span class="btn btn-outline-primary disabled chips">Project</span>
                </div>
            </div>
            <div class="form-group col-sm-12" data-index="{{array_shift($field_index)}}">
                <i class="drag-handle fa fa-grip-vertical"></i>
                <label for="customer_emails" class="col-form-label" style="font-size:12px;">Customer Email IDs</label>
                <div id="email-chip-container" class="email-chip-container" style="opacity: 0.6">
                    <input disabled type="text" class="email-chip-input" id="customer_emails" autocomplete="off" placeholder="Enter email and press space" readonly/>
                </div>
            </div>
            <div class="form-group col-sm-12" data-index="{{array_shift($field_index)}}">
                <i class="drag-handle fa fa-grip-vertical"></i>
                <label for="customer_emails" class="col-form-label" style="font-size:0.75rem; ">Survey Link</label>
                <div class="input-group">
                    <input type="text" class="form-control" name="survey_link" id="survey_link" readonly style="font-size:0.75rem;" readonly value="{{route('customer.newShowQstn', ['id' => 12345, 'surveyRegisterUID' => 'abcd', 'type' => ''])}}">
                    <div class="input-group-append">
                        <button style="font-size:0.75rem;" type="button" class="btn btn-outline-primary disabled" id="init-copy-survey-link" title="Copy" >
                            <i class="fa fa-copy"></i>
                        </button>
                    </div>
                </div>
            </div>
            {!!$fields!!}
            {!!$addonfield!!}
        </div>
    </div>

</div>
<script>
    $(document).ready(function() {
        initializeEmailChips()
    });

    function initializeEmailChips() {
        let emails = "abc@example.com,xyz@example.com";

        if (!emails) {
            return;
        }

        // Split comma-separated emails
        emails.split(',').forEach(function(email) {
            email = email.trim();
            if (!email) {
                return;
            }
            let chip = $(` <span class="email-chip" data-email="${email}"> ${email} <span class="email-chip-remove disabled">&times;</span> </span> `);
            $('#customer_emails').before(chip);
        });

        // Clear the visible input
        $('#customer_emails').val('');
    }
</script>

