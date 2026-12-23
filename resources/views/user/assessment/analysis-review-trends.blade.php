<section class="record-workflow" aria-labelledby="assessment-yearly-review">
    <div class="corrective-analysis-overview">
        <div class="corrective-analysis-section-heading">
            <h2 id="assessment-yearly-review">Review performance by creation year</h2>
        </div>
        <div class="corrective-analysis-grid assessment-volume-grid">
            @foreach([
                'time' => ['Average and median days to review', 'Calendar days to the first logged initial decision, or the stored review date for older records.', 'View yearly review times'],
                'coverage' => ['Review coverage', 'Share of active assessments with a valid recorded review date.', 'View yearly review coverage'],
            ] as $metric => [$title, $description, $summary])
                @php($hasData = $metric === 'time' ? collect($priority['yearlyReview'])->sum('reviewed') : !empty($priority['yearlyReview']))
                <section class="corrective-analysis-panel" aria-labelledby="assessment-review-{{ $metric }}">
                    <h3 id="assessment-review-{{ $metric }}">{{ $title }}</h3>
                    <p class="corrective-period-label">{{ $description }}</p>
                    @if($hasData)
                        <div class="corrective-analysis-chart" data-assessment-review-chart hidden>
                            <canvas role="img" aria-label="{{ $title }} by creation year"
                                data-review-metric="{{ $metric }}" data-review-trend="{{ json_encode($priority['yearlyReview']) }}"></canvas>
                        </div>
                        <details class="corrective-trend-counts" open>
                            <summary>{{ $summary }}</summary>
                            <table class="risk-count-table">
                                <thead><tr><th scope="col">Year</th>
                                    @if($metric === 'time')
                                        <th scope="col">Reviews</th><th scope="col">Average days</th><th scope="col">Median days</th>
                                    @else
                                        <th scope="col">Assessments</th><th scope="col">Reviews</th><th scope="col">Coverage</th>
                                    @endif
                                </tr></thead>
                                <tbody>
                                    @foreach($priority['yearlyReview'] as $row)
                                        <tr><th scope="row">{{ $row['year'] }}</th>
                                            @if($metric === 'time')
                                                <td>{{ number_format($row['reviewed']) }}</td>
                                                <td>{{ $row['average'] === null ? '—' : number_format($row['average'], 1) }}</td>
                                                <td>{{ $row['median'] === null ? '—' : number_format($row['median'], 1) }}</td>
                                            @else
                                                <td>{{ number_format($row['total']) }}</td><td>{{ number_format($row['reviewed']) }}</td>
                                                <td>{{ number_format($row['coverage'], 1) }}%</td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </details>
                    @else
                        <p class="corrective-period-label">{{ $metric === 'time' ? 'No valid review dates in this view.' : 'No dated assessments in this view.' }}</p>
                    @endif
                </section>
            @endforeach
        </div>
    </div>
</section>
@if($priority['yearlyReview'])
    @once
        <script src="{{ versionedCache('js/plugins/chart.js/Chart.min.js') }}" defer></script>
        <script src="{{ versionedCache('js/assessment-review-trends.js') }}" defer></script>
    @endonce
@endif
