# Framework upgrade workstream — Phase A open item

The current lockfile still contains Laravel v7.30.6. This implementation has not changed that version or claimed a supported production runtime. A Composer constraint edit alone would not be an upgrade.

A live advisory baseline was attempted using Composer without running scripts or plugins, with a read-only project mount and TLS validation. The advisory service was blocked by the workspace's outbound proxy (403). The scheduled/manual dependency audit workflow can run in GitHub Actions; its remote result must be checked before marking this item complete. No advisory suppressions or TLS-verification bypasses were introduced.

## Locked framework integrations to resolve

These constraints are extracted from the actual lockfile. They are compatibility blockers in their locked versions, not proof that a maintained replacement/version is unavailable.

| Package | Locked version | Framework constraints |
| --- | --- | --- |
| barryvdh/laravel-dompdf | v0.8.7 | illuminate/support: `^5.5|^6|^7|^8` |
| barryvdh/laravel-elfinder | v0.4.7 | illuminate/support: `^5.5|^6|^7|^8` |
| consoletvs/charts | 6.6.0 | illuminate/console: `^5.0|^6.0|^7.0|^8.0|^9.0|^10.0`; illuminate/support: `^5.0|^6.0|^7.0|^8.0|^9.0|^10.0` |
| fideloper/proxy | 4.4.2 | illuminate/contracts: `^5.0|^6.0|^7.0|^8.0|^9.0` |
| fruitcake/laravel-cors | v1.0.6 | illuminate/contracts: `^5.5|^6.0|^7.0|^8.0`; illuminate/support: `^5.5|^6.0|^7.0|^8.0` |
| laravel/tinker | v2.8.2 | illuminate/console: `^6.0|^7.0|^8.0|^9.0|^10.0`; illuminate/contracts: `^6.0|^7.0|^8.0|^9.0|^10.0`; illuminate/support: `^6.0|^7.0|^8.0|^9.0|^10.0` |
| laravel/ui | v2.0.0 | illuminate/console: `^7.0`; illuminate/filesystem: `^7.0`; illuminate/support: `^7.0` |
| laravelcollective/html | v6.4.1 | illuminate/http: `^6.0|^7.0|^8.0|^9.0|^10.0`; illuminate/routing: `^6.0|^7.0|^8.0|^9.0|^10.0`; illuminate/session: `^6.0|^7.0|^8.0|^9.0|^10.0`; illuminate/support: `^6.0|^7.0|^8.0|^9.0|^10.0`; illuminate/view: `^6.0|^7.0|^8.0|^9.0|^10.0` |
| maatwebsite/excel | 3.1.48 | illuminate/support: `5.8.*|^6.0|^7.0|^8.0|^9.0|^10.0` |
| pragmarx/google2fa-laravel | v3.0.1 | laravel/framework: `^6.0|^7.0|^8.0|^9.0|^10.0|^11.0|^12.0|^13.0` |
| staudenmeir/eloquent-json-relations | v1.4.3 | illuminate/database: `^7.0` |
| uxweb/sweet-alert | 2.0.5 | illuminate/session: `~5.0|^6.0|^7.0|^8.0`; illuminate/support: `~5.0|^6.0|^7.0|^8.0` |

## Upgrade procedure

1. Choose a vendor-supported Laravel release and supported PHP version based on current support dates; document the intended support window.
2. Build a separate runtime/dependency sandbox, with fresh isolated databases and fixture files. Keep production keys and customer data out of it.
3. Update or replace incompatible bridge packages above. Review PDF/chart/export/file-manager APIs and the legacy HTML form helper usage; preserving a package name is less important than preserving correct behavior.
4. Adjust framework bootstrapping, middleware/proxies/CORS, route binding namespaces, authentication providers, sessions, mail and queue behavior. The early tenancy bootstrap must still execute before company providers query data.
5. Run the SaaS/security suites on the target runtime, plus representative company login/MFA, role authorization, uploads/file serving, PDF generation, Excel import/export, business reports, tenant seed/provisioning and real-MySQL migration tests. Current PHP 7.4 test results do not establish compatibility with a supported runtime.
6. Run current dependency advisories and static checks, inspect abandoned dependencies, then generate the new lockfile without ignored platform requirements or disabled security blocking.
7. Upgrade staging and a canary tenant, test rollback/recovery, measure errors and only then plan the production rollout. Record runtime and schema versions per node.

## Acceptance

A supported runtime/framework pair with a committed reproducible lockfile, an investigated advisory result, verified regression scope, a deployment/recovery plan, and measured staging/canary evidence. Until these exist, Phase A stays in progress even though the platform-access controls are implemented.
