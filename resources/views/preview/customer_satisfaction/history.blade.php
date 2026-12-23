<style>
    table {
        font-size: 0.75rem;
    }

    #main_table thead th {
        cursor: grab;
        user-select: none;
    }

    #main_table thead th:active {
        cursor: grabbing;
    }

    #main_table thead th:not(:last-child):hover {
        background-color: #dbeafe;
        color: blue;
    }

    .sortable-ghost {
        opacity: 0.4;
        background-color: #dbeafe !important;
        color: blue;
    }
</style>

<head>
    <link rel="stylesheet" href="{{ asset('css/user/vendor/history.css') }}">
</head>

<div>

    <!-- Customer Information -->
    <table class="table table-bordered table-striped table-vcenter">
        <tbody>
            <tr>
                <td class="text-left blue-td" style="opacity: 0.6">Customer ID</td>
                <td class="text-center white-td" style="opacity: 0.6">123123</td>

                <td class="text-left blue-td" style="opacity: 0.6">Customer Name</td>
                <td class="text-center white-td" style="opacity: 0.6">Customer A</td>

                <td class="text-left blue-td" style="opacity: 0.6">Location</td>
                <td class="text-center white-td" style="opacity: 0.6">Location A</td>
            </tr>

            <tr>
                <td class="text-left blue-td" style="opacity: 0.6">Added Year</td>
                <td class="text-center white-td" style="opacity: 0.6">2026</td>

                <td class="text-left blue-td" style="opacity: 0.6">Product/Service</td>
                <td class="text-center white-td" style="opacity: 0.6">Product A</td>

                <td class="text-center white-td" style="opacity: 0.6"></td>
                <td class="text-center white-td" style="opacity: 0.6"></td>
            </tr>
        </tbody>
    </table>

    <br>

    <!-- Survey History -->
    <div class="table-responsive">
        <table
            class="table table-bordered table-striped table-vcenter"
            id="main_table"
            >
            <thead>
                <tr id="table-header" class="sortable-field">
                    <th style="font-size: 0.75rem" class="text-center th-class" data-index="{{array_shift($field_index)}}">Survey date</th>
                    <th style="font-size: 0.75rem" class="text-center th-class" data-index="{{array_shift($field_index)}}">Filled by(Name)</th>
                    <th style="font-size: 0.75rem" class="text-center th-class" data-index="{{array_shift($field_index)}}">Filled by(Position)</th>
                    <th style="font-size: 0.75rem" class="text-center th-class" data-index="{{array_shift($field_index)}}">Overall score</th>
                    {!!$fields!!}
                    {!!$addonfield!!}
                    <th style="font-size: 0.75rem; opacity: 0.6" class="text-center th-class locked-column" data-index="1000000">View</th>
                </tr>
            </thead>
            @php
                // Count the <th> tags
                preg_match_all('/<th\b[^>]*>/i', $fields, $fieldMatches);
                preg_match_all('/<th\b[^>]*>/i', $addonfield, $addonMatches);

                $fieldsCount = count($fieldMatches[0]);
                $addonfieldCount = count($addonMatches[0]);

                // Generate empty <td> elements
                $columns = '';

                for ($i = 0; $i < $fieldsCount + $addonfieldCount; $i++) {
                    $columns .= '<td></td>';
                }
            @endphp
            <tbody>
                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    {!!$columns!!}
                    <td class="locked-column"></td>
                </tr>
                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    {!!$columns!!}
                    <td class="locked-column"></td>
                </tr>
                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    {!!$columns!!}
                    <td class="locked-column"></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>


<!-- SortableJS -->
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>


<script>

$(document).ready(function () {

    const table = document.getElementById('main_table');
    const headerRow = document.getElementById('table-header');
    let lastOrder = [];
    let hasChanged = false;
    let isDragging = false;

    let id = $('#modulepageid').val();
    let savedOrders = $('#all_field_orders_input').val();

    try {
        savedOrders = savedOrders ? JSON.parse(savedOrders) : [];
    } catch (error) {
        console.error('Invalid JSON:', error);
        savedOrders = [];
    }

    if (!table || !headerRow) {
        return;
    }
    console.log(savedOrders);

    /*
     * Get the current header order
     */
    function getCurrentOrder() {

        let order = [];

        $(headerRow).children('[data-index]').each(function () {
            order.push(String($(this).data('index')));
        });

        return order;
    }

    /*
     * Restore the table to the order that existed
     * before the drag started.
     */
    function restorePreviousOrder() {

        if (!lastOrder.length) {
            return;
        }

        /*
         * Get the CURRENT header order.
         *
         * The body cells are currently in this same order.
         */
        let currentHeaderOrder = getCurrentOrder();


        /*
         * Restore tbody rows first.
         */
        table.querySelectorAll('tbody tr').forEach(function (row) {

            const cells = Array.from(row.children);
            const cellMap = {};

            /*
             * Map each cell to its data-index based on
             * the current header position.
             */
            currentHeaderOrder.forEach(function (index, position) {

                if (cells[position]) {
                    cellMap[index] = cells[position];
                }
            });


            /*
             * Rebuild the row using the previous order.
             */
            lastOrder.forEach(function (index) {

                if (cellMap[index]) {
                    row.appendChild(cellMap[index]);
                }
            });
        });


        /*
         * Restore header order.
         */
        lastOrder.forEach(function (index) {

            const headerCell = $(headerRow)
                .children('[data-index="' + index + '"]');

            if (headerCell.length) {
                headerRow.appendChild(headerCell[0]);
            }
        });


        console.log('Restored order:', lastOrder);
    }


    new Sortable(headerRow, {
        animation: 150,
        direction: 'horizontal',
        draggable: 'th:not(.locked-column)',
        ghostClass: 'sortable-ghost',
        onStart: function () {
            isDragging = true;
            /*
             * IMPORTANT:
             * Save the order BEFORE Sortable changes it.
             */
            lastOrder = getCurrentOrder();
            console.log('Drag started');
            console.log('Previous order:', lastOrder);
        },
        onEnd: function (evt) {
            isDragging = false;
            let newOrder = [];

            $('.sortable-field').children().each(function () {
                newOrder.push($(this).data('index'));

            });
            console.log(lastOrder);
            console.log(newOrder);
            // Mark changed if order is different
            if (JSON.stringify(newOrder) !== JSON.stringify(lastOrder)) {
                hasChanged = true;
            }

            const oldIndex = evt.oldIndex;
            const newIndex = evt.newIndex;
            console.log('Column moved:',oldIndex,'→',newIndex);

            // Nothing changed
            if (oldIndex === newIndex) {
                hasChanged = false;
                return;
            }

            if (newIndex != 1000000) {
                return;
            }
            /*
             * IMPORTANT:
             *
             * Only select tbody rows.
             *
             * Do NOT use:
             *
             * table.querySelectorAll('tr')
             *
             * because that also includes the header row.
             */

            const rows = table.querySelectorAll(
                'tbody tr'
            );


            rows.forEach(function (row) {
                const cells = Array.from(
                    row.children
                );

                // Safety check
                if (oldIndex >= cells.length || newIndex >= cells.length) {
                    return;
                }

                const movedCell = cells[oldIndex];
                /*
                 * Moving LEFT → RIGHT
                 */


                if (oldIndex < newIndex) {
                    row.insertBefore(movedCell, cells[newIndex].nextSibling);
                }
                /*
                 * Moving RIGHT → LEFT
                 */
                else {
                    row.insertBefore(movedCell, cells[newIndex]);
                }
            });
        }
    });
    $(headerRow).on('mouseleave', function () {
        if (!hasChanged || isDragging) return;
        // Delay to avoid false triggers during auto-scroll
        setTimeout(() => {
            if (isDragging || !hasChanged) return;

            let newOrder = [];

            $('.sortable-field').children('[data-index]').each(function () {
                newOrder.push(String($(this).data('index')));
            });

            newOrder = newOrder.slice(0, -1);
            Swal.fire({
                title: 'Save Changes?',
                text: "Do you want to save the new field order?",
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, save it!',
                cancelButtonText: 'No, discard',
            }).then((result) => {
                if (result.isConfirmed) {

                    savedOrders[id] = newOrder;

                    $('#all_field_orders_input').val(JSON.stringify(savedOrders));
                    if($('#is_edit_page').val()=='false'){
                        Swal.fire('Note', 'Your changes will be saved after successful field creation.', 'info');
                    }else{
                        Swal.fire('Note', 'Your changes will be saved after successful field update.', 'info');
                    }
                    isDragging = false;
                    hasChanged = false;
                }else {
                    console.log(
                        'Discarding changes. Restoring:',
                        lastOrder
                    );

                    // Restore the previous table state
                    restorePreviousOrder();

                    // Reset state
                    hasChanged = false;
                    isDragging = false;
                }
            });
        }, 500); // 0.5-second delay to ignore false leaves during scroll
    });
});

</script>
