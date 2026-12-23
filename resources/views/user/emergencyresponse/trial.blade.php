@extends('layouts.backend')

@section('content')
<div class="content">
    <a href="{{ route('user.modules') }}">All modules</a>
    <section class="card mt-3">
        <div class="card-body">
            <h1 class="h3">Emergency Response</h1>
            <p>Schedule emergency drills for your locations and assign drill teams.</p>
            @if(session('trial_status') || session('message'))
                <p class="alert alert-info" role="status">{{ session('trial_status') ?? session('message') }}</p>
            @endif
            @if($mode === 'trial')
                <p><strong>{{ \App\Services\EmergencyResponseTrial::LIMIT - $remaining }} of {{ \App\Services\EmergencyResponseTrial::LIMIT }} trial scenarios used</strong></p>
                @if($canUse && $remaining)
                    <a href="{{ route('emergency.addemergencyresponse') }}" class="btn btn-primary">Add emergency scenario</a>
                @elseif(!$canUse)
                    <p>Ask your company admin for Emergency Response permission.</p>
                @else
                    <p>Request full access to schedule more emergency scenarios.</p>
                @endif
                @if($canUse && $records->isNotEmpty())
                    <div class="table-responsive mt-3">
                        <table class="table">
                            <thead><tr><th>Scenario</th><th>Next drill</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach($records as $record)
                                    <tr><td>{{ $record->emergency_situation_name }}</td><td>{{ $record->drill_date_next }}</td><td>{{ $record->status }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            @else
                <p>The Emergency Response pilot allows your company to schedule up to five emergency scenarios.</p>
            @endif
            @if($settings->requested_at)
                <p class="mt-3">An access request is pending.</p>
            @elseif(auth('web')->check() && !auth('admin')->check())
                <form action="{{ route('emergency.trial.request') }}" method="post" class="mt-3">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary">{{ $mode === 'trial' && !$remaining ? 'Request full access' : 'Request access' }}</button>
                </form>
            @elseif(auth('admin')->check())
                <p class="mt-3">Contact your Super Admin to start the trial or enable full access.</p>
            @endif
        </div>
    </section>
</div>
@endsection
