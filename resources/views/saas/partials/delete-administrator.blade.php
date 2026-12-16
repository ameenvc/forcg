@php($deleteContext = 'delete-admin-' . $admin->id)
@php($deleteBlocked = $admin->platform_enabled && $admin->platform_role === 'owner' && $enabledOwners <= 1)
<div class="modal fade" id="deleteAdmin{{ $admin->id }}" tabindex="-1" role="dialog" aria-labelledby="deleteAdminTitle{{ $admin->id }}" aria-hidden="true" data-open-on-error="{{ $errors->any() && old('form_context') === $deleteContext ? 'true' : 'false' }}">
    <div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content">
        <form method="post" action="{{ route('saas.admins.destroy', $admin->id) }}" autocomplete="off" data-delete-confirm="{{ $admin->email }}" data-delete-field="confirm_email" data-delete-ignore-case="true" data-delete-blocked="{{ $deleteBlocked ? 'true' : 'false' }}">@csrf @method('DELETE')
            <input type="hidden" name="form_context" value="{{ $deleteContext }}">
            <div class="modal-header"><div><span class="saas-eyebrow mb-2 text-danger">PERMANENT ACTION</span><h2 class="modal-title" id="deleteAdminTitle{{ $admin->id }}">Delete administrator</h2></div><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button></div>
            <div class="modal-body">@if($errors->any() && old('form_context') === $deleteContext)@include('saas.partials.alerts')@endif
                <p>You are about to permanently delete <strong>{{ $admin->name }}</strong> ({{ $admin->email }}), who has the <strong>{{ str_replace('_', ' ', $admin->platform_role) }}</strong> role.</p>
                <ul class="pl-3">
                    <li>the administrator account is removed and can no longer sign in</li>
                    <li>any open session of this administrator is signed out</li>
                    <li>their history in the security log is kept</li>
                </ul>
                <p class="text-muted">If you only want to block access for now, set the account to Disabled instead. The email address can be used again for a new administrator.</p>
                @if($deleteBlocked)<div class="alert alert-warning">This is the last enabled owner, so it cannot be deleted. Make another owner first.</div>@endif
                <div class="form-group mb-0"><label for="delete-admin-confirm-{{ $admin->id }}">Type <strong>{{ $admin->email }}</strong> to confirm</label><input id="delete-admin-confirm-{{ $admin->id }}" class="form-control" type="text" name="confirm_email" required maxlength="190" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="{{ $admin->email }}"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button><button class="btn btn-danger" type="submit" data-delete-submit disabled><i class="si si-trash mr-1" aria-hidden="true"></i>Delete administrator</button></div>
        </form>
    </div></div>
</div>
