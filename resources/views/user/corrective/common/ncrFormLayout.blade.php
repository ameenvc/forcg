{{--
    Shared layout helper for all NCR workflow pages.
    Location: resources/views/user/corrective/common/ncrFormLayout.blade.php

    Column convention (plain Bootstrap grid, set directly in each Blade file):
        width 3  (4 / row desktop) -> col-12 col-md-6 col-lg-3
        width 4  (3 / row desktop) -> col-12 col-md-6 col-lg-4
        width 6  (descriptive)     -> col-12 col-lg-6
        width 12 (full)            -> col-12
    Tablet (md) = max 2 per row, mobile = 1 per row.

    Pages that use  <div class="row ncr-form">  also get the responsive safety rules below.
--}}
<style>
    /* ===== Responsive safety rules for <div class="row ncr-form"> ===== */

    /* A column may shrink below its content width instead of pushing the row wider. */
    .ncr-form > [class*="col-"] {
        min-width: 0;
    }

    /* The form-group column already supplies the gutter, so the inner label/input
       wrappers must not add a second 15px gutter (it squeezed fields on phones). */
    .ncr-form > .form-group > label[class*="col-"],
    .ncr-form > .form-group > div[class*="col-"] {
        padding-left: 0;
        padding-right: 0;
    }

    /* select2 copies the select's pixel width when it initialises and never resizes it.
       Force it to follow the column width at every screen size. */
    .ncr-form .select2-container {
        width: 100% !important;
        max-width: 100%;
    }

    .ncr-form .form-control,
    .ncr-form .note-editor {
        max-width: 100%;
    }

    .ncr-form .col-form-label {
        overflow-wrap: anywhere;
    }

    /* ===== Choice chips (Type field) ===== */
    .ncr-chips {
        position: relative;
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .ncr-chips input[type="radio"] {
        position: absolute;
        opacity: 0;
        width: 1px;
        height: 1px;
        pointer-events: none;
    }

    .ncr-chips label {
        margin: 0;
        padding: 5px 14px;
        border: 1px solid #ced4da;
        border-radius: 20px;
        background: #fff;
        font-size: 13px;
        line-height: 1.4;
        cursor: pointer;
        user-select: none;
        transition: background .15s, border-color .15s, color .15s;
    }

    .ncr-chips label:hover {
        border-color: #3c90df;
    }

    .ncr-chips input:checked + label {
        background: #3c90df;
        border-color: #3c90df;
        color: #fff;
    }

    .ncr-chips input:focus-visible + label {
        box-shadow: 0 0 0 .2rem rgba(60, 144, 223, .35);
    }
</style>
<script>
    /**
     * Admin-configured fields are loaded via AJAX with their own column classes.
     * Re-apply the standard classes so they follow the same 4 / 2 / 1 per-row rule.
     *   compact field     -> col-12 col-md-6 col-lg-3
     *   descriptive field -> col-12 col-lg-6   (e.g. Item Description)
     *   observation / recommended action -> col-12
     * Descriptive/full fields also get .ncr-dynamic-descriptive so a page can attach an RTE.
     */
    function normalizeNcrDynamicFields() {
        const isColumnClass = /^(col|offset)(-(sm|md|lg|xl))?-\d+$/;

        $('.productNcrFieldClass').each(function () {
            const $field = $(this);
            const labelText = $.trim($field.find('label').first().text()).toLowerCase();

            const isFullWidth = /\bobservation\b|recommended\s+action/.test(labelText);
            const isDescriptive = $field.find('textarea').length > 0
                || /description|details|comment|remark|root\s*cause|corrective\s*action/.test(labelText);

            let layout = 'col-12 col-md-6 col-lg-3';
            if (isFullWidth) {
                layout = 'col-12';
            } else if (isDescriptive) {
                layout = 'col-12 col-lg-6';
            }

            // Replace only the Bootstrap column/offset classes; ids, names and
            // every other class on the wrapper stay untouched.
            const oldColumnClasses = ($field.attr('class') || '')
                .split(/\s+/)
                .filter(function (c) { return isColumnClass.test(c); })
                .join(' ');

            $field.removeClass(oldColumnClasses + ' ncr-dynamic-descriptive').addClass(layout);

            if (isFullWidth || isDescriptive) {
                $field.addClass('ncr-dynamic-descriptive');
            }
        });
    }

    /**
     * Rich text editor for editable descriptive Admin-configured fields (e.g. Item Description).
     * Read-only / disabled textareas are left untouched.
     */
    function initNcrDynamicRte() {
        if (typeof $.fn.summernote !== 'function') {
            return;
        }

        $('.productNcrFieldClass.ncr-dynamic-descriptive textarea').each(function () {
            const $textarea = $(this);

            if ($textarea.prop('readonly') || $textarea.prop('disabled') || $textarea.next('.note-editor').length) {
                return;
            }

            $textarea.addClass('ncr-dynamic-rte').summernote({
                height: 160,
                minHeight: 120,
                maxHeight: 400,
                dialogsInBody: true,
                disableDragAndDrop: true,
                toolbar: [
                    ['font', ['bold', 'italic', 'underline']],
                    ['para', ['ul', 'ol']],
                    ['insert', ['link']],
                    ['view', ['fullscreen']]
                ],
                callbacks: {
                    onChange: function (contents) {
                        $textarea.val(contents);
                    }
                }
            });
        });
    }
</script>