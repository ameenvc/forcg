$('.frequency-btn').on('click', function() {
    $('#frequency-error').hide();
    $('.frequency-btn').removeClass('active');
    $(this).addClass('active');

    $('#frequency').val($(this).val());
});

$('.span-btn').on('click', function() {
    $('#span-error').hide();
    $('.span-btn').removeClass('active');
    $(this).addClass('active');

    $('#span').val($(this).val());
});

$('.nature-btn').on('click', function() {
    $('.nature-btn').removeClass('active');
    $(this).addClass('active');

    $('#nature').val($(this).val());
});

function moveToErrorMessage($fieldId) {
    document.querySelector($fieldId)
        .closest('.form-group')
        .scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });
}

$('#objective-form').submit(function(e) {
    let start_month = $('#start_month').val();
    if ($('#start_month').length && !start_month) {
        e.preventDefault(); // stop form submission
        document.getElementById('objective-period-error').textContent = "Please select objective period";
        document.getElementById('objective-period-error').style.display = 'block';
        moveToErrorMessage('#start_month')
        return false;
    }

    let end_month = $('#end_month').val();
    if ($('#end_month').length && !end_month) {
        e.preventDefault(); // stop form submission
        document.getElementById('objective-period-error').textContent = "Please select objective end date";
        document.getElementById('objective-period-error').style.display = 'block';
        moveToErrorMessage('#end_month')
        return false;
    }

    let span_value = $('#span').val();
    if ($('#span').length && !span_value) {
        e.preventDefault(); // stop form submission
        document.getElementById('span-error').style.display = 'block';
        moveToErrorMessage('#span')
        return false;
    }

    let frequency_value = $('#frequency').val();
    if ($('#frequency').length && !frequency_value) {
        e.preventDefault(); // stop form submission
        document.getElementById('frequency-error').style.display = 'block';
        moveToErrorMessage('#frequency')
        return false;
    }
});
