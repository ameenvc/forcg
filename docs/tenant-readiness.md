# Tenant readiness checks

Tenant Details → Readiness separates DNS resolution, public HTTPS and the tenant application's core health. The directory shows a separate readiness label. `active` remains the access policy; completing database setup no longer implies that the public workspace is ready.

## Deploy and configure

Apply all central migrations, including `2026_12_01_010000_create_saas_readiness_checks.php`, before serving the updated platform. Deploy the probe endpoint and readiness code to every participating application node. Clear/rebuild configuration and Blade caches as appropriate; restart operation processors. Follow the operation-recovery deployment procedure for draining old processors. This implementation does not perform production deployment or install certificates.

On each hosting node, configure `TENANCY_READINESS_KEY` to a private random value of at least 32 characters. The assigned processor and that node's application instances must share this value. Generate it through the deployment's secret-management process; do not reuse APP_KEY, passwords or DNS credentials. Use a different readiness key on each node. The central dashboard reads reports from the registry and does not need remote-node keys. Keep node clocks synchronized and use consistent timestamp configuration. After key rotation, deployment or server configuration changes, rerun checks.

`TENANCY_READINESS_AUTOMATIC=true` runs checks after successful provisioning and explicit DNS synchronization. Readiness failure does not roll back a successfully created database or a successful DNS change; the separate readiness result explains the blocker. Initial DNS propagation may require a later retry.

Owners, operators and support staff can queue Check readiness without entering an owner password. Existing MFA/step-up and action throttling still apply. Read-only and billing roles cannot queue checks. The assigned node must run `tenants:process-operations` to collect results. Queued checks can be cancelled; interrupted checks use the existing reconciliation mechanism.

For an explicit batch:

```sh
php artisan tenants:check-readiness --tenant=example
# Or select all active, provisioned tenants on this node:
php artisan tenants:check-readiness --all
php artisan tenants:process-operations
```

The batch command only queues checks and skips tenants with work already queued/running. It does not execute HTTP probes inline. A recurring fleet-monitoring schedule and alerts are not installed by this change.

## Meaning of each result

| Check | Passing evidence | Limits |
| --- | --- | --- |
| DNS | The configured tenant hostname resolves to public addresses from its assigned node; CNAME chains are bounded | Not proof of worldwide propagation or every resolver's view. |
| Public HTTPS | A connection to one resolved public address completes with normal certificate-chain/hostname verification | With a reverse proxy/CDN, this checks the public edge connection, not a separate origin TLS configuration. It does not monitor future expiry. |
| Application | A fresh signed response matches tenant, hostname, node and challenge; the tenant DB is reachable; the registered owner exists, is approved and has matching credentials in users/admins; core company settings exist | Does not attempt a user login or verify every module, import/export, worker, scheduler or business workflow. |

The HTTPS request uses the configured tenant hostname, port 443 and a fixed `/_cgbod/ready` path. Development HTTP-only sites will not pass public HTTPS. No dashboard-supplied target URL, custom port, self-signed bypass or redirect is accepted. Private-only deployments need a separately designed private-network monitoring channel.

All three checks must pass for the current provisioned, access-enabled tenant to show Ready. Results expire after 15 minutes by default. Host, assigned node, database assignment, owner, provisioning timestamp or access changes invalidate the recorded identity. The dashboard labels expired/changed results Stale and preserves their component details for review. Cancelling/interruption cannot leave a queued check marked ready. Readiness never silently changes tenant access or deletes data.

## Probe and network boundaries

`GET /_cgbod/ready` is stateless and outside the browser/session middleware group. Requests use an HMAC signature, random challenge and timestamp with a 60-second acceptance window. Responses are signed over their exact body and are private/no-store. Invalid/missing authorization returns no diagnostic data. A failed core check returns a generic signed unavailable result; it never includes DB errors, passwords, owner emails or connection details. The route works independently of optional module selection and is rate-limited.

DNS answers are filtered before any HTTP request; private, loopback, link-local, metadata, shared-address and known reserved/documentation ranges are rejected. Mixed public/private answer sets fail. A cURL-only transport pins the chosen address while retaining hostname certificate verification, disables proxies and redirects, restricts protocols to HTTPS, uses fresh connections and limits connection/total time. A bounded sink aborts bodies beyond 4 KB. An oversized application response fails the application check while retaining the verified HTTPS result. The platform stores only fixed diagnostic messages and summary fields, never signatures, signing keys or response bodies.

OS DNS timeout/retry behavior still applies. The check exercises one selected public address, not every load-balancer path. No live uptime SLA, all-module certification or comprehensive isolation assurance is inferred from a passing result.

## Verification

Feature tests cover valid signed results, missing keys, unsafe/mixed DNS, invalid certificates/transport errors, redirects, wrong tenant/node, stale challenges, oversized/invalid bodies, age/configuration changes, queue/cancel/reconcile behavior, permissions, automatic checks and stateless probe behavior.

`tests/Integration/ReadinessTlsTest.php` is opt-in and uses a disposable internal Docker network and local test certificates. It verifies actual cURL address pinning and certificate trust/hostname checks, proxy bypass, redirect refusal and bounded responses. Test CA trust is mounted only in disposable client containers. Production trust settings are not changed. The browser flow uses signed synthetic results to verify queuing, cancellation, reporting and responsive layout; no live customer health result is claimed.

Validation record for this increment: 117 SaaS feature/transport tests (649 assertions), 8 MariaDB recovery regression tests (33 assertions), and 6 real TLS fixture cases (11 assertions) passed. Chromium checks covered queue/cancel/requeue, signed synthetic results, and five viewport widths without horizontal overflow. Production DNS, certificates and tenant health still require checks after deployment.
