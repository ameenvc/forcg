@php $exportBrand=app(\App\Services\ExportBranding::class)->resolve($clientDetails ?? ($commanData['clientDetails'] ?? null)); @endphp
<table data-export-brand-header="true" style="width:100%;border-collapse:collapse;margin-bottom:14px;border-bottom:2px solid #6964ba;font-family:DejaVu Sans,sans-serif;"><tr>
<td style="width:24%;padding:6px 0 12px;border:0;background:transparent;vertical-align:middle;">@if($exportBrand['logo'])<img src="{{ $exportBrand['logo'] }}" alt="Company logo" style="max-width:120px;max-height:52px;">@endif</td>
<td style="width:52%;padding:6px 8px 12px;border:0;background:transparent;vertical-align:middle;text-align:center;font-size:16px;font-weight:bold;color:#293d61;">{{ $exportBrand['name'] }}</td>
<td style="width:24%;padding:6px 0 12px;border:0;background:transparent;vertical-align:middle;text-align:right;font-size:10px;color:#64748b;">Exported {{ now()->format('d M Y') }}</td>
</tr></table>
