@once
@include('shared.home.assets')
@php $homeNavigation=app(\App\Services\HomeNavigation::class); @endphp
<script id="home-module-context" type="application/json">{!! json_encode(['scope'=>$homeNavigation->preferenceScope(),'modules'=>$homeNavigation->catalog()],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
@endonce
