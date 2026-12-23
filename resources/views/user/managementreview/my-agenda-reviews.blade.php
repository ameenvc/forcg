@extends('layouts.backend')

@section('content')
@component('user.managementreview.frame', ['reviewTitle' => 'My agenda reviews', 'reviewIcon' => 'fa-user-check'])
<section class="management-review-card" data-review-table>
    <h2><i class="fa fa-clipboard-check" aria-hidden="true"></i>Agenda reviews assigned to me</h2>
    @if($reviews->isNotEmpty())
        @include('user.managementreview.table-filters', [
            'filterPlaceholder' => 'Search displayed reviews…',
            'filterOptions' => ['pending' => 'Review requested', 'reviewed' => 'Reviewed'],
        ])
        <div class="management-review-table table-responsive" role="region" aria-label="My agenda review requests" tabindex="0">
            <table class="table table-vcenter risk-module-table mb-0">
                <thead><tr><th scope="col">Agenda item</th><th scope="col">Meeting date</th><th scope="col">Requested by</th><th scope="col">Status</th></tr></thead>
                <tbody>
                    @foreach($reviews as $review)
                        <tr data-review-row="{{ $review->reviewed_at ? 'reviewed' : 'pending' }}">
                            <td><a href="{{ route('management.recordminutes', $review->schedule_id) }}#{{ $review->topicAnchor() }}">{{ $review->topic_title }}</a></td>
                            <td>{{ \Carbon\Carbon::parse($review->meeting->date)->format('d M Y') }}</td>
                            <td>{{ $review->requested_by }}</td>
                            <td>
                                @if($review->reviewed_at)
                                    <span class="badge badge-success">Reviewed</span>
                                    <small class="d-block">{{ $review->reviewed_at->copy()->setTimezone('Asia/Riyadh')->format('d M Y H:i') }} Riyadh</small>
                                @else
                                    <span class="badge badge-warning">{{ $review->response_due && $review->response_due < today('Asia/Riyadh')->toDateString() ? 'Overdue' : 'Review requested' }}</span>
                                    @if($review->response_due)<small class="d-block">Due {{ $review->response_due }}</small>@endif
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="management-review-empty mt-2" data-review-no-match hidden>No displayed reviews match the filters.</p>
        <div class="mt-3">{{ $reviews->links('shared.tables.pagination') }}</div>
    @else
        <p class="management-review-empty">No agenda reviews are assigned to you.</p>
    @endif
</section>
@endcomponent
@endsection
