<style>
    table.assessment-pdf { width: 100%; border-collapse: collapse; font-size: 9pt; }
    .assessment-pdf th, .assessment-pdf td { padding: 5px; border-bottom: 1px solid #dce3ef; vertical-align: top; }
    .assessment-pdf th { text-align: left; background: #f1f4fa; color: #263d60; }
    .assessment-pdf-items th { width: 9.5%; }
    .assessment-pdf-items th:last-child { width: 24%; }
</style>
@php($brand = app(\App\Services\ExportBranding::class)->resolve())
<table style="width:100%; border-bottom:2px solid #6964ba">
    <tr>
        <td style="width:25%">
            @if($brand['path'])<img src="{{ $brand['path'] }}" style="max-width:120px; max-height:52px" alt="Company logo">@endif
        </td>
        <td style="text-align:center; font-weight:bold">{{ $brand['name'] ?: config('app.name') }}</td>
        <td style="width:25%; text-align:right">Exported {{ now()->timezone('Asia/Riyadh')->format('d M Y') }}</td>
    </tr>
</table>
<h1>{{ $title }}</h1>
