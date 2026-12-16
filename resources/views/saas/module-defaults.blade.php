@extends('saas.layout')
@section('title', 'Module defaults · CGBOD')
@section('content')
<div class="saas-page-heading"><div><span class="saas-eyebrow">PLAN SETTINGS</span><h1>Module defaults</h1><p>Choose the initial modules for each plan. Existing tenants keep their saved selection.</p></div></div>
@foreach(config('tenancy.plans') as $plan)
<section class="block block-rounded"><div class="block-content">
    <h2 class="block-title">{{ ucfirst($plan) }}</h2>
    <form method="post" action="{{ route('saas.modules.save') }}">@csrf<input type="hidden" name="plan" value="{{ $plan }}">
        @include('saas.partials.modules', ['moduleId' => 'default-' . $plan, 'selectedModules' => \App\Tenancy\TenantModules::defaults($plan), 'moduleMode' => 'custom', 'moduleEditing' => old('plan') === $plan])
        <button class="btn btn-primary mb-4" type="submit">Save {{ ucfirst($plan) }} defaults</button>
    </form>
</div></section>
@endforeach
@endsection
