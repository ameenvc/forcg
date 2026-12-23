function toggleTab(tabName) {
    $('#dropdownMenu').scrollTop(0);
    if(tabName==='#tab-1'){
        $('#tabselected').val('a2');
        $('#tvalue1').val('tvalue2');
        $('.open_corrective_export').removeClass('d-none');
        $('.my_corrective_export').addClass('d-none');
        $('.closed_corrective_export').addClass('d-none');
    }else if(tabName==='#tab-2'){
        $('#tabselected').val('a3');
        $('#tvalue1').val('tvalue3');
        $('.open_corrective_export').addClass('d-none');
        $('.my_corrective_export').removeClass('d-none');
        $('.closed_corrective_export').addClass('d-none');
    }else if(tabName==='#tab-3'){
        $('#tabselected').val('a4');
        $('#tvalue1').val('tvalue4');
        $('.open_corrective_export').addClass('d-none');
        $('.my_corrective_export').addClass('d-none');
        $('.closed_corrective_export').removeClass('d-none');
    }
}
let CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
function theAlert(id) {
    return window.openRecordAttachmentUpload(window.location.origin + `/correctiveActionAttachment/${id}`);
}
$('body').on('click', '.view-moc-detail', function () {
    const id = $(this).attr('data-route');
    $.ajax({
        url : window.location.origin+`/user/context/changelog/${id}/show`,
        type: 'GET',
        success: function (data) {
            if (data.success) {
                $('#view-detail').html(data.view)
                const modalEle = $(`#viewModal${data.id}`);
                modalEle.modal('show');
            } else {
                alert('Data is not found')
            }
        },
        error: function () {
            alert('Handle error');
        }
    })
});
$('body').on('click', '.btn-view-detail', function (event) {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    const id = $(this).attr('data-route');
    $.ajax({
        url : window.location.protocol + "//" + window.location.host+`/user/corrective/corrissues/${id}/show`,
        type: 'GET',
        success: function (data) {
            if (data.success) {
                $('.corrective-area').html(data.view)
                const modalEle = $(`#viewModal${data.id}`);
                modalEle.modal('show');
            } else {
                document.dispatchEvent(new CustomEvent('record-workflow-error', {detail: 'This record could not be found.'}));
            }
        },
        error: function () {
            document.dispatchEvent(new CustomEvent('record-workflow-error', {detail: 'The preview could not be opened. Try again or open the full record.'}));
        }
    })
});
$(".viewDetails").on('click', function() {
    var id = $(this).attr('data-route');
    $.ajax({
        url: window.location.protocol + "//" + window.location.host+"/show/" + id + "/" + "corrective"
        , type: 'get'
        , data: {
            id: id
        }
        , dataType: "json"
        , success: function(response) {
            response.data.responsibleUser ? $('#responsible' + id).attr('src', '/storage/profile/' + response.data.responsibleUser.profile_picture) : $('#responsible').attr('src', '');
            response.data.postedByUser ? $('#postedbyUser' + id).attr('src', '/storage/profile/' + response.data.postedByUser.profile_picture) : $('#postedbyUser').attr('src', '');
        }
    });
});
$(function () {
    const button = document.getElementById('del');
    if (!button) return;

    const selected = () => [...document.querySelectorAll('.record-register-tabs .tab-pane.active table:not([data-selection-export-only]) tbody input[name="id[]"]:checked')];
    const sync = () => { button.hidden = selected().length === 0; };
    $(document).on('change shown.bs.tab draw.dt operational-selection-change', () => requestAnimationFrame(sync));
    sync();

    button.addEventListener('click', async () => {
        const ids = [...new Set(selected().map(box => box.dataset.correctiveId || box.id))];
        if (!ids.length || !window.confirm('Delete ' + ids.length + ' selected NCR record(s)?')) return;
        button.disabled = true;
        try {
            await $.ajax({
                type: 'POST',
                url: button.dataset.deleteUrl,
                data: {ids, _token: document.querySelector('meta[name="csrf-token"]').content},
                headers: {Accept: 'application/json'},
            });
            window.location.reload();
        } catch (error) {
            alert(error.responseJSON?.message || 'The records could not be deleted.');
            button.disabled = false;
        }
    });
});

function ifChecked(id) {
    if ($('#foreseeable_yes_' + id).is(":checked")) {
        $('#prevent_block_' + id).removeClass('d-none');
        $('#prevent_block_' + id).addClass('d-inline-block');
    } else if ($('#foreseeable_no_' + id).is(":checked")) {
        $('#prevent_block_' + id).addClass('d-none');
        $('#prevent_block_' + id).removeClass('d-inline-block');
    }

}
        
function in_array(needle, haystack) {
    var length = haystack.length;
    for (var i = 0; i < length; i++) {
        if (haystack[i] == needle)
            return true;
    }
    return false;
}


function displayDetails(id) {
    let factors_details_selector = $('#factors_details' + id);
    if (in_array('others', $('#factors' + id).val())) {
        factors_details_selector.removeClass('d-none');
        factors_details_selector.addClass('d-inline-block');
    } else {
        factors_details_selector.removeClass('d-inline-block');
        factors_details_selector.addClass('d-none');
    }
}

function displayInfluenceDetails(id) {
    let influence_details_selector = $('#influence_details' + id);
    if (in_array('others', $('#influence' + id).val())) {
        influence_details_selector.removeClass('d-none');
        influence_details_selector.addClass('d-inline-block');
    } else {
        influence_details_selector.removeClass('d-inline-block');
        influence_details_selector.addClass('d-none');
    }

}

$('body').on('click', '.js-change-investigation-team', function () {
    const url = $(this).attr('data-url')
    $.ajax({
        url,
        type: 'GET',
        success: function (data) {
            if (data.success) {
                $('.corrective-area').html(data.view)
                const modalEle = $(`#changeInvestigationModal${data.id}`);
                modalEle.modal('show');
                modalEle.find('.js-select2').each(function() {
                    const limitSelection = $(this).attr('data-limit-selection')
                    const isMultiple = $(this).attr('data-multiple')
                    $(this).select2({
                        width: '100%',
                        tags: true,
                        multiple: isMultiple !== "false",
                        maximumSelectionLength: limitSelection ? limitSelection : 0
                    });
                });
            } else {
                alert('Data is not found')
            }
        },
        error: function () {
            alert('Handle error');
        }
    })
});
$(document).ready(function () {
    const activePane = document.querySelector('#content > .tab-pane.active');
    if (activePane) toggleTab('#' + activePane.id);
});

function showInvestigationModal(id, url) {
    $.ajax({
        url,
        type: 'GET',
        success: function (data) {
            if (data.success) {
                $('.corrective-area').html(data.view)
                const modalEle = $(`#investigationModal${data.id}`);
                modalEle.modal('show');
                let factors_array = $('#factors' + id).val();
                let influence_array = $("#influence" + id).val();
                let factors_details_selector = $('#factors_details' + id);
                let influence_details_selector = $('#influence_details' + id);

                if (in_array('others', factors_array)) {
                    factors_details_selector.removeClass('d-none').addClass('d-inline-block');
                } else {
                    factors_details_selector.removeClass('d-inline-block').addClass('d-none');
                }

                if (in_array('others', influence_array)) {
                    influence_details_selector.removeClass('d-none').addClass('d-inline-block');
                } else {
                    influence_details_selector.removeClass('d-inline-block').addClass('d-none');
                }

                if ($('#foreseeable_yes_' + id).is(":checked")) {
                    $('#prevent_block_' + id).removeClass('d-none');
                    $('#prevent_block_' + id).addClass('d-inline-block');
                } else if ($('#foreseeable_no_' + id).is(":checked")) {
                    $('#prevent_block_' + id).addClass('d-none');
                    $('#prevent_block_' + id).removeClass('d-inline-block');
                }
                modalEle.find('.js-select2').each(function() {
                    const limitSelection = $(this).attr('data-limit-selection')
                    $(this).select2({
                        width: '100%',
                        tags: true,
                        multiple: true,
                        maximumSelectionLength: limitSelection ? limitSelection : 0
                    });
                });
            } else {
                alert('Data is not found')
            }
        },
        error: function () {
            alert('Handle error');
        }
    })
}
function removehidecolumn(id, url) {
    $('#remove_column_id').val(id);
    $('#remove_column_url').val(url);
}
//-----remove datatable column  starts----//
$(document).ready(function() {
    $('#remove_column_ajax').submit(function(event) {
        event.preventDefault();
        var formData = $(this).serialize();
        var url = $('#remove_column_url').val();
        
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        $.ajax({
            type: 'POST',
            url: url,
            data: formData
            ,success: function(response) {
                if(response.status == 200){
                    window.location.reload();
                }
            }
            ,error: function(err) {
                if(err.status === 500) {
                    $('#columnremovaldanger').css('display', 'block');
                }else if (err.status === 422) {
                    var error_text='';
                    $.each(err.responseJSON.errors, function(i) {
                        $.each(err.responseJSON.errors[i], function(key, val) {
                            error_text += '<li style="font-size:12px;">' + val + '</li>';
                        });
                    });
                    $('#columnremovaldangernotremoved').html(error_text);
                    $('#columnremovaldanger').hide();
                }
            }
        });
    });
});
//---------ends remove datatable column  ----//
$(document).ready(function () {

    function applyCategoryFilter(selectedValue) {

        if (selectedValue === 'product') {
            $('.product-ncr-section').removeClass('d-none');
            $('.process-ncr-section').addClass('d-none');
            $('.vendor-ncr-section').addClass('d-none');
            $('.productCategoryHeader').show(); 
            $('.processCategoryHeader').hide(); 
            $('.vendorCategoryHeader').hide();
            $('#clearFilterBtn').removeClass('d-none');
        } else if (selectedValue === 'process') {
            $('.product-ncr-section').addClass('d-none');
            $('.process-ncr-section').removeClass('d-none');
            $('.vendor-ncr-section').addClass('d-none');
            $('.productCategoryHeader').hide(); 
            $('.processCategoryHeader').show(); 
            $('.vendorCategoryHeader').hide();
            $('#clearFilterBtn').removeClass('d-none');
        } else if (selectedValue === 'vendor') {
            $('.product-ncr-section').addClass('d-none');
            $('.process-ncr-section').addClass('d-none');
            $('.vendor-ncr-section').removeClass('d-none');

            $('.productCategoryHeader').hide(); 
            $('.processCategoryHeader').hide(); 
            $('.vendorCategoryHeader').show();
            $('#clearFilterBtn').removeClass('d-none');
        } else {
            $('#clearFilterBtn').addClass('d-none');
            $('.productCategoryHeader').hide(); 
            $('.processCategoryHeader').hide(); 
            $('.vendorCategoryHeader').hide();
            $('.product-ncr-section').addClass('d-none');
            $('.process-ncr-section').addClass('d-none');
            $('.vendor-ncr-section').addClass('d-none');
        }
    }
    // On page load
    let selectedValue = $('.filter-radio:checked').val();
    applyCategoryFilter(selectedValue);
    // On radio change
    $('.filter-radio').on('change', function () {
        let selectedValue = $(this).val();

        applyCategoryFilter(selectedValue);
        $.ajax({
            url: window.location.origin + '/user/corrective/category-table/last-selected-category',
            type: 'GET',
            data: {
                filter_value: selectedValue,
                _token: CSRF_TOKEN
            },
            success: function (response) {
                if (response.status === 200) {
                    console.log('Updated');
                } else {
                    alert('Failed to filter data');
                }
            },
            error: function () {
                alert('An error occurred while filtering data');
            }
        });
        
    });
});

$('.export-link').on('click', function (e) {
    e.preventDefault();
    let baseUrl = $(this).attr('href');
    let typeForExport = $('#typeForExport').val();
    const tabMap = { 'a2': 'open', 'a3': 'my_open', 'a4': 'closed' };
    const tab    = tabMap[document.getElementById('tabselected').value] || 'open';
    baseUrl += `/${tab}`;
    let ids = [];
    if (tab === 'open') {
        ids = getVisibleIds('#tabledata-open');
    } else if (tab === 'my_open') {
        ids = getVisibleIds('#tabledata-myopen');
    } else if (tab === 'closed') {
        ids = getVisibleIds('#tabledata-closed');
    }
    const table = $({open: '#tabledata-open', my_open: '#tabledata-myopen', closed: '#tabledata-closed'}[tab]).DataTable();
    const filters = [];
    if (table.search()) filters.push('Search: ' + table.search());
    table.columns().every(function () {
        const value = this.search();
        if (!value) return;
        const header = this.header();
        const label = header.dataset.columnName || header.getAttribute('aria-label') || header.textContent.trim();
        filters.push(label + ': ' + value.replace(/^e_/, '').replace(/_f$/, ''));
    });
    const query = new URLSearchParams(location.search);
    for (const [key, label] of Object.entries({analysis_scope: 'Analysis view', department: 'Department', from: 'From', to: 'Through', type_order: 'Type'})) {
        if (query.get(key) && !filters.some(filter => filter.toLowerCase().startsWith(label.toLowerCase() + ':'))) {
            filters.push(label + ': ' + query.get(key));
        }
    }
    const params = new URLSearchParams({ids: JSON.stringify(ids), filter_summary: filters.join(' · ')});
    if (query.get('department')) params.set('department', query.get('department'));
    window.location.href = baseUrl + '?' + params.toString();
});
function getVisibleIds(tableSelector) {
    let table = $(tableSelector).DataTable();
    const ids = [];
    const selected = [];
    table.rows({search: 'applied'}).every(function () {
        const row = this.node();
        if (!row?.dataset.exportId) return;
        ids.push(row.dataset.exportId);
        if (row.querySelector('input[name="id[]"]:checked')) selected.push(row.dataset.exportId);
    });
    return selected.length ? selected : ids;
}