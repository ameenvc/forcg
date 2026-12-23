<style>
    #objective-period-picker {
        position: relative;
        width: 100%;
        /* max-width: 480px; */
        font-family: Arial, sans-serif;
        margin-bottom: 0;
    }

    #objective-period-picker label {
        display: block;
        /* margin-bottom: 10px; */
        /* font-weight: 600; */
        /* color: #222; */
    }

    .period-input {
        display: flex;
        align-items: center;
        gap: 12px;
        height: 46px;
        padding: 0 14px;
        background: #ffffff;
        border: 1px solid #e1e1e1;
        border-radius: 10px;
        cursor: pointer;
    }

    .calendar-icon {
        color: #777;
    }

    #objective_period_display {
        min-width: 0;
        flex: 1;
        border: 0;
        outline: 0;
        background: transparent;
        font-size: 15px;
        cursor: pointer;
        color: #222;
    }

    #period-duration {
        white-space: nowrap;
        font-size: 13px;
        font-weight: 600;
    }

    .period-popup {
        display: none;
        position: absolute;
        top: calc(100% + 7px);
        left: 0;
        z-index: 1050;
        width: 340px;
        max-width: 100%;
        padding: 13px;
        background: #fff;
        border: 1px solid #e2e2e2;
        border-radius: 14px;
        box-shadow: 0 6px 22px rgba(0, 0, 0, 0.12);
    }

    .period-popup.open {
        display: block;
    }

    .period-presets {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        padding-bottom: 15px;
    }

    .period-presets button {
        padding: 7px 9px;
        background: #fff;
        border: 1px solid #e1e1e1;
        border-radius: 10px;
        font-size: 12px;
        cursor: pointer;
    }

    .period-presets button.active {
        background: #1e5bff;
        color: #fff;
        border-color: #1e5bff;
    }

    .custom-label {
        padding: 0 0 8px;
        border-bottom: 1px solid #e0e0e0;
        color: #666;
        font-size: 12px;
    }

    .year-navigation {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 0;
    }

    .year-navigation strong {
        font-size: 16px;
    }

    .year-navigation button {
        width: 32px;
        height: 30px;
        border: 0;
        background: transparent;
        font-size: 25px;
        cursor: pointer;
    }

    .month-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 5px;
    }

    .month-option {
        min-width: 0;
        height: 40px;
        border: 0;
        border-radius: 10px;
        background: #fff;
        color: #111;
        font-size: 14px;
        cursor: pointer;
    }

    .month-option:hover {
        background: #edf2ff;
    }

    .month-option.in-range {
        background: #dce8ff;
        color: #164ac9;
    }

    .month-option.range-start,
    .month-option.range-end,
    .month-option.range-start.range-end {
        background: #1e5bff;
        color: #fff;
    }

    .period-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        margin-top: 15px;
        padding-top: 12px;
        border-top: 1px solid #e0e0e0;
        font-size: 13px;
        color: #666;
    }

    .period-footer > div {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .period-footer button {
        border: 0;
        padding: 8px 10px;
        background: transparent;
        border-radius: 9px;
        cursor: pointer;
        font-size: 13px;
    }

    #done-period {
        background: #1e5bff;
        color: #fff;
    }

    @media (max-width: 380px) {
        .period-popup {
            width: 100%;
            padding: 9px;
        }

        .period-presets {
            gap: 4px;
        }

        .period-presets button {
            padding: 6px 7px;
        }
    }
</style>
<div class="form-group" id="objective-period-picker">
    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="objective_period_display">Objective Period <span class="text-danger">*</span></label>
    <div class="col-sm-12">
        <div class="period-input" id="period-input">
            <span class="calendar-icon">
                <i class="fa fa-calendar"></i>
            </span>

            <input type="text"
                id="objective_period_display"
                value="Select period"
                readonly
                style="font-size: 0.75rem">

            <span id="period-duration"></span>
        </div>

        <input type="hidden" name="fromdate" id="start_month" value="{{ old('fromdate', $from_date ?? '') }}">
        <input type="hidden" name="todate" id="end_month" value="{{ old('todate', $to_date ?? '') }}">

        <div class="period-popup" id="period-popup">
            <div class="period-presets">
                <button type="button" data-preset="Q1">Q1</button>
                <button type="button" data-preset="Q2">Q2</button>
                <button type="button" data-preset="Q3">Q3</button>
                <button type="button" data-preset="Q4">Q4</button>
                <button type="button" data-preset="H1">H1</button>
                <button type="button" data-preset="H2">H2</button>
                <button type="button" data-preset="FULL">Full year</button>
            </div>

            <div class="custom-label">CUSTOM</div>

            <div class="year-navigation">
                <button type="button" id="prev-year"
                        aria-label="Previous year">&#8249;</button>

                <strong id="picker-year"></strong>

                <button type="button" id="next-year"
                        aria-label="Next year">&#8250;</button>
            </div>

            <div class="month-grid" id="month-grid">
                <!-- Generated by jQuery -->
            </div>

            <div class="period-footer">
                <span id="selected-duration">Select a range</span>

                <div>
                    <button type="button" id="clear-period">Clear</button>
                    <button type="button" id="done-period">
                        &#10003; Done
                    </button>
                </div>
            </div>
        </div>
        <div id="objective-period-error" class="text-danger" style="display:none;font-size:12px;"></div>
    </div>
</div>
<script>

$(function () {
    const $picker = $('#objective-period-picker');
    const $popup = $('#period-popup');

    const months = [
        'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
        'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'
    ];

    // let viewYear = new Date().getFullYear();
    let startMonth = $('#start_month').val() || null;
    let endMonth = $('#end_month').val() || null;

    let viewYear = startMonth
    ? Number(startMonth.split('-')[0])
    : new Date().getFullYear();

    function toMonthKey(year, monthIndex) {
        return year + '-' + String(monthIndex + 1).padStart(2, '0');
    }

    function monthDate(key) {
        const parts = key.split('-');
        return new Date(
            Number(parts[0]),
            Number(parts[1]) - 1,
            1
        );
    }

    function formatMonth(key) {
        const date = monthDate(key);
        return months[date.getMonth()] + ' ' + date.getFullYear();
    }

    function getDuration() {
        if (!startMonth || !endMonth) return 0;

        const start = monthDate(startMonth);
        const end = monthDate(endMonth);

        return (end.getFullYear() - start.getFullYear()) * 12
            + end.getMonth() - start.getMonth() + 1;
    }

    function updateSelection() {
        const complete = Boolean(startMonth && endMonth);
        const duration = getDuration();

        if (complete) {
            $('#objective_period_display').val(
                formatMonth(startMonth) + ' – ' + formatMonth(endMonth)
            );

            $('#period-duration, #selected-duration').text(
                duration + (duration === 1 ? ' month' : ' months')
            );

            $('#start_month').val(startMonth);
            $('#end_month').val(endMonth);
        } else if (startMonth) {
            $('#objective_period_display').val(
                formatMonth(startMonth) + ' – Select end month'
            );

            $('#period-duration').text('');
            $('#selected-duration').text('Select end month');

            $('#start_month, #end_month').val('');
        } else {
            $('#objective_period_display').val('Select period');
            $('#period-duration').text('');
            $('#selected-duration').text('Select a range');
            $('#start_month, #end_month').val('');
        }

        $('.period-presets button').removeClass('active');
    }

    function renderMonths() {
        $('#picker-year').text(viewYear);

        const $grid = $('#month-grid').empty();

        months.forEach(function (month, index) {
            const key = toMonthKey(viewYear, index);

            const $button = $('<button>', {
                type: 'button',
                class: 'month-option',
                text: month
            });

            if (key === startMonth) {
                $button.addClass('range-start');
            }

            if (key === endMonth) {
                $button.addClass('range-end');
            }

            if (
                startMonth && endMonth &&
                key >= startMonth && key <= endMonth
            ) {
                $button.addClass('in-range');
            }

            $button.on('click', function (event) {
                event.stopPropagation();
                $('#objective-period-error').hide();

                if (!startMonth || endMonth) {
                    startMonth = key;
                    endMonth = null;
                } else if (key < startMonth) {
                    endMonth = startMonth;
                    startMonth = key;
                } else {
                    endMonth = key;
                }

                updateSelection();
                renderMonths();
            });

            $grid.append($button);
        });
    }

    function selectRange(start, end, preset) {
        startMonth = start;
        endMonth = end;
        viewYear = Number(start.split('-')[0]);

        updateSelection();
        renderMonths();

        if (preset) {
            $('.period-presets button').filter(function () {
                return $(this).data('preset') === preset;
            }).addClass('active');
        }
    }

    // Open the popup only once when the input container is clicked.
    $('#period-input').on('click', function (event) {
        event.stopPropagation();
        $popup.addClass('open');
        renderMonths();
    });

    // Keep clicks inside the popup from reaching the document handler.
    $popup.on('click', function (event) {
        event.stopPropagation();
    });

    $('#prev-year').on('click', function () {
        viewYear--;
        renderMonths();
    });

    $('#next-year').on('click', function () {
        viewYear++;
        renderMonths();
    });

    $('.period-presets button').on('click', function () {
        $('#objective-period-error').hide();
        const preset = $(this).data('preset');
        const year = viewYear;

        const ranges = {
            Q1: [0, 2],
            Q2: [3, 5],
            Q3: [6, 8],
            Q4: [9, 11],
            H1: [0, 5],
            H2: [6, 11],
            FULL: [0, 11]
        };

        if (!ranges[preset]) return;

        selectRange(
            toMonthKey(year, ranges[preset][0]),
            toMonthKey(year, ranges[preset][1]),
            preset
        );
    });

    $('#clear-period').on('click', function () {
        startMonth = null;
        endMonth = null;

        updateSelection();
        renderMonths();
    });

    $('#done-period').on('click', function () {
        if (!startMonth || !endMonth) {
            alert('Please select both a start month and an end month.');
            return;
        }
        $('#objective-period-error').hide();
        $popup.removeClass('open');
    });

    $(document).on('click', function (event) {
        if (!$picker.is(event.target) &&
            $picker.has(event.target).length === 0) {
            $popup.removeClass('open');
        }
    });

    renderMonths();
    updateSelection();
});

</script>
