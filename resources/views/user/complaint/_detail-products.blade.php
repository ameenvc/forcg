@php
    $productColumns = [
        'idno' => ['idno', 'ID number'],
        'itemcode' => ['item_code', 'Item code'],
        'productdesc' => ['product_description', 'Product description'],
        'sizeofitem' => ['size_of_item', 'Item size'],
        'unit' => ['unit', 'Unit'],
        'totalquant' => ['total_delivery_quantity', 'Delivery quantity'],
        'affectquant' => ['affected_quantity', 'Affected quantity'],
        'costimpact' => ['cost_impact', 'Cost impact'],
        'complaintcategory' => ['complaint_category', 'Complaint category'],
        'salereturnreq' => ['sale_return_request', 'Sales return request'],
        'reworkreq' => ['rework_request', 'Rework request'],
    ];
    if ($activeComplaintTemplateId !== null) {
        $productColumns = array_filter($productColumns, static function ($key) use ($complaintTemplateSectionFields) {
            return !empty($complaintTemplateSectionFields[$key]['enable_field']);
        }, ARRAY_FILTER_USE_KEY);
    }
@endphp
@if($records->isNotEmpty() && $productColumns)
    <section id="record-products" class="corrective-detail-section">
        <h2>Products</h2>
        <div class="table-responsive complaint-product-scroll" tabindex="0" role="region" aria-label="Complaint products">
            <table class="table risk-module-table mb-0">
                <thead>
                    <tr>
                        @foreach($productColumns as $key => [$field, $label])
                            <th scope="col">{{ $complaintTemplateSectionFields[$key]['field_display_label'] ?? $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($records as $product)
                        <tr>
                            @foreach($productColumns as [$field, $label])
                                @php
                                    $value = $product->$field;
                                    if ($field === 'unit') {
                                        $value = $complaintProductUnits->get($value) ?? $value;
                                    } elseif ($field === 'complaint_category') {
                                        $value = collect(explode(',', (string) $value))->map(static function ($id) use ($complaintProductCategories) {
                                            return $complaintProductCategories->get(trim($id));
                                        })->filter()->implode(', ');
                                    }
                                @endphp
                                <td>{{ $value === null || $value === '' ? '—' : $value }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
