@php
$authCompany=$client_logos??(\Illuminate\Support\Facades\Schema::hasTable('client_details')?\App\ClientDetail::first():null);
$authLogo=$authCompany->client_logo??'';
@endphp
<div class="auth-company">
@if($authLogo&&basename($authLogo)===$authLogo&&is_file(public_path('storage/clientlogos/'.$authLogo)))<span class="auth-company-mark"><img src="{{ asset('storage/clientlogos/'.rawurlencode($authLogo)) }}" alt=""></span>@endif
<span class="auth-company-name">{{ $authCompany->company_name??config('app.name') }}</span>
</div>
