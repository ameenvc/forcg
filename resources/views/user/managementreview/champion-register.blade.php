@extends('layouts.backend')

@section('content')
@component('user.managementreview.frame', ['reviewTitle' => 'CG Champions', 'reviewIcon' => 'fa-award'])
<section class="management-review-card mt-3" aria-labelledby="champion-filters">
    <h2 id="champion-filters">Awarded Champions</h2>
    <form method="get" action="{{ route('management.champions') }}" class="form-inline">
        <label for="award-period" class="mr-2">Award quarter</label>
        <select class="form-control mr-3 mb-2" id="award-period" name="award_period">
            @foreach($awardPeriods as $period)
                <option value="{{ $period }}" {{ $period === $awardPeriod ? 'selected' : '' }}>{{ $period }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-sm btn-primary mb-2">View quarter</button>
    </form>
</section>
<section class="management-review-card mt-3" aria-label="Awarded Champions">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th scope="col">Champion</th><th scope="col">Verified work</th><th scope="col">Evidence</th></tr></thead>
            <tbody>
                @forelse($candidates as $candidate)
                    @if(isset($candidate['award']))
                        @include('user.managementreview.champion-award-row', ['recipient' => $candidate['award']])
                    @else
                        <tr>
                            <td>{{ $candidate['unawarded_title'] }}</td>
                            <td colspan="2">{{ $awardsReady ? 'No award yet.' : 'Award records are unavailable.' }}</td>
                        </tr>
                    @endif
                @empty
                    <tr><td colspan="3">No Champions match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $candidates->links() }}
</section>
@endcomponent
@endsection
