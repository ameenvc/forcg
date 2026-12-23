@once
@php $browserExportBrand=array_intersect_key(app(\App\Services\ExportBranding::class)->resolve(),array_flip(['name','logo','url','width','height'])); $browserExportBrand['spreadsheetUrl']=route('exports.spreadsheet'); @endphp
<script type="application/json" id="company-export-branding">{!! json_encode($browserExportBrand, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
<div class="company-print-brand" aria-hidden="true">@if($browserExportBrand['logo'])<img src="{{ $browserExportBrand['logo'] }}" alt="Company logo">@endif<strong>{{ $browserExportBrand['name'] }}</strong></div>
<style>.company-print-brand{display:none}@media print{.company-print-brand{display:flex!important;align-items:center;gap:20px;justify-content:center;padding:0 0 14px;margin-bottom:16px;border-bottom:2px solid #6964ba;color:#263d60;background:white;font-size:18px;break-inside:avoid}.company-print-brand img{max-width:120px;max-height:50px;object-fit:contain}}</style>
<script src="{{ asset('js/export-branding.js') }}?v={{ sha1_file(public_path('js/export-branding.js')) }}"></script>
@endonce
