<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Tenancy\Tenant;
use App\Tenancy\TenantManager;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TenantController extends Controller
{
    public function index(Request $request)
    {
        $search = substr((string) $request->query('search', ''), 0, 100);
        $tenants = Tenant::when($search, function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')->orWhere('slug', 'like', '%' . $search . '%');
            });
        })->orderByDesc('id')->paginate(20);
        $counts = ['total' => Tenant::count(), 'active' => Tenant::where('status', 'active')->count(),
            'pending' => Tenant::whereIn('status', ['pending', 'provisioning', 'failed'])->count(),
            'suspended' => Tenant::where('status', 'suspended')->count()];
        $events = \Illuminate\Support\Facades\DB::connection(config('tenancy.central_connection'))
            ->table('saas_events')->join('saas_tenants', 'saas_tenants.id', '=', 'saas_events.tenant_id')
            ->leftJoin('super_admins', 'super_admins.id', '=', 'saas_events.actor_id')
            ->select('saas_events.*', 'saas_tenants.slug', 'super_admins.name as actor_name', 'super_admins.email as actor_email')
            ->orderByDesc('saas_events.id')->limit(10)->get();
        self::labelActors($events);
        $latestOperations = \Illuminate\Support\Facades\DB::connection(config('tenancy.central_connection'))
            ->table('saas_operations')->selectRaw('MAX(id)')->whereIn('tenant_id', $tenants->pluck('id'))->groupBy('tenant_id');
        $operations = \Illuminate\Support\Facades\DB::connection(config('tenancy.central_connection'))
            ->table('saas_operations')->select('id', 'tenant_id', 'type', 'status', 'created_at')
            ->whereIn('id', $latestOperations)->get()->keyBy('tenant_id');
        $dnsRecords = \Illuminate\Support\Facades\DB::connection(config('tenancy.central_connection'))
            ->table('saas_dns_records')->whereIn('tenant_id', $tenants->pluck('id'))->get()->keyBy('tenant_id');
        $readinessChecks = \Illuminate\Support\Facades\DB::connection(config('tenancy.central_connection'))->table('saas_readiness_checks')
            ->whereIn('tenant_id', $tenants->pluck('id'))->get()->keyBy('tenant_id');
        $dnsAutomation = app(\App\Tenancy\CloudflareDns::class)->automationOverview();
        $hostingNodes = \App\Tenancy\Hosting::nodes();
        $setupOperations = \App\Tenancy\TenantSetupProgress::latestProvisionOperations($tenants->pluck('id'));
        $setupWatch = $tenants->contains(function ($tenant) use ($setupOperations) {
            return \App\Tenancy\TenantSetupProgress::describe($tenant, $setupOperations[$tenant->id] ?? null)['watch'];
        });
        return view('saas.tenants', compact('tenants', 'search', 'counts', 'events', 'hostingNodes', 'operations', 'dnsRecords', 'readinessChecks', 'dnsAutomation', 'setupOperations', 'setupWatch'));
    }

    /**
     * Setup progress for the directory/detail poll. Returns only id, status, stage and progress.
     */
    public function setupStatus(Request $request)
    {
        $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', explode(',', substr((string) $request->query('ids', ''), 0, 400))), function ($id) {
            return $id > 0;
        }))), 0, 50);
        $rows = [];
        foreach (Tenant::whereIn('id', $ids)->get(['id', 'status', 'provisioned_at', 'provisioning_step']) as $tenant) {
            $setup = \App\Tenancy\TenantSetupProgress::describe($tenant, \App\Tenancy\TenantSetupProgress::latestProvisionOperation($tenant->id));
            $rows[] = ['id' => (int) $tenant->id, 'status' => $tenant->status, 'stage' => $setup['stage'], 'progress' => $setup['progress']];
        }
        return response()->json(['tenants' => $rows])->header('Cache-Control', 'no-store, private');
    }

    public function show($id)
    {
        $tenant = Tenant::findOrFail($id);
        $central = \Illuminate\Support\Facades\DB::connection(config('tenancy.central_connection'));
        // Never load operation credentials into a view, including password hashes.
        $operations = $central->table('saas_operations')->where('tenant_id', $tenant->id)
            ->select('id', 'type', 'status', 'step', 'heartbeat_at', 'hosting_node', 'created_at', 'started_at', 'finished_at')
            ->orderByDesc('id')->paginate(10, ['*'], 'operations_page');
        $events = $central->table('saas_events')->where('saas_events.tenant_id', $tenant->id)
            ->leftJoin('super_admins', 'super_admins.id', '=', 'saas_events.actor_id')
            ->select('saas_events.id', 'saas_events.event', 'saas_events.actor_id', 'saas_events.created_at',
                'super_admins.name as actor_name', 'super_admins.email as actor_email')
            ->orderByDesc('saas_events.id')->paginate(15, ['*'], 'activity_page');
        self::labelActors($events);
        $dnsRecord = $central->table('saas_dns_records')->where('tenant_id', $tenant->id)
            ->select('status', 'hostname', 'type', 'content', 'proxied', 'message', 'checked_at')->first();
        $busy = $central->table('saas_operations')->where('tenant_id', $tenant->id)->whereIn('status', ['queued', 'running'])->exists();
        $readinessCheck = $central->table('saas_readiness_checks')->where('tenant_id', $tenant->id)->first();
        $counts = ['total' => Tenant::count()];
        $usage = \App\Tenancy\TenantUsage::summary($tenant);
        $setupOperation = \App\Tenancy\TenantSetupProgress::latestProvisionOperation($tenant->id);
        $setupWatch = \App\Tenancy\TenantSetupProgress::describe($tenant, $setupOperation)['watch'];
        return view('saas.tenant-detail', compact('tenant', 'operations', 'events', 'dnsRecord', 'busy', 'counts', 'readinessCheck', 'usage', 'setupOperation', 'setupWatch'));
    }

    public function store(Request $request, TenantManager $manager)
    {
        $data = $request->validate([
            'modules_mode' => ['sometimes', Rule::in(['plan', 'custom'])],
            'modules' => 'sometimes|array',
            'modules.*' => ['string', 'distinct', Rule::in(\App\Tenancy\TenantModules::keys())],
            'password' => 'sometimes|required|string|min:12|max:128|confirmed',
            'name' => 'required|string|max:150',
            'slug' => ['required', 'regex:/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/D', Rule::notIn(app(TenantManager::class)->reservedSlugs()), Rule::unique('saas_central.saas_tenants', 'slug')],
            'plan' => ['required', Rule::in(config('tenancy.plans'))],
            'hosting_node' => ['sometimes', 'required', 'string', Rule::in(array_keys(\App\Tenancy\Hosting::nodes()))],
            'owner_email' => 'required|email|max:190',
            'trial_ends_at' => 'nullable|date',
        ]);
        $dnsAutomation = app(\App\Tenancy\CloudflareDns::class)->automationOverview();
        $node = $data['hosting_node'] ?? config('tenancy.node_id');
        if ($dnsAutomation['automatic'] && empty($dnsAutomation['nodes'][$node]['ready'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['hosting_node' => 'Configure the Cloudflare DNS target for this hosting location before registration.']);
        }
        if (($data['modules_mode'] ?? 'plan') === 'custom') { abort_unless(auth('superadmin')->user()->canPlatform('tenants.modules'), 403); }
        \Illuminate\Support\Facades\DB::connection(config('tenancy.central_connection'))->transaction(function () use ($manager, $data) {
            $tenant = $manager->register($data);
            if (isset($data['password'])) {
                app(\App\Tenancy\TenantOperations::class)->enqueue($tenant, 'provision', $data['password']);
            }
        });
        return redirect()->route('saas.tenants.index')->with('status', isset($data['password'])
            ? 'Tenant registered. Automatic setup is queued on its hosting server. Refresh to check progress.'
            : 'Tenant registered. Set the owner password using Set up in the tenant directory.');
    }

    public function operation(Request $request, $id)
    {
        $tenant = Tenant::findOrFail($id);
        $data = $request->validate([
            'type' => ['required', Rule::in(['provision', 'reset_password', 'sync_dns', 'check_readiness'])],
            'password' => 'nullable|required_unless:type,sync_dns,check_readiness|string|min:12|max:128|confirmed',
        ]);
        $permission = ['provision' => 'tenants.provision', 'reset_password' => 'tenants.password', 'sync_dns' => 'dns.apply', 'check_readiness' => 'tenants.check'][$data['type']];
        abort_unless(auth('superadmin')->user()->canPlatform($permission), 403);
        app(\App\Tenancy\TenantOperations::class)->enqueue($tenant, $data['type'], $data['password'] ?? null);
        return back()->with('status', 'Action queued on the assigned hosting server. Refresh to check progress.');
    }

    public function cancelOperation(Request $request, $id, $operationId)
    {
        $tenant = Tenant::findOrFail($id);
        $operation = \Illuminate\Support\Facades\DB::connection(config('tenancy.central_connection'))
            ->table('saas_operations')->where('tenant_id', $tenant->id)->where('id', $operationId)->first(['id', 'type']);
        abort_unless($operation, 404);
        $permissions = ['provision' => 'tenants.provision', 'reset_password' => 'tenants.password', 'sync_dns' => 'dns.apply', 'check_readiness' => 'tenants.check'];
        abort_unless(isset($permissions[$operation->type]) && auth('superadmin')->user()->canPlatform($permissions[$operation->type]), 403);
        app(\App\Tenancy\TenantOperations::class)->cancel($tenant, $operation->id);
        return back()->with('status', 'Queued operation cancelled. Workspace data was preserved.');
    }

    public function update(Request $request, $id, TenantManager $manager)
    {
        $tenant = Tenant::findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'plan' => ['required', Rule::in(config('tenancy.plans'))],
            'modules_mode' => ['sometimes', Rule::in(['plan', 'custom'])],
            'modules' => 'sometimes|array',
            'modules.*' => ['string', 'distinct', Rule::in(\App\Tenancy\TenantModules::keys())],
            'status' => ['sometimes', Rule::in(['active', 'suspended'])],
            'trial_ends_at' => 'nullable|date',
        ]);
        $admin = auth('superadmin')->user();
        if (isset($data['modules_mode'])) { abort_unless($admin->canPlatform('tenants.modules'), 403); }
        abort_unless($admin->canPlatform('tenants.update') || $admin->canPlatform('tenants.plan') || $admin->canPlatform('tenants.suspend'), 403);
        if ($request->exists('trial_ends_at')) {
            $data['trial_ends_at'] = TenantManager::trialDate($data['trial_ends_at'] ?? null);
            // The trial end date belongs to the plan, so changing it needs the plan permission.
            if ($data['trial_ends_at'] !== $tenant->trialEndsAt()) { abort_unless($admin->canPlatform('tenants.plan'), 403); }
        }
        foreach (['name' => 'tenants.update', 'plan' => 'tenants.plan', 'status' => 'tenants.suspend'] as $field => $permission) {
            if (isset($data[$field]) && $data[$field] !== $tenant->$field) { abort_unless($admin->canPlatform($permission), 403); }
        }
        if (array_key_exists('status', $data)) {
            abort_unless($tenant->provisioned_at, 422, 'Provision the tenant database before activation.');
        }
        $manager->update($tenant, $data);
        return back()->with('status', 'Tenant updated.');
    }

    public function destroy(Request $request, $id, \App\Tenancy\TenantRemoval $removal)
    {
        $tenant = Tenant::findOrFail($id);
        abort_unless(auth('superadmin')->user()->canPlatform('tenants.delete'), 403);
        $data = $request->validate(['confirm_slug' => 'required|string|max:100']);
        $result = $removal->remove($tenant, $data['confirm_slug']);
        $message = 'Tenant ' . $result['tenant'] . ' was deleted.'
            . ($result['backup'] ? ' Database backup: ' . $result['backup'] . '.' : ' No database existed, so no backup was needed.')
            . ($result['files'] ? ' Uploaded files were moved to ' . $result['files'] . '.' : '')
            . ($result['dns']['status'] === 'removed' ? ' Its Cloudflare DNS record was removed.' : '');
        if ($result['warnings']) { $message .= ' Warning: ' . implode(' ', $result['warnings']); }
        return redirect()->route('saas.tenants.index')->with('status', $message);
    }

    /**
     * Attach a display label for who triggered each saas_events row.
     * Background events without an actor are labelled "System"; an actor whose
     * super-admin account no longer exists is labelled "Deleted admin".
     */
    private static function labelActors($events)
    {
        foreach ($events as $event) {
            if ($event->actor_id === null) {
                $event->actor_label = 'System';
            } elseif (trim((string) $event->actor_name) !== '') {
                $event->actor_label = trim((string) $event->actor_name);
            } elseif (trim((string) $event->actor_email) !== '') {
                $event->actor_label = trim((string) $event->actor_email);
            } else {
                $event->actor_label = 'Deleted admin';
            }
        }
    }
}
