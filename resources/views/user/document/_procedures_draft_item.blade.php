<table class="table table-bordered parent-table document-procedure-table" width="100%">
    <tbody>
    @php $i = 0; $n = 1; @endphp
    @foreach ($documentContents as $documentContent)
        @php
            // Get processed contents from controller (already has base64 images extracted)
            if (isset($relatedDocumentIds) && isset($relatedDocumentIds[$i]) && isset($processedContents[$relatedDocumentIds[$i]])) {
                $contents = $processedContents[$relatedDocumentIds[$i]];
            } else {
                $contents = [];
            }
        @endphp
        <tr class="table-active tr-draggable {{ isset($mode) && $mode == "dragdrop" ? 'draggable-row' : '' }}"
                data-content-id="{{ $relatedDocumentIds[$i] }}"
                data-document-id="{{ $documentContent->document_id }}"
                data-sub-content-id="" draggable="{{ isset($mode) && $mode == "dragdrop" ? 'true' : 'false' }}" 
                style="position: relative;">
            @if(isset($mode) && $mode == "dragdrop")
                <span class="drag-handle" title="Drag to reorder">⋮⋮</span>
            @endif
            <td class="text-center" style="width:50px;border-right: 1px solid #D3D3D3;background:var(--procedure-section-fill, #eae5fb) !important;">
                <span style="color: #3366CC;font-size:13px;" class="font-w600"><?php printf("%.1f", $n); ?></span>
            </td>
            <td class="text-left" style="width:230px;border-right: 1px solid #D3D3D3;background:var(--procedure-section-fill, #eae5fb) !important;">
                <span  class="font-w600 text-uppercase">Responsibility</span>
            </td>
            <td class="text-left" style="background:var(--procedure-section-fill, #eae5fb) !important;">
                <span class="procedure-section-title">{{ucfirst($documentContent->title)}}</span>
            </td>

            <td class="text-right" style="width:50px;background:var(--procedure-section-fill, #eae5fb) !important;">
                <a href="#" class="font-w600 edit-content-btn" style="font-size:10px;cursor:pointer;" data-id="{{$i}}" title="Edit content"><i class="fa fa-2x fa-edit" style="color:grey;"></i></a>
            </td>
            <td class="text-right" style="width:50px;background:var(--procedure-section-fill, #eae5fb) !important;">
                <a href="#" class="font-w600" style="font-size:10px;cursor:pointer;" title="Delete" data-title=<?= $relatedDocumentIds[$i] ?>><i class="fas fa-2x fa-trash" style="color:red;"></i></a>
            </td>
        </tr>

        @php $m = 1; @endphp
        @foreach($contents as $key => $con)
            <tr class="content-item tr-draggable {{ isset($mode) && $mode == "dragdrop" ? 'draggable-row hovered' : '' }}"
                data-content-id="{{ $con['content_id'] }}" data-sub-content-id="{{ $con['id'] }}"
                draggable="{{ isset($mode) && $mode == "dragdrop" ? 'true' : 'false' }}" 
                style="position: relative;">
                @if(isset($mode) && $mode == "dragdrop")
                    <span class="drag-handle" title="Drag to reorder">⋮⋮</span>
                @endif
                <td class="text-center">
                    <span style="font-size:13px;">@php echo $n . '.' . $m; $m++; @endphp</span>
                </td>
                <td class="text-left">
                    @if(isset($con['responsibility']))
                        @include('user.document.shared.procedure-responsibility', ['responsibility' => $con['responsibility']])
                    @else
                        <span>-</span>
                    @endif
                </td>
                <td class="text-left" colspan="3">
                    <div class="rich_text_container" data-content-id="{{ $con['id'] }}">
                        @if(isset($con['processed_html']))
                            <span style="font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;">
                                {!! $con['processed_html'] !!}
                            </span>
                        @else
                            <span>-</span>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
        <?php $i++; $n++;?>
    @endforeach
    </tbody>
</table>
<div class="edit-area">
</div>
<script>
    $('body').on('click', '.btn_remove', function() {
        const parentElement = $(this).closest('.dynamic-added');
        const responsibility = parentElement.find('.res_list').val() || '';
        const $richTextArea = parentElement.find('.rich_list');
        var richText = '';
        if ($richTextArea.length) {
            if ($richTextArea.next().hasClass('note-editor')) {
                richText = $richTextArea.summernote('isEmpty') ? '' : $richTextArea.summernote('code');
            } else {
                richText = $richTextArea.val() || '';
            }
        }

        function doRemove() {
            var textId = parentElement.find('input[name="text_id[]"]').val();
            var $form = parentElement.closest('.dynamic-form');
            var formId = $form.attr('id');

            if (textId && textId !== 'null' && textId !== '') {
                if (!window.deletedRecords) window.deletedRecords = {};
                if (!window.deletedRecords[formId]) window.deletedRecords[formId] = [];
                window.deletedRecords[formId].push(textId);

                $form.append('<input type="hidden" name="deleted_records[]" value="' + textId + '">');
            }
            parentElement.remove();
        }

        if (responsibility.trim() !== '' || (richText && richText.trim() !== '' && richText !== '<p><br></p>')) {
            if (confirm('Are you sure you want to remove this content?')) {
                doRemove();
            }
        } else {
            doRemove();
        }
    });
</script>
<script>
    window.pendingUpdates = [];
    window.hadPendingUpdates = false;
    let saveTimeout = null;
    let isSaving = false;
    
    function showSavingIndicator() {
    }
    
    function hideSavingIndicator() {
    }
    
    function savePendingUpdates() {
        if (window.pendingUpdates.length === 0 || isSaving) {
            return;
        }
        
        isSaving = true;
        showSavingIndicator();
        
        const updateToSave = window.pendingUpdates[window.pendingUpdates.length - 1];
        
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        
        $.ajax({
            url: "{{ route('doc.update.content.position', ['id' => $id]) }}",
            method: 'POST',
            data: updateToSave,
            success: function(response) {
                if(response.success) {
                    window.pendingUpdates = [];
                }
                isSaving = false;
                hideSavingIndicator();
            },
            error: function(xhr, status, error) {
                isSaving = false;
                hideSavingIndicator();
            }
        });
    }
    
    function queuePositionUpdate(updateData) {
        window.pendingUpdates.push(updateData);
        window.hadPendingUpdates = true;
        
        if (saveTimeout) {
            clearTimeout(saveTimeout);
        }
        
        saveTimeout = setTimeout(function() {
            savePendingUpdates();
        }, 2000);
    }
    
    window.forceSavePendingUpdates = function() {
        if (saveTimeout) {
            clearTimeout(saveTimeout);
        }
        savePendingUpdates();
    };
    
    // Renumber all rows after drag-drop
    function renumberAllRows() {
        const $table = $('.parent-table');
        const $rows = $table.find('tbody tr.tr-draggable');
        
        let parentNumber = 1;
        let currentParentId = null;
        let childNumber = 1;
        
        $rows.each(function() {
            const $row = $(this);
            const contentId = $row.attr('data-content-id');
            const subContentId = $row.attr('data-sub-content-id');
            const isParent = !subContentId || subContentId === '' || subContentId === contentId;
            
            if (isParent) {
                // This is a parent row
                const numberText = parentNumber.toFixed(1);
                $row.find('td:first span').text(numberText);
                
                currentParentId = contentId;
                parentNumber++;
                childNumber = 1;
            } else {
                // This is a child row
                const numberText = (parentNumber - 1) + '.' + childNumber;
                $row.find('td:first span').text(numberText);
                
                childNumber++;
            }
        });
        
        console.log('✅ Renumbered all rows');
    }
    
    function dragdrop() {
        let startIndex;
        let startId;
        let draggedTh;
        let dataContentId;
        let dataSubContentId;
        const $table = $('.parent-table');
        if ($table.length === 0) {
            console.error('Table not found: .parent-table');
            return;
        }

        const draggableElements = $table.find('tbody tr[draggable="true"].draggable-row');
        draggableElements.off('dragstart dragover dragend dragleave drop');
        
        draggableElements.on('dragstart', function(e) {
            draggedTh = this;
            startIndex = $(this).index();
            dataContentId = $(this).attr('data-content-id');
            dataSubContentId = $(this).attr('data-sub-content-id');
            $(this).addClass('dragging');
        }).on('dragover', function(e) {
            e.preventDefault();
            e.originalEvent.dataTransfer.dropEffect = 'move';
            const mouseY = e.originalEvent.clientY;
            const screenHeight = window.innerHeight;
            const scrollStep = 5;
            const edgeThreshold = 100;

            if (mouseY < edgeThreshold) {
                window.scrollBy(0, -scrollStep);
            }
            else if (screenHeight - mouseY < edgeThreshold) {
                window.scrollBy(0, scrollStep);
            }
        }).on('dragend', function(e) {
            $(this).removeClass('dragging');
        }).on("dragover", function (event) {
            event.preventDefault();
            $(this).addClass("drag-over");
        }).on("dragleave", function () {
            $(this).removeClass("drag-over");
        }).on('drop', function(e) {
            e.preventDefault();
            const targetContentId = $(this).attr('data-content-id');
            const targetSubContentId = $(this).attr('data-sub-content-id');
            $(this).removeClass("drag-over");
            
            if (draggedTh !== this) {
                const $draggedRow = $(draggedTh);
                const $targetRow = $(e.target).closest('tr.tr-draggable');
                
                // Check if we're dragging a parent row (no sub-content-id)
                const isDraggingParent = !dataSubContentId || dataSubContentId === '';
                
                if (isDraggingParent) {
                    // Find all child rows that belong to this parent
                    const $childRows = $table.find('tbody tr[data-content-id="' + dataContentId + '"][data-sub-content-id]').filter(function() {
                        return $(this).attr('data-sub-content-id') !== '';
                    });
                    
                    // Move parent and all its children together
                    if ($draggedRow.index() < $targetRow.index()) {
                        $draggedRow.insertAfter($targetRow);
                        // Insert children after parent in order
                        let $lastInserted = $draggedRow;
                        $childRows.each(function() {
                            $(this).insertAfter($lastInserted);
                            $lastInserted = $(this);
                        });
                    } else {
                        $draggedRow.insertBefore($targetRow);
                        // Insert children after parent in order
                        let $lastInserted = $draggedRow;
                        $childRows.each(function() {
                            $(this).insertAfter($lastInserted);
                            $lastInserted = $(this);
                        });
                    }
                } else {
                    // Moving a child row only
                    if ($draggedRow.index() < $targetRow.index()) {
                        $draggedRow.insertAfter($targetRow);
                    } else {
                        $draggedRow.insertBefore($targetRow);
                    }
                }
                
                const updateData = {
                    'old_content_id': dataContentId,
                    'old_sub_content_id': dataSubContentId,
                    'new_content_id': targetContentId,
                    'new_sub_content_id': targetSubContentId,
                };
                queuePositionUpdate(updateData);
                
                // Renumber all rows immediately after visual move
                renumberAllRows();
                
                $(draggedTh).removeClass('dragging');
                
                startIndex = 0;
                startId = 0;
                draggedTh = null;
                dataContentId = 0;
                dataSubContentId = 0;
            }
        }).on('dragend', function() {
            $(this).removeClass('dragging');
        });
    };
</script>
<script>
    // Single initialization script with AJAX lazy loading
    $(document).ready(function() {
        var globalRowCounter = 0;
        
        $('.edit-content-btn').on('click', function(e) {
            e.preventDefault();
            
            var $btn = $(this);
            var index = $btn.data('id');
            var $row = $btn.closest('tr');
            var contentId = $row.data('content-id');
            var documentId = $row.data('document-id');
            
            if ($btn.attr('aria-busy') === 'true') return;
            $btn.attr('aria-busy', 'true').addClass('disabled');
            $.ajax({
                url: '{{ route("doc.load_edit_modal") }}',
                method: 'POST',
                dataType: 'json',
                timeout: 30000,
                data: {
                    index: index,
                    content_id: contentId,
                    document_id: documentId,
                    _token: $('meta[name="csrf-token"]').attr('content')
                }
            }).done(function(response) {
                if (!response.success || !response.html) {
                    alert(response.message || 'Unable to open the section. Try again.');
                    return;
                }
                $('#' + response.modalId).remove();
                $('.edit-area').append(response.html);
                $('#' + response.modalId).data('instructionRows', response.contents).modal('show');
            }).fail(function(xhr, status) {
                alert(status === 'timeout' ? 'Opening the section took too long. Try again.'
                    : (xhr.responseJSON?.message || 'Unable to open the section. Try again.'));
            }).always(function() {
                $btn.removeAttr('aria-busy').removeClass('disabled');
            });
        });

        // Handle modal show event - load content via AJAX
        $(document).on('show.bs.modal', '.edit-content-modal', function(e) {
            var $modal = $(this);
            var contentLoaded = $modal.attr('data-content-loaded');

            if (contentLoaded === 'false') {
                var contentId = $modal.data('content-id');
                var modalIndex = $modal.data('modal-index');
                var $loadingIndicator = $modal.find('.loading-indicator');
                var $contentContainer = $modal.find('.modal-content-container');
                var $dynamicField = $modal.find('#dynamic_field' + modalIndex);
                
                $loadingIndicator.show();
                $contentContainer.hide();
                
                var rows = $modal.data('instructionRows');
                if (!Array.isArray(rows)) {
                    $loadingIndicator.hide();
                    alert('Unable to load the instructions. Try opening the section again.');
                    return;
                }

                var $addMoreRow = $dynamicField.find('tr').last();
                rows.forEach(function(con, index) {
                    var row = $('<tr class="dynamic-added"><td><label class="col-form-label">Responsibility (position)</label></td><td></td><td></td></tr>');
                    row.find('td').eq(0).prepend($('<input type="hidden" name="text_id[]">').val(con.id || ''))
                        .append($('<input type="text" class="form-control res_list" name="responsibility[]" aria-label="Responsibility (position)">').val(con.responsibility || ''));
                    row.find('td').eq(1).append($('<textarea class="form-control rich_list" name="rich_text[]" aria-label="Instruction">').val(con.rich_text || ''));
                    if (index > 0) row.find('td').eq(2).append('<button type="button" class="btn btn-danger btn_remove" aria-label="Remove instruction">X</button>');
                    $addMoreRow.before(row);
                });

                var fields = $dynamicField.find('textarea.rich_list');
                var formId = $modal.find('.dynamic-form').attr('id');
                window.originalFormData = window.originalFormData || {};
                window.changedRecords = window.changedRecords || {};
                window.deletedRecords = window.deletedRecords || {};
                window.originalFormData[formId] = rows;
                window.changedRecords[formId] = new Set();
                window.deletedRecords[formId] = [];
                $modal.attr('data-content-loaded', 'true');
                $loadingIndicator.hide();
                $contentContainer.show();
                $modal.one('shown.bs.modal', function() {
                    fields.each(function() {
                        initDocumentRichText($(this), {height: 200, dialogsInBody: true});
                    });
                });
            } else {
                $modal.find('.loading-indicator').hide();
                $modal.find('.modal-content-container').show();
            }
        });
        
        // Handle "Add more" button clicks using event delegation
        $(document).on('click', '.btn-add-row', function() {
            globalRowCounter++;
            var targetBodyId = $(this).data('target-body');
            var uniqueId = Date.now() + '_' + globalRowCounter;
            
            var newField = '<tr id="row' + uniqueId + '" class="dynamic-added row-modified">' +
                '<input type="hidden" class="form-control col-sm-12" name="text_id[]" value="null" />' +
                '<td>' +
                '<label for="responsibility" class="col-sm-12 col-form-label px-0 pt-0">Responsibility(Position)</label>' +
                '<input type="text" class="form-control res_list" name="responsibility[]">' +
                '</td>' +
                '<td>' +
                '<textarea id="rich_text' + uniqueId + '" name="rich_text[]" class="form-control rich_list needs-editor"></textarea>' +
                '</td>' +
                '<td>' +
                '<button type="button" name="remove" class="btn btn-danger btn_remove" data-toggle="tooltip" title="remove">X</button>' +
                '</td>' +
                '</tr>';
            var $targetBody = $('#' + targetBodyId);
            var $addMoreRow = $targetBody.find('tr').last();
            $addMoreRow.before(newField);
            initDocumentRichText($('#rich_text' + uniqueId), {
                height: 200,
                dialogsInBody: true
            });
        });
        
        $(document).on('input change keyup paste', '.res_list', function() {
            var $row = $(this).closest('.dynamic-added');
            var $form = $(this).closest('.dynamic-form');
            var formId = $form.attr('id');
            var rowIndex = $form.find('.dynamic-added').index($row);
            
            if (window.changedRecords && window.changedRecords[formId]) {
                window.changedRecords[formId].add(rowIndex);
            }
            $row.addClass('row-modified').css('background-color', '#fff3cd');
        });
        
        $(document).on('input summernote.change summernote.keyup summernote.paste', '.rich_list', function() {
            var $row = $(this).closest('.dynamic-added');
            var $form = $(this).closest('.dynamic-form');
            var formId = $form.attr('id');
            var rowIndex = $form.find('.dynamic-added').index($row);
            
            if (window.changedRecords && window.changedRecords[formId]) {
                window.changedRecords[formId].add(rowIndex);
            }
            $row.addClass('row-modified').css('background-color', '#fff3cd');
        });
        
        
        $(document).on('click', '.btn-save', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            var modalIndex = $(this).data('modal-index');
            var contentId = $(this).data('content-id');
            saveFrom(modalIndex, contentId);
            
            return false;
        });

    function base64ToBlob(base64, mimeType) {
        var byteString = atob(base64.split(',')[1]);
        var ab = new ArrayBuffer(byteString.length);
        var ia = new Uint8Array(ab);
        for (var i = 0; i < byteString.length; i++) {
            ia[i] = byteString.charCodeAt(i);
        }
        return new Blob([ab], { type: mimeType });
    }
    
    async function compressImage(base64Src, maxWidth = 1200, quality = 0.8) {
        return new Promise((resolve, reject) => {
            var img = new Image();
            img.onload = function() {
                var canvas = document.createElement('canvas');
                var ctx = canvas.getContext('2d');
                
                var width = img.width;
                var height = img.height;
                
                if (width > maxWidth) {
                    height = (height * maxWidth) / width;
                    width = maxWidth;
                }
                
                canvas.width = width;
                canvas.height = height;
                
                ctx.drawImage(img, 0, 0, width, height);
                
                canvas.toBlob(function(blob) {
                    resolve(blob);
                }, 'image/jpeg', quality);
            };
            img.onerror = reject;
            img.src = base64Src;
        });
    }
    
    async function processBase64ImagesInHtml(html) {
        var tempDiv = $('<div>').html(html);
        var images = tempDiv.find('img[src^="data:image"]');
        
        for (var i = 0; i < images.length; i++) {
            var $img = $(images[i]);
            var base64Src = $img.attr('src');
            
            try {
                var blob = await compressImage(base64Src);
                
                var formData = new FormData();
                formData.append('image', blob, 'image_' + Date.now() + '.jpg');
                formData.append('_token', $('meta[name="csrf-token"]').attr('content'));
                
                var response = await $.ajax({
                    url: '{{ route("doc.process_base64_image") }}',
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false
                });
                
                if (response.success && response.url) {
                    console.log('Image', i+1, 'uploaded successfully, replacing with URL');
                    $img.attr('src', response.url);
                } else {
                    console.warn('Failed to upload image', i+1);
                }
            } catch (error) {
                console.error('Error processing image', i+1, ':', error);
            }
        }
        
        return tempDiv.html();
    }
    async function saveFrom(modalIndex, contentId) {
        var $form = $('#form_id_' + contentId);
        var formId = $form.attr('id');
        var $submitBtn = $form.find('.btn-save');
        var originalBtnText = $submitBtn.html();
        $submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Processing images...');
        
        var changedData = [];
        var $modifiedRows = $form.find('.dynamic-added.row-modified');
        
        for (let i = 0; i < $modifiedRows.length; i++) {
            var $row = $($modifiedRows[i]);
            var textId = $row.find('input[name="text_id[]"]').val();
            var responsibility = $row.find('.res_list').val() || '';
            var $richTextArea = $row.find('.rich_list');
            var richText = '';
            if ($richTextArea.length && $richTextArea.next().hasClass('note-editor')) {
                richText = $richTextArea.summernote('code');
            } else {
                richText = $richTextArea.val() || '';
            }
            
            if ((!textId || textId === 'null') && responsibility.trim() === '' && (!richText || richText.trim() === '' || richText === '<p><br></p>')) {
                continue;
            }
            
            richText = await processBase64ImagesInHtml(richText);
            
            changedData.push({
                text_id: textId,
                responsibility: responsibility,
                rich_text: richText
            });
        }
        
        var deletedIds = [];
        if (window.deletedRecords && window.deletedRecords[formId]) {
            deletedIds = window.deletedRecords[formId].slice();
        }
        $form.find('input[name="deleted_records[]"]').each(function() {
            var val = $(this).val();
            if (val && val !== 'null' && deletedIds.indexOf(val) === -1) {
                deletedIds.push(val);
            }
        });
        
        var hasChanges = (changedData.length > 0 || deletedIds.length > 0);
        
        $submitBtn.html('<span class="spinner-border spinner-border-sm"></span> Saving...');
        var formData = {
            _token: $('meta[name="csrf-token"]').attr('content'),
            content_id: contentId,
            document_id: $form.find('input[name="document_id"]').val(),
            title: $form.find('input[name="title"]').val(),
            changed_records: JSON.stringify(changedData),
            deleted_records: JSON.stringify(deletedIds),
            has_changes: hasChanges ? '1' : '0'
        };
        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                $('#successBtn' + modalIndex).show().delay(3000).fadeOut();
                
                if (window.changedRecords) window.changedRecords[formId] = new Set();
                if (window.deletedRecords) window.deletedRecords[formId] = [];
                $form.find('input[name="deleted_records[]"]').remove();
                $form.find('.row-modified').removeClass('row-modified').css('background-color', '');
                
                setTimeout(function() {
                    location.reload();
                }, 2000);
            },
            error: function(xhr) {
                var $dangerBtn = $('#dangerBtn' + modalIndex);
                $dangerBtn.empty();
                
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    $.each(xhr.responseJSON.errors, function(key, value) {
                        $dangerBtn.append('<li>' + value[0] + '</li>');
                    });
                } else {
                    $dangerBtn.append('<li>Error: ' + (xhr.responseJSON?.message || 'Failed to save changes') + '</li>');
                }
                
                $dangerBtn.show().delay(5000).fadeOut();
            },
            complete: function() {
                $submitBtn.prop('disabled', false).html(originalBtnText);
            }
        });
        
        return false;
    }
    });
    
</script>