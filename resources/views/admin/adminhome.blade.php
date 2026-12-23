@extends('admin.nav')

@section('content')
<link rel="stylesheet" href="{{ asset('css/admin-home.css') }}?v={{ filemtime(public_path('css/admin-home.css')) }}">
@php
    $metrics = [
        ['Pending approvals', $pendingApproval, 'fa-user-clock', route('app.view'), 'Review requests'],
        ['Approved users', $totalUsersCount, 'fa-users', route('admin.viewUsers'), 'Manage users'],
        ['Employees', $totalEmployee, 'fa-id-card', url('/admin/employeelist'), 'Employee directory'],
        ['Departments', $totalDepartments, 'fa-sitemap', url('/admin/viewDepartments'), 'Manage departments'],
        ['Enabled modules', $enabledModules, 'fa-th-large', route('user.modules'), 'Browse modules'],
    ];
    $shortcuts = [
        ['Users and access', 'Manage accounts and module access.', 'fa-users-cog', route('admin.viewUsers')],
        ['Roles and permissions', 'Review role assignments.', 'fa-user-shield', url('/admin/manageRoles')],
        ['Data integrations', 'Prepare external data connections when needed.', 'fa-plug', route('admin.data-integrations')],
        ['Organisation profile', 'Manage organisation details.', 'fa-building', route('admin.organization-profile')],
        ['Company branding', 'Manage the logo and company profile.', 'fa-palette', route('admin.client.profile')],
    ];
    $activity = [
        ['Active in the last 30 days', $recentlyActive, 'recent'],
        ['Last seen more than 30 days ago', $inactive, 'inactive'],
        ['Never signed in', $neverSignedIn, 'new'],
    ];
    $departmentScale = max(1, $departmentRows->max('employees'), $departmentRows->max('users'));
@endphp
<div class="content risk-module-page admin-home">
    <header class="admin-home-header">
        <div>
            <p class="admin-home-eyebrow">Administration</p>
            <h1>Admin overview</h1>
            @if($organization)<p>{{ $organization }}</p>@endif
        </div>
        <a class="btn btn-outline-primary" href="{{ route('user.successlogin') }}"><i class="fa fa-external-link-alt" aria-hidden="true"></i> User workspace</a>
    </header>

    <section class="admin-home-metrics" aria-label="Account and organisation totals">
        @foreach ($metrics as $index => [$label, $count, $icon, $url, $link])
            <a href="{{ $url }}" class="admin-home-metric" @if ($index === 0 && $count) data-attention @endif>
                <i class="fa {{ $icon }}" aria-hidden="true"></i>
                <span>{{ $label }}</span>
                <strong>{{ number_format($count) }}</strong>
                <small>{{ $link }} <span aria-hidden="true">→</span></small>
            </a>
        @endforeach
    </section>

    <div class="admin-home-grid">
        <section class="admin-home-panel" aria-labelledby="admin-approvals-title">
            <div class="admin-home-panel-heading">
                <div><h2 id="admin-approvals-title">Approval queue</h2><p>Newest account requests</p></div>
                <a href="{{ route('app.view') }}" class="btn btn-outline-primary btn-sm">View queue</a>
            </div>
            @forelse ($approvalQueue as $account)
                <div class="admin-home-request">
                    <span class="admin-home-request-icon"><i class="fa fa-user" aria-hidden="true"></i></span>
                    <div><strong>{{ $account->name }}</strong><small>{{ $account->deptid ?: 'Department unassigned' }}</small></div>
                    @if($account->created_at)<time datetime="{{ \Carbon\Carbon::parse($account->created_at)->toAtomString() }}">{{ \Carbon\Carbon::parse($account->created_at)->format('d M Y') }}</time>@endif
                </div>
            @empty
                <p class="admin-home-empty"><i class="fa fa-check-circle" aria-hidden="true"></i> No accounts awaiting approval.</p>
            @endforelse
        </section>

        <section class="admin-home-panel" aria-labelledby="admin-activity-title">
            <div class="admin-home-panel-heading">
                <div><h2 id="admin-activity-title">Account activity</h2><p>Based on the last recorded sign-in or visit</p></div>
            </div>
            <dl class="admin-home-activity">
                @foreach ($activity as [$label, $count, $tone])
                    <div data-activity="{{ $tone }}">
                        <dt>{{ $label }}</dt><dd>{{ number_format($count) }}</dd>
                        <progress value="{{ $count }}" max="{{ max(1, $totalUsersCount) }}" aria-label="{{ $label }}"></progress>
                    </div>
                @endforeach
            </dl>
        </section>
    </div>

    <div class="admin-home-grid">
        <section class="admin-home-panel" aria-labelledby="admin-departments-title">
            <div class="admin-home-panel-heading">
                <div><h2 id="admin-departments-title">Department coverage</h2><p>Employee headcount and approved accounts</p></div>
                <a href="{{ url('/admin/viewDepartments') }}" class="btn btn-outline-primary btn-sm">Departments</a>
            </div>
            @if ($departmentRows->isNotEmpty())
                <div class="admin-home-table" tabindex="0" role="region" aria-label="Department coverage table">
                    <table>
                        <thead><tr><th scope="col">Department</th><th scope="col">Employees</th><th scope="col">Approved users</th></tr></thead>
                        <tbody>
                            @foreach ($departmentRows as $row)
                                <tr>
                                    <th scope="row">{{ $row['name'] }}</th>
                                    @foreach (['employees', 'users'] as $column)
                                        <td><strong>{{ number_format($row[$column]) }}</strong><progress max="{{ $departmentScale }}" value="{{ $row[$column] }}" aria-hidden="true"></progress></td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="admin-home-empty">No departments are configured.</p>
            @endif
        </section>

        <section class="admin-home-panel" aria-labelledby="admin-settings-title">
            <div class="admin-home-panel-heading"><div><h2 id="admin-settings-title">Administration tools</h2></div></div>
            <div class="admin-home-shortcuts">
                @foreach ($shortcuts as [$label, $description, $icon, $url])
                    <a href="{{ $url }}">
                        <i class="fa {{ $icon }}" aria-hidden="true"></i>
                        <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span>
                        <i class="fa fa-chevron-right" aria-hidden="true"></i>
                    </a>
                @endforeach
            </div>
        </section>
    </div>

</div>
@endsection
