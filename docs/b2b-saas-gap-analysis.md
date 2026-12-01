# CGBOD B2B SaaS control gap analysis

Reviewed 1 December 2026 against repository `ameenvc/forcg`, commit `6c8d464`. This is a code and design review, not verification of the deployed server, DNS, cloud accounts, backups or database privileges. No production changes are made by this report.

## Assessment

The application has a useful SaaS foundation: separate tenant databases and storage contexts, subdomain resolution, node assignment, owner setup/password reset operations, Cloudflare automation, platform roles, production platform MFA and a 26-choice module catalog. It is not yet a complete B2B subscription and application-fleet management system. The highest priorities are a supported runtime, recoverable provisioning, verifiable backups, complete entitlements and controlled release/hosting management.

There are 25 legacy switches plus ESG Scoring. Audit schedule logs is a dependent switch, so the number of independently sellable products may be smaller than 26. Define the commercial catalog before pricing every switch independently.

## Verified implementation and boundaries

| Area | Current evidence | Boundary / gap |
| --- | --- | --- |
| Tenant isolation | `TenantContext`, `InitializeTenancy`, `TenantWorker`: database, storage, session and cache switching; context cleanup; node locality guards | This does not prove database grants, operating-system/container isolation, remote storage policies or production network separation. |
| Module controls | Catalog, per-tenant snapshots, per-plan defaults, all/none, dependency validation, HTTP checks, menu/dashboard filtering, task/job gating | Not a subscription ledger; no effective dates, contract overrides, numeric quotas or automatic commercial reconciliation. Legacy null selections preserve local flags. |
| Onboarding | Node-specific operations; database migration/seed or trusted baseline; hashed owner password; setup result | No application artifact installation, web-server configuration, automatic TLS verification or multi-step readiness gate. A crash can leave an operation running without a recovery lease. |
| Hosting | Configured regional node catalog and tenant assignment | No full shared/dedicated/customer-owned deployment workflow, node capacity/health inventory or safe relocation. |
| DNS | Cloudflare settings, target configuration, queued application and results | DNS success does not establish DNS propagation, valid TLS, app health or successful tenant login. |
| Tenant lifecycle | Pending/provisioning/failed/active/suspended states | No explicit trial, cancellation schedule, terminated/archive state, export window, retention hold or deletion workflow. |
| Platform access | Owner/operator/support/billing/read-only roles, MFA/recovery, security-version revocation, events | Tenant permissions remain legacy; password resets do not explicitly revoke all tenant sessions. Support currently has owner-password reset permission. |
| Maintenance | Explicit tenant migration/run commands | No fleet release inventory, staged rollouts, compatibility matrix or measured recovery workflow. |
| Billing | Starter/Professional/Enterprise labels | No provider checkout, contracts, recurring invoice ledger, usage billing, signed event handling or renewal/grace reconciliation. |
| Runtime | Composer still requires Laravel 7; prior test runtime PHP 7.4 | Upgrade to a supported framework/PHP combination with dependency and business-workflow regression evidence. |
| UI | Responsive tenant/admin/security tables, settings and module controls | No consolidated tenant-detail page for contract, deployment, health, usage, backups and support history. |

## Required B2B control model

Keep these concepts distinct:

- Customer/legal account: contract party, billing contacts, tax details, renewal owner, support SLA and commercial terms.
- Workspace/tenant: organization boundary, business administrators, branches/sites, application configuration and data residency. One customer may eventually have multiple workspaces; do not force this hierarchy until the business needs it.
- Subscription/contract: dated commercial agreement, purchased package, add-ons, negotiated limits, billing schedule and exceptions.
- Deployment: shared, dedicated or customer-owned installation; region/node; app artifact version; schema version; endpoint and readiness.
- Entitlements: the effective capabilities and limits that the application enforces. Roles govern which people can exercise those capabilities.

Access should require an available workspace, a current entitlement and the user's relevant permission/scope. Purchasing a module must not grant every employee access. A failed payment must not delete business records.

## Priority gaps and acceptance criteria

| Priority | Required work | Concrete completion criterion |
| --- | --- | --- |
| P0 | Supported runtime and dependency baseline | Reproducible supported lockfile/runtime; reviewed advisories; all 25-module critical workflows pass in staging. |
| P0 | Recoverable onboarding | Kill a worker after database creation; reconcile its lease/checkpoints and resume without deleting data or duplicating the owner. |
| P0 | Separate readiness states | DB ready, application deployed, DNS verified, HTTPS valid and smoke test passed are tracked independently; customer access is announced only after the required gates pass. |
| P0 | Backup and restore | Restore one tenant's database/files and required configuration to a clean target; verify record/file integrity and measured recovery time. Include the central registry and protected keys in disaster recovery. |
| P0 | Production isolation and least privilege | Demonstrate tenant A cannot read B through HTTP, export, files, jobs, search or direct runtime credentials; separate provisioner privilege and review central-registry access from regional nodes. |
| P1 | Versioned entitlements | Every tenant has an explicit reviewed selection; purchased modules/add-ons, dates, limits and exceptions resolve consistently on every node. |
| P1 | B2B account and contract records | Store legal/billing/technical contacts, contract dates, purchase-order requirements, SLA and agreed region/hosting model; changes are audited. |
| P1 | Fleet deployment and hosting options | Register each deployment's mode, region, artifact/schema versions and health; prove shared, dedicated and customer-owned installation workflows separately. |
| P1 | Tenant lifecycle/offboarding | Schedule cancellation, preserve access according to contract, export data, apply retention/holds and separately approve final deletion. Suspension and cancellation have different meanings. |
| P1 | Monitoring and operation visibility | Detect dead workers, stale operations, scheduler failure, TLS expiry, backup failure and storage exhaustion; expose actionable results with correlation IDs. |
| P1 | Subscription and billing ledger | Signed/idempotent provider events, invoices, renewal/proration/grace rules and reconciliation; support negotiated B2B annual/PO terms where offered. |
| P1 | Organization permissions | Document and test roles, action permissions, branch/department scope, external auditor/vendor access and approval separation for each module. |
| P1 | Limits and capacity protection | Enforce contracted seats/storage and bounded uploads/imports/API/background work; show usage and overage/grace behavior before hard limits apply. |
| P1 | Safer support and owner recovery | Prefer expiring owner invitation/reset links; log support reason/access; revoke tenant sessions where required; time-limit any impersonation. |
| P1 | Controlled releases | Canary one tenant/node, validate app/schema compatibility, roll out in batches and recover safely; track actual deployment versions. |
| P2 | Enterprise integration | Add SSO, SCIM, custom domains, scoped APIs/webhooks and sandbox environments against actual customer contracts. |
| P2 | Customer success/reporting | Track activation, licensed-versus-used modules, renewal dates, support history and service health without exposing unnecessary business/medical content. |

P0 means before relying on the service for important customer data. P1 means required for repeatable B2B onboarding and commercial operation. P2 should follow demonstrated customer demand, rather than delaying the core controls.

## Module management in depth

For every module, record: stable key, owner, description, package/add-on, dependencies, supported app/schema versions, routes/actions, jobs, scheduled tasks, attachment locations, import/export endpoints and permissions. Review dependencies in business workflows, not only the current Audit schedule logs dependency. For example, audit findings may refer to corrective actions; determine whether the customer needs both modules or a deliberately limited handoff.

Entitlements need effective dates, trial/add-on expiry, contract-specific overrides with reason/author, numeric limits where applicable and a version/history. Keep billing rules separate from release feature flags and emergency operational switches. Show a before/after preview when applying a package to an existing customer. Preserve the current useful rule that editing global plan defaults does not silently change existing tenants.

Legacy null selections are not proof of a purchased package. Inventory those tenants, compare local flags with contracts and explicitly migrate them after review. Initially every plan defaults to all modules, so the present labels do not establish commercial packaging.

Complete the endpoint/job inventory. Unknown business actions currently require all modules, which limits bypasses but can block legitimate work for restricted tenants. Mixed `storage/issue_files` attachments require four modules together; add typed file ownership so a customer licensed for Incident reporting alone can access its own incident attachments. Test module-specific authorization before introducing any exception.

Define disabling modes: no new records, read-only historical access, and fully disabled access may have different contractual meanings. Current switches block access and retain data. Decide what happens to pending approvals, reminders, integrations and queued jobs at an entitlement change. Jobs are currently released every five minutes while their module is disabled; use a durable pause/reconciliation policy that does not consume finite retry budgets indefinitely.

## Hosting and deployment architecture

Use a central platform to manage metadata, contracts, entitlement versions, deployments and operations. Application nodes run CGBOD and its business data in the assigned region. Retain a shared codebase and reproducible deployment artifacts; avoid customer-specific source forks where configuration can solve the requirement.

Shared hosting: isolate databases/storage, set fair resource limits, monitor per-tenant workload and define when a busy customer must move to a dedicated deployment.

Dedicated hosting: automate infrastructure/application install, runtime identity, database, storage, TLS, worker/scheduler, backup and monitoring. Dedicated infrastructure still needs coordinated version upgrades and a support ownership agreement.

Customer-owned hosting: specify who owns OS/database patching, email, certificates, backups, uptime and incident response. Prefer an authenticated outbound connector or narrowly scoped management channel. Do not distribute unrestricted central-registry or master database credentials. Define signed entitlement updates, expiry/grace and revocation. Fully disconnected installations need an explicit offline licensing model; immediate central revocation cannot be promised when disconnected.

Current provisioning runs the code already installed on a regional node. It does not clone or deploy `ameenvc/test-aicg`. Build a reviewed release artifact from an approved repository revision, record its checksum/version, deploy it and validate compatibility before activating a tenant. Inspect build scripts and dependencies before executing them. Runtime deployment should not blindly execute an arbitrary repository branch.

Cross-region/customer-owned operation also needs a data-flow map: central metadata, queues, failed-job payloads, logs, telemetry, email and backups may cross a border even if the tenant database remains regional. Node assignment alone is not evidence of complete residency compliance.

## Lifecycle, billing and identity

Separate contract state (trial/active/past due/cancelled), access state (active/read-only/suspended), provisioning state and deployment health. An outage must not look like a cancelled subscription. Cancellation should support an effective date, reason, final billing, export window, retention period and legal hold. Actual data deletion must be a separate audited operation, including backups according to policy.

Implement automated subscriptions around the selected provider, with verified signatures, replay protection, event deduplication, durable retries and periodic reconciliation. Store contract/invoice facts locally rather than trusting the last webhook. Define currencies/taxes, monthly/annual terms, seats/add-ons, upgrades/downgrades, proration, refunds, grace and whether customers can continue historical read access after termination. Some B2B contracts will require purchase orders and net payment terms even if card subscriptions are the default.

Prefer customer-owner invitations/password reset links over distributing a reusable default password. Distinguish platform administrators from tenant administrators and business approvers. Review the current support-role reset permission. If support impersonation is introduced, require a reason, explicit authorization where appropriate, expiry, a visible indicator, audit events and restrictions on sensitive/security actions.

Development MFA remains optional as requested. Production platform MFA is enforced in code; verify production environment/cache configuration and tenant MFA policy during rollout. Add tenant session revocation and API token lifecycle controls as those interfaces are introduced.

## Recommended superadmin navigation

- Customers and tenants: directory and one tenant-detail page with Overview, Modules, Users/limits, Subscription, Hosting, Operations, Backups, Security and Activity.
- Products and plans: module catalog/dependencies, versioned packages, add-ons, limits and approved overrides.
- Infrastructure: nodes, deployment modes, regions, capacity, certificates, app/schema versions and release batches.
- Operations: progress/checkpoints, failed/stale actions, controlled retries, monitoring and incident records.
- Finance: subscriptions, contracts, invoices, payments, credits and renewals.
- Security and support: platform roles, audit events, access sessions, support authorizations and organization policies.

The landing page should prioritize failed onboarding, unavailable customers, failed backups, near-capacity deployments and pending renewals rather than only total tenant counts. Keep organization health/commercial metadata separate from sensitive CGBOD record contents.

## Delivery order and release gates

1. A: supported runtime, isolation/privilege verification and production security rollout. Continue the existing Phase A workstream; module switches alone do not close it.
2. B: operation checkpoints/leases, readiness gates, owner onboarding and safe lifecycle transitions. Prove interrupted setup recovery.
3. C: backups/restores, health, alerts, audit retention and operational runbooks. Prove recovery on a clean target.
4. D: versioned entitlements, limits, customer/contracts and automated subscriptions. Prove duplicate/reordered/failed payment events cannot produce incorrect access or duplicate charges.
5. E: shared/dedicated/customer-owned deployment workflows, release inventory, regional data flows and migration procedures. Prove each offered topology independently.
6. F: targeted SSO/SCIM, integrations and enterprise extras once the customer requirements are known.

Inventory all modules throughout A–E. For each module, test permitted and denied direct requests, exports, attachment downloads, jobs and scheduled tasks, plus cross-tenant isolation and the main business workflow. Existing targeted tests are valuable evidence for covered behavior; they do not establish complete end-to-end readiness for all modules or a production restore.

Inputs still needed for provider-dependent implementation: payment provider/merchant country, cloud host and regions, expected tenant/user/storage volumes, package/pricing matrix, seat definition, availability and recovery targets, retention/export policy, contractual hosting responsibilities and enterprise identity demand. Credentials should be configured securely outside chat.

## Source pointers

- `config/tenant_modules.php`, `app/Tenancy/TenantModules.php`: module catalog and enforcement policy.
- `app/Tenancy/TenantOperations.php`, `TenantProvisioner.php`: current provisioning/password/DNS operation scope.
- `app/Tenancy/Hosting.php`, `TenantContext.php`, `TenantWorker.php`: node assignment and runtime context boundaries.
- `app/Http/Controllers/Saas/TenantController.php`, `routes/saas.php`: exposed lifecycle and platform controls.
- `app/Tenancy/PlatformAccess.php`: platform permissions.
- `docs/tenant-modules.md`, `docs/platform-security.md`, `docs/saas-framework-upgrade.md`, `docs/saas-program.md`: current constraints and existing A–F program.
