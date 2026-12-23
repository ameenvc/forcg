@extends('layouts.backend')
@section('content')
<div class="content mishal-workspace"><header class="mishal-page-header"><div><small>INTEGRATED MANAGEMENT</small><h1>Michael workspace</h1></div><a href="{{ url('/user/my-board') }}">← My work</a></header>@include('shared.mishal.widget',['mishalEmbedded'=>true])</div>
@endsection
