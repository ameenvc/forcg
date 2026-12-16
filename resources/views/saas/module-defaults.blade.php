@extends('saas.layout')
@section('title', 'Module defaults · CGBOD')
@section('content')
@php
    $plans = config('tenancy.plans');
    $catalog = \App\Tenancy\TenantModules::catalog();
    $planSelections = [];
    foreach ($plans as $plan) {
        $selection = old('plan') === $plan ? old('modules', []) : \App\Tenancy\TenantModules::defaults($plan);
        $planSelections[$plan] = is_array($selection) ? $selection : [];
    }
@endphp
{{-- One form per plan. The checkboxes and Save button in that plan's column join it through the form attribute. --}}
@foreach($plans as $plan)
<form id="plan-defaults-{{ $plan }}" method="post" action="{{ route('saas.modules.save') }}" hidden>@csrf<input type="hidden" name="plan" value="{{ $plan }}"></form>
@endforeach
<section class="block block-rounded saas-module-matrix" data-plan-matrix>
    <div class="block-header block-header-default saas-module-matrix-head"><h2 class="block-title"><i class="si si-grid me-2 text-primary" aria-hidden="true"></i>Plan module matrix</h2><div class="block-options"><span class="saas-audit-note">Ticking a module also ticks the modules it requires</span></div></div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 saas-module-matrix-table">
            <colgroup><col class="saas-module-matrix-col-name"><col span="{{ count($plans) }}" class="saas-module-matrix-col-plan"><col class="saas-module-matrix-col-fill"></colgroup>
            <thead>
                <tr>
                    <th scope="col" class="saas-module-matrix-name">Module <span class="saas-module-matrix-total">{{ count($catalog) }} modules</span></th>
                    @foreach($plans as $plan)
                    <th scope="col" class="saas-module-matrix-plan">
                        <span class="saas-module-matrix-plan-name">{{ ucfirst($plan) }}</span>
                        <span class="saas-module-matrix-count" data-plan-count="{{ $plan }}" aria-live="polite">{{ count(array_intersect(array_keys($catalog), $planSelections[$plan])) }}/{{ count($catalog) }}</span>
                        <button class="btn btn-sm btn-primary saas-module-matrix-save" type="submit" form="plan-defaults-{{ $plan }}" aria-label="Save {{ ucfirst($plan) }} defaults">Save</button>
                    </th>
                    @endforeach
                    <th class="saas-module-matrix-fill" aria-hidden="true"></th>
                </tr>
            </thead>
            <tbody>
            @foreach($catalog as $moduleKey => $module)
                @php
                    $requires = array_map(function ($parent) use ($catalog) { return $catalog[$parent]['label'] ?? $parent; }, $module['requires'] ?? []);
                @endphp
                <tr>
                    <th scope="row" class="saas-module-matrix-name">{{ $module['label'] }}@if($requires)<small class="saas-module-matrix-requires">Requires {{ implode(', ', $requires) }}</small>@endif</th>
                    @foreach($plans as $plan)
                    <td class="saas-module-matrix-cell">
                        <label class="saas-module-matrix-check">
                            <input class="form-check-input" type="checkbox" form="plan-defaults-{{ $plan }}" name="modules[]" value="{{ $moduleKey }}" data-plan="{{ $plan }}" data-requires="{{ implode(',', $module['requires'] ?? []) }}" aria-label="{{ $module['label'] }} in {{ ucfirst($plan) }}" {{ in_array($moduleKey, $planSelections[$plan], true) ? 'checked' : '' }}>
                        </label>
                    </td>
                    @endforeach
                    <td class="saas-module-matrix-fill"></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
@section('hero')
<div class="saas-page-heading"><div><span class="saas-eyebrow">PLAN SETTINGS</span><h1>Module defaults</h1><p>Choose the initial modules for each plan. Existing tenants keep their saved selection.</p></div></div>
@endsection
