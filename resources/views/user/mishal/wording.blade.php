@extends('layouts.backend')

@section('content')
<div class="content">
    <a href="{{ route('mishal.index') }}">Back to Michael</a>
    <h1 class="h3 mt-3">Suggest wording for Michael</h1>
    @if(session('wording_status'))
        <p class="alert alert-success" role="status">{{ session('wording_status') }}</p>
    @endif
    @if($errors->any())
        <ul class="alert alert-danger pl-4" role="alert">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif
    <div class="card">
        <div class="card-body">
            <p>Use a reusable phrase without names, record numbers, or confidential details. An administrator reviews suggestions before Michael uses them.</p>
            @if($destinations)
                <form method="post" action="{{ route('mishal.wording.suggest') }}">
                    @csrf
                    <div class="form-group">
                        <label for="wording-phrase">Phrase or question</label>
                        <input class="form-control" id="wording-phrase" name="phrase" required maxlength="150" value="{{ old('phrase') }}">
                    </div>
                    <div class="form-group">
                        <label for="wording-destination">Module or register</label>
                        <select class="form-control" id="wording-destination" name="destination" required>
                            <option value="">Choose a destination</option>
                            @foreach($destinations as $key => $entry)
                                <option value="{{ $key }}" {{ old('destination') === $key ? 'selected' : '' }}>{{ $entry['label'] }}{{ $entry['kind'] === 'feed' ? ' · work feed' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="wording-operation">What should Michael do?</label>
                        <select class="form-control" id="wording-operation" name="operation" required>
                            @foreach($operations as $key => $label)
                                <option value="{{ $key }}" {{ old('operation') === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn btn-primary" type="submit">Submit suggestion</button>
                </form>
            @else
                <p>No eligible registers are available for your account.</p>
            @endif
        </div>
    </div>
    @if($suggestions !== null)
        <section class="card" aria-labelledby="wording-review-title">
            <div class="card-body">
                <h2 id="wording-review-title" class="h4">Review suggestions</h2>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr><th>Phrase</th><th>Destination</th><th>Lookup</th><th>Status</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            @forelse($suggestions as $item)
                                <tr>
                                    <td>{{ $item->phrase }}</td>
                                    <td>{{ $destinations[$item->destination]['label'] ?? 'Unavailable' }}</td>
                                    <td>{{ $operations[$item->operation] ?? 'Unavailable' }}</td>
                                    <td>{{ ucfirst($item->status) }}</td>
                                    <td>
                                        @if($item->status === 'pending' || $item->status === 'approved')
                                            <form method="post" action="{{ route('mishal.wording.decide', $item->id) }}" class="d-flex flex-wrap">
                                                @csrf
                                                @if($item->status === 'pending')
                                                    @if(isset($destinations[$item->destination]))
                                                        <button class="btn btn-sm btn-primary mr-2" name="status" value="approved">Approve</button>
                                                    @endif
                                                    <button class="btn btn-sm btn-outline-secondary" name="status" value="rejected">Reject</button>
                                                @else
                                                    <button class="btn btn-sm btn-outline-secondary" name="status" value="revoked">Revoke</button>
                                                @endif
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5">No suggestions yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $suggestions->links() }}
            </div>
        </section>
    @endif
</div>
@endsection
