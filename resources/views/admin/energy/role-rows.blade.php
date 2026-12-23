<tr class="energyperformance-module module-wrap" style="background-color:#ededed">
    <td colspan="4" data-permission-group><strong>Energy Management</strong></td>
</tr>
@if($energyRolesReady)
    @foreach(\App\Services\EnergyPermissions::all() as $key => $description)
        <tr class="energyperformance-module module-wrap">
            <td class="permission-number">{{ ++$permissionNumber }}</td>
            <td>{{ $description }}</td>
            <td>{{ [
                'energy-all-pages' => 'Open the workspace and work with assigned records. Included when any other Energy permission is granted.',
                'energy-organization' => 'Access energy records across the organization. Workflow actions still require the relevant permission.',
                'energy-edit' => 'Set up energy performance indicators (EnPIs), create baselines, and enter monitoring readings within the user’s scope.',
                'energy-review' => 'Review assigned baseline submissions and verify assigned monitoring readings.',
                'energy-approve' => 'Approve assigned baselines after review. The approver must be independent of the submitter and reviewer.',
                'energy-analysis' => 'View energy performance charts and export results from records the user can access.',
                'energy-integrations' => 'Manage gateway credentials within the user’s scope and open the integration guide.',
                'energy-archive' => 'Move accessible EnPIs to the archive and retain their history.',
            ][$key] ?? $description }}</td>
            <td>
                <div class="custom-control custom-switch custom-control-success">
                    <input class="custom-control-input" type="checkbox" id="authority-{{ $key }}"
                        form="energy-role-form" name="grants[]" value="{{ $key }}"
                        @if(in_array($key, (array) old('grants', $energyRoleGrants), true)) checked @endif>
                    <label class="custom-control-label" for="authority-{{ $key }}"><span class="sr-only">{{ $description }}</span></label>
                </div>
            </td>
        </tr>
    @endforeach
    <tr class="energyperformance-module module-wrap">
        <td></td>
        <td><label for="energy-role-reason">Reason for changing Energy permissions</label></td>
        <td><input class="form-control" id="energy-role-reason" name="reason" form="energy-role-form"
            value="{{ old('reason') }}" maxlength="2000" required></td>
        <td><button class="btn btn-primary btn-sm" type="submit" form="energy-role-form">Update Energy</button></td>
    </tr>
@else
    <tr class="energyperformance-module module-wrap">
        <td colspan="4">Energy roles become available after the Energy Management migration runs.</td>
    </tr>
@endif
