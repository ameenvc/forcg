<a href="{{ route('vendor.detail', $vendor->id) }}" class="btn register-view-button"
   @if(!empty($quickView)) data-vendor-quick-view="{{ route('vendor.quick-view', $vendor->id) }}" data-vendor-preview-name="{{ $vendor->vendor_name }}" @endif
   aria-label="View vendor {{ $vendor->vendor_name }}" title="View vendor">
    <i class="far fa-eye" aria-hidden="true"></i>
</a>
