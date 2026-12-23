@extends('layouts.backend')
@section('content')
<link rel="stylesheet" href="{{ asset('css/admin-home.css') }}?v={{ filemtime(public_path('css/admin-home.css')) }}">
<div class="content risk-module-page admin-home">
    <header class="admin-home-header">
        <div><p class="admin-home-eyebrow">Enterprise risk</p><h1>Archived risks</h1></div>
        <a class="btn btn-outline-primary" href="{{ route('risk.index') }}">Back to risk register</a>
    </header>
    @if(session('msg'))<p class="alert alert-success" role="status">{{ session('msg') }}</p>@endif
    <section class="admin-home-panel">
        <div class="table-responsive">
            <table class="table table-vcenter mb-0">
                <thead><tr><th scope="col">Risk ID</th><th scope="col">Risk name</th><th scope="col">Archived on</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                    @forelse($risks as $risk)
                        <tr>
                            <td>{{ $risk->grp_id }}</td><td>{{ $risk->riskname }}</td>
                            <td>{{ optional($risk->deleted_at)->format('d M Y') }}</td>
                            <td><form method="post" action="{{ route('risk.restore-archived', $risk->Rid) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-primary">Restore</button>
                            </form></td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No archived risks.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($risks->hasPages())<div class="mt-3">{{ $risks->links() }}</div>@endif
    </section>
</div>
@endsection
