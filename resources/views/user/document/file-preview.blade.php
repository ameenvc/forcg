@extends('layouts.backend')

@section('content')
<div class="content risk-module-page document-workspace">
    @include('user.document.shared.header', ['documentTitle' => $name])
    <section class="block document-detail-section">
        <p>{{ $note }}</p>
        @forelse($sections as $section)
            <section class="document-detail-html">
                <h2>{{ $section['title'] }}</h2>
                {!! $section['html'] !!}
            </section>
        @empty
            <p>No readable content could be recovered. Use Download on the document details page to open the original.</p>
        @endforelse
    </section>
</div>
@endsection
