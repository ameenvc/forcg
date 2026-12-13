@php($deleteContext = 'delete-tenant-' . $tenant->id)
@php($deleteBlocked = $tenant->provisioned_at && !in_array($tenant->status, ['suspended', 'failed', 'cancelled'], true))
<div class="modal fade" id="deleteTenant{{ $tenant->id }}" tabindex="-1" role="dialog" aria-labelledby="deleteTenantTitle{{ $tenant->id }}" aria-hidden="true" data-open-on-error="{{ $errors->any() && old('form_context') === $deleteContext ? 'true' : 'false' }}">
    <div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content">
        <form method="post" action="{{ route('saas.tenants.destroy', $tenant->id) }}" autocomplete="off" data-delete-confirm="{{ $tenant->slug }}" data-delete-blocked="{{ $deleteBlocked ? 'true' : 'false' }}">@csrf @method('DELETE')
            <input type="hidden" name="form_context" value="{{ $deleteContext }}">
            <div class="modal-header"><div><span class="saas-eyebrow mb-2 text-danger">PERMANENT ACTION</span><h2 class="modal-title" id="deleteTenantTitle{{ $tenant->id }}">Delete tenant</h2></div><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button></div>
            <div class="modal-body">@if($errors->any() && old('form_context') === $deleteContext)@include('saas.partials.alerts')@endif
                <p>You are about to permanently delete <strong>{{ $tenant->name }}</strong> ({{ parse_url($tenant->url(), PHP_URL_HOST) }}).</p>
                <p class="mb-2">This will remove:</p>
                <ul class="pl-3">
                    <li>the workspace database, after a compressed backup is saved on the server (private folder, not web accessible)</li>
                    <li>the tenant registration, setup history, readiness checks and any queued actions</li>
                    <li>the Cloudflare DNS record created for this tenant by this app, if one exists (no other DNS records are touched)</li>
                </ul>
                <p class="text-muted">Uploaded workspace files are moved next to the backup, not erased. The slug <code>{{ $tenant->slug }}</code> becomes available to register again. The tenant's users can no longer sign in.</p>
                @if($deleteBlocked)<div class="alert alert-warning">This workspace is {{ $tenant->status }}. Suspend it first (Edit tenant, then Workspace access, then Suspended). The server refuses to delete a provisioned workspace that is not suspended.</div>@endif
                <div class="form-group mb-0"><label for="delete-confirm-{{ $tenant->id }}">Type <strong>{{ $tenant->slug }}</strong> to confirm</label><input id="delete-confirm-{{ $tenant->id }}" class="form-control" type="text" name="confirm_slug" required maxlength="100" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="{{ $tenant->slug }}"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button><button class="btn btn-danger" type="submit" data-delete-submit disabled><i class="si si-trash mr-1" aria-hidden="true"></i>Delete tenant</button></div>
        </form>
    </div></div>
</div>
