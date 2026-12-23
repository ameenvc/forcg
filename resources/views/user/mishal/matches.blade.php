@extends('layouts.backend')

@section('content')
<div class="content">
    <section class="card">
        <div class="card-body">
            <a href="{{ route('mishal.index') }}">Back to Michael</a>
            <h1 class="h4 mt-3">Matching records</h1>
            <p>{{ $results['answer'] }}</p>
            @if($results['sources'])
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr><th scope="col">Record</th><th scope="col">Status</th><th scope="col">Owner</th><th scope="col">Date</th></tr>
                        </thead>
                        <tbody>
                            @foreach($results['sources'] as $record)
                                <tr>
                                    <td><a href="{{ $record['url'] }}">{{ $record['reference'] }} · {{ $record['title'] }}</a></td>
                                    <td>{{ $record['status'] }}</td>
                                    <td>{{ $record['owner'] ?? '—' }}</td>
                                    <td>{{ isset($record['due']) ? 'Due '.$record['due'] : ($record['date'] ?? '—') }}@if(!empty($record['days_overdue'])) · {{ $record['days_overdue'] }} days overdue @endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $results['pagination']->links() }}
            @endif
        </div>
    </section>
</div>
@endsection
