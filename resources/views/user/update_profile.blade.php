@extends('layouts.backend')
@section('content')
    @include('common.update_profile');
    <link rel="stylesheet" href="{{ asset('css/profile-settings.css') }}?v={{ filemtime(public_path('css/profile-settings.css')) }}">
    <div class="content profile-settings-page">
        @include('profile.shared.permissions')
    </div>
    <script>
        $('i.fa-cubes').closest('button').hide();
    </script>
@endsection
