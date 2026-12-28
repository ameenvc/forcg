@php
    $moduleDefaults = [];
    foreach (config('tenancy.plans') as $modulePlan) { $moduleDefaults[$modulePlan] = \App\Tenancy\TenantModules::defaults($modulePlan); }
    $moduleSelection = $moduleEditing ? old('modules', []) : $selectedModules;
    $moduleSelection = is_array($moduleSelection) ? $moduleSelection : [];
@endphp
<details class="mt-4 mb-3" data-module-picker{{ !empty($moduleOpen) ? ' open' : '' }} data-defaults="{{ json_encode($moduleDefaults) }}">
    <summary class="fw-semibold py-2">Workspace modules <span data-module-count aria-live="polite"></span></summary>
    <p class="text-muted mt-2">Choose the features available to this organization. Disabling a module preserves its data.</p>
    <input type="hidden" name="modules_mode" value="{{ $moduleEditing ? old('modules_mode', $moduleMode) : $moduleMode }}">
    <div class="d-flex flex-wrap mb-3" style="gap:8px"><button type="button" class="btn btn-light" data-modules-action="all">Enable all</button><button type="button" class="btn btn-light" data-modules-action="none">Disable all</button><button type="button" class="btn btn-alt-primary" data-modules-action="plan">Use plan defaults</button></div>
    <div class="saas-module-columns"><div class="saas-module-grid">
    @php($moduleCatalog = \App\Tenancy\TenantModules::catalogAlphabetical())
    @foreach($moduleCatalog as $moduleKey => $module)
        <label class="saas-module-option" for="module-{{ $moduleId }}-{{ $moduleKey }}" style="{{ \App\Tenancy\TenantModules::columnPlacement($loop->index, count($moduleCatalog)) }}"><input class="form-check-input" type="checkbox" id="module-{{ $moduleId }}-{{ $moduleKey }}" name="modules[]" value="{{ $moduleKey }}" data-requires="{{ implode(',', $module['requires'] ?? []) }}" {{ in_array($moduleKey, $moduleSelection, true) ? 'checked' : '' }}><span>{{ $module['label'] }}</span></label>
    @endforeach
    </div></div>
    <small class="d-block text-muted mt-3">Plan defaults apply only when selected. Changing a plan alone preserves the existing module selection.</small>
</details>
