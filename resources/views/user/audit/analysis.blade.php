@extends('pages.datatables')
@section('content')
<div class="content risk-module-page audit-workspace audit-analysis-page" data-audit-word-url="{{ route('audit.analysis.word') }}" data-audit-word-filters="{{ json_encode(array_merge($filters,['opened_year'=>$findingAnalysis['filters']['opened_year']??''])) }}" data-audit-pptx-library="{{ asset('js/pptxgen.bundle.js') }}?v=4.0.1">
<div class="audit-analysis-shell">
@include('user.audit.shared.header',['auditTitle'=>'Audit Overview','auditTab'=>'analysis','auditAnalysisExport'=>true,'auditIndividualExport'=>$canScheduleAnalysis && !empty($charts)])
@include('exporting.browser-branding')
<link rel="stylesheet" href="{{ asset('css/audit-analysis-dashboard.css') }}?v={{ filemtime(public_path('css/audit-analysis-dashboard.css')) }}">
<div class="audit-analysis-surface" id="audit-analysis-overview">
<div class="audit-export-print-heading"><h1>Selected internal audit graphs</h1><p data-audit-print-scope></p></div>
<p class="audit-help" data-audit-export-status role="status" aria-live="polite" hidden></p>
@include('user.audit.shared.errors')
<p hidden class="audit-help" id="audit-analysis-scope" data-audit-export-scope>Findings: <strong>current status</strong> {{ !empty($findingAnalysis['filters']['opened_year'])?' · created in '.$findingAnalysis['filters']['opened_year']:' · all creation years' }}.@if($canScheduleAnalysis) Audits: <strong>{{ $filters['year']??'all years' }}</strong>.@endif @if(!empty($filters['q'])) Finding search: “{{ $filters['q'] }}”.@endif @if(!empty($filters['schedule_q'])) Audit search: “{{ $filters['schedule_q'] }}”.@endif</p>
@include('user.audit.shared.findings-overview')
<script defer src="{{ versionedCache('js/overview-bar-values.js') }}"></script>
@if($canScheduleAnalysis)
@include('user.audit.shared.analysis-charts',['charts'=>$charts,'auditChartTools'=>true,'auditBlockFilters'=>true])
@if($charts)
@include('user.audit.shared.single-chart-export')
@endif
@else
<script defer src="{{ asset('js/plugins/chart.js/Chart.bundle.min.js') }}"></script>
<script defer src="{{ versionedCache('js/audit-analysis-charts.js') }}"></script>
@endif
</div>
</div>
<script defer src="{{ versionedCache('js/audit-overview-rating.js') }}"></script>
<script defer src="{{ asset('js/audit-analysis-export.js') }}?v={{ filemtime(public_path('js/audit-analysis-export.js')) }}"></script>
</div>
@endsection
