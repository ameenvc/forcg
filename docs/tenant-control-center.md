# Tenant control center

Open Tenant directory and select an organization name or Details. `/tenants/{id}` provides an overview, module/access editor, hosting/DNS results, operation history, owner setup/password actions, subscription/backup availability notes and tenant-scoped lifecycle activity.

The page reads central registry metadata only; it does not connect to customer databases or collect business records. Operation queries explicitly exclude password hashes. The existing platform permissions, step-up checks, operation queue and validation protect changes. Read-only accounts can review the page; billing and operator controls follow their existing permissions. DNS settings/results that require `dns.read` retain that permission. Independent pagination keeps activity and operations bounded.

Subscriptions, quotas, backups, deployment automation, tenant-user session revocation and continuous monitoring remain upcoming. Point-in-time public readiness checks are implemented; see [readiness configuration](tenant-readiness.md). Unavailable capabilities are labeled accordingly; no successful payment, verified backup, valid certificate or healthy application is inferred from tenant status. Setup stages and queued cancellation are now visible; interrupted operations use the assigned node's guarded recovery flow. Uncertain schema stages still need operator review. Legacy module selections retain the documented compatibility behavior.

The initial control-center page introduced no migration. The subsequent operation-recovery controls require `2026_12_01_000000_add_operation_recovery.php`; follow [the recovery rollout instructions](tenant-operation-recovery.md). Deploy all central migrations, clear Blade caches and deploy versioned CSS/JS assets. No live deployment is performed by this implementation.

Validation: 69 SaaS tests / 421 assertions, including tenant-scoped history, credential exclusion, read-only access and workspace updates. Browser checks cover the directory entry, module save and responsive layout.
