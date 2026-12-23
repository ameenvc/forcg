@extends('admin.nav')

@section('content')
<link rel="stylesheet" href="{{ asset('css/admin-home.css') }}?v={{ filemtime(public_path('css/admin-home.css')) }}">
<div class="content risk-module-page admin-home admin-approvals">
    <header class="admin-home-header">
        <div>
            <p class="admin-home-eyebrow">Administration</p>
            <h1>Account approvals</h1>
            <p>Review registration requests and approve accounts with verified emails.</p>
        </div>
        <a class="btn btn-outline-primary" href="{{ route('admin.successlogin') }}"><i class="fa fa-arrow-left" aria-hidden="true"></i> Admin overview</a>
    </header>

    <section class="admin-home-metrics" aria-label="Approval queue totals">
        @foreach ([
            ['Pending requests', $pendingCount, '', 'fa-users'],
            ['Ready for approval', $verifiedCount, 'verified', 'fa-user-check'],
            ['Awaiting verification', $pendingCount - $verifiedCount, 'unverified', 'fa-envelope'],
        ] as [$label, $count, $value, $icon])
            <a class="admin-home-metric" href="{{ route('app.view', array_filter(['verification' => $value, 'q' => $search], 'strlen')) }}"
                @if ($verification === $value) aria-current="true" @endif>
                <i class="fa {{ $icon }}" aria-hidden="true"></i>
                <span>{{ $label }}</span>
                <strong>{{ number_format($count) }}</strong>
            </a>
        @endforeach
    </section>

    @if (session('approvalSuccess'))
        <div class="alert alert-success" role="status">{{ session('approvalSuccess') }}</div>
    @endif
    @if (session('approvalWarning'))
        <div class="alert alert-warning" role="alert">{{ session('approvalWarning') }}</div>
    @endif
    @include('shared.forms.submission-errors')

    <section class="admin-home-panel" aria-labelledby="approval-requests-title">
        <div class="admin-home-panel-heading">
            <div><h2 id="approval-requests-title">Registration requests</h2><p>{{ number_format($users->total()) }} matching {{ \Illuminate\Support\Str::plural('request', $users->total()) }}</p></div>
        </div>
        <form action="{{ route('app.view') }}" method="get" class="admin-approval-filters" role="search">
            <label><span class="sr-only">Search requests</span><input class="form-control" type="search" name="q" maxlength="120" placeholder="Search name, email, or department…" value="{{ $search }}"></label>
            <label><span class="sr-only">Email verification</span>
                <select class="form-control" name="verification">
                    <option value="">All verification statuses</option>
                    <option value="verified" @if($verification === 'verified') selected @endif>Verified</option>
                    <option value="unverified" @if($verification === 'unverified') selected @endif>Awaiting verification</option>
                </select>
            </label>
            <button class="btn btn-primary" type="submit">Search</button>
            @if ($search !== '' || $verification !== '')<a class="btn btn-outline-primary" href="{{ route('app.view') }}">Clear filters</a>@endif
        </form>

        @if ($users->count())
            <div class="admin-home-table admin-approval-table" role="region" aria-label="Registration requests" tabindex="0">
                <table>
                    <thead><tr><th scope="col">Applicant</th><th scope="col">Department</th><th scope="col">Requested</th><th scope="col">Email verification</th><th scope="col">Actions</th></tr></thead>
                    <tbody>
                        @foreach ($users as $user)
                            @php($verified = (bool) $user->is_email_verified)
                            <tr>
                                <th scope="row"><strong>{{ $user->name }}</strong><small>{{ $user->email }}</small></th>
                                <td>{{ $user->deptid ?: 'Unassigned' }}</td>
                                <td>@if ($user->created_at)<time datetime="{{ \Carbon\Carbon::parse($user->created_at)->toAtomString() }}">{{ \Carbon\Carbon::parse($user->created_at)->format('d M Y') }}</time>@else — @endif</td>
                                <td><span class="admin-approval-status" @if($verified) data-verified @endif>{{ $verified ? 'Verified' : 'Awaiting verification' }}</span></td>
                                <td><div class="admin-approval-actions">
                                    @if ($verified)
                                        <form method="post" action="{{ route('accept.approval') }}">
                                            @csrf
                                            <input type="hidden" name="userid" value="{{ $user->id }}">
                                            <button class="btn btn-primary btn-sm" type="submit" aria-label="Approve {{ $user->name }}">Approve</button>
                                        </form>
                                    @endif
                                    <form method="post" action="{{ route('reject.approval') }}" onsubmit="return confirm('Remove this pending account? This cannot be undone.');">
                                        @csrf
                                        <input type="hidden" name="userid" value="{{ $user->id }}">
                                        <button class="btn btn-outline-danger btn-sm" type="submit" aria-label="{{ $verified ? 'Reject' : 'Remove' }} {{ $user->name }}">{{ $verified ? 'Reject' : 'Remove' }}</button>
                                    </form>
                                </div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($users->hasPages())<div class="admin-approval-pagination">{{ $users->links() }}</div>@endif
        @else
            <p class="admin-home-empty">{{ $pendingCount ? 'No requests match this search or filter.' : 'No accounts are awaiting approval.' }}</p>
        @endif
    </section>
</div>
@endsection
