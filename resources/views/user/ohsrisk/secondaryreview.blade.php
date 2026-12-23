@extends('layouts.backend')

@section('content')
    @include('user.ohsrisk.decision', ['periodic' => true])
@endsection
