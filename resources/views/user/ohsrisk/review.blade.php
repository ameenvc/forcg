@extends('layouts.backend')

@section('content')
    @include('user.ohsrisk.decision', ['periodic' => false])
@endsection
