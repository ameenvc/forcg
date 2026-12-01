# Tenant setup recovery and queued cancellation

This increment adds durable setup checkpoints, database ownership markers, node processor locking, interrupted-operation reconciliation and cancellation of unclaimed actions. It does not automate unsafe legacy schema repair, server installation, HTTPS readiness or tenant contract cancellation.

## Deployment

Stop/drain every old `tenants:process-operations` process and direct provisioning command before migration/deployment. Old workers do not participate in the new lock protocol. Back up the central registry, then run:

```sh
php artisan config:clear
php artisan migrate --database=saas_central --path=database/migrations/central --force
php artisan view:clear
php artisan queue:restart
```

Deploy the same version on all regional nodes. Restart the operation processors after migration. Deploying this code is separate from the code tests; no production deployment is performed here.

Each MySQL-backed node obtains a server advisory lock keyed by registry database and node ID. A second processor or reconciler fails while a live processor owns that lock. Normal completion, database connection death or process death releases it. SQLite local/test installations use a host file lock and must not be treated as a distributed deployment. Keep the central database connection stable; repeated connection loss requires operational investigation. No unsupported automatic migration to a different runtime/concurrency model is implied.

## Processing and reconciliation

`php artisan tenants:process-operations` first acquires the node lock, reconciles abandoned local operations and then processes queued actions. To reconcile without executing queued work:

```sh
php artisan tenants:process-operations --reconcile-only
```

A lock is the liveness check; elapsed time alone never marks a still-running migration abandoned. `heartbeat_at` means last recorded progress at a stage boundary, not a periodic process-health heartbeat. Long stages may legitimately retain the same timestamp.

Abandoned operations become `interrupted` and their password hashes are erased. A provisioning action whose activation transaction already committed is reconciled as succeeded. Unprovisioned local tenants left in `provisioning` by a dead direct CLI command become failed after the node lock can be acquired. Remote-node operations are not reconciled by the current node.

## Recovery gates

Setup records its database name, node and a random ownership token. A private `_cgbod_setup` table in the new database must match that token and tenant ID before recovery writes anything. Existing customer databases are never automatically adopted, dropped or recreated.

| Saved stage | Recovery behavior |
| --- | --- |
| No stage | Start only if the target database does not exist. |
| `database_creating` | Manual review: creation/marker persistence may be incomplete. |
| `database_created` | Verify ownership and absence of business tables, then initialize schema. |
| `schema_initializing` | Manual review: do not replay potentially partial migrations or seeds. |
| `schema_ready` | Verify ownership and transactional owner tables; create owner accounts. |
| `owner_initializing` | Resume the owner transaction only for empty account tables or the exact approved owner identity; reject unrelated accounts. |
| `owner_ready` | Require both expected owner accounts, refresh their password, then activate. |
| `complete` | Setup already committed; never repeat provisioning. |

Owner writes and seeded platform-account cleanup require InnoDB tables and run together in a tenant transaction. The registry's activation and provisioned event commit in a central transaction. Only safe stage transitions are resumed; the code does not claim cross-database atomicity.

After reconciliation, use Details → Set up workspace with a new owner password, or `tenants:provision slug` on the assigned node. Failed actions do not retain the original hash. Password/DNS retries are new explicit actions; password resets are transactional and DNS synchronization uses the existing reconciliation rules. Existing signed-in tenant sessions may remain active after a password reset.

Trusted custom SQL baseline recovery requires operator review rather than guessing which file/version was originally used. Legacy interrupted setups without ownership markers also need review. Do not change registry checkpoints manually to skip an uncertain stage. Snapshot the preserved database and inspect it before choosing a validated migration/repair/adoption procedure.

## Cancel queued actions

Tenant Details → Operations offers Cancel queued action to administrators with that action's existing permission. The update succeeds only while the action is still `queued`, scopes the operation to its tenant, clears password material and records an audit event. Claimed/running actions cannot be cancelled from the dashboard. Cancelling DNS updates its queued DNS result. Cancellation preserves the tenant and its data; it is not subscription cancellation or offboarding.

## Validation scope

Validation passed: 74 SaaS tests (442 assertions), 8 MariaDB integration tests (33 assertions), and Chromium checks for queued cancellation plus five responsive widths. The SaaS feature suite covers permission checks, tenant scoping, credential clearing, interrupted-operation handling and queued cancellation. Opt-in `tests/Integration/TenantRecoveryTest.php` uses a disposable MariaDB server and synthetic transactional schemas. It SIGKILLs a real child processor immediately after database/marker creation, verifies live-worker lock exclusion, reconciles and resumes without database recreation or duplicate owners. Other cases cover partial schemas, unexpected tables/accounts, owner recovery, foreign databases and marker mismatch.

These tests verify recovery mechanics. They do not establish that the entire legacy migration/seed baseline or all 25 modules are production-ready. Point-in-time [public readiness checks](tenant-readiness.md) are now available. Supported runtime upgrades, full workflow validation, periodic node/worker monitoring, backup/restore evidence and application deployment remain separate workstreams.
