@extends('layouts.backend')

@section('content')
    @include('user.enviaspects.decision', ['stage' => 'periodic'])
@endsection
