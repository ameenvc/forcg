# Tenant module controls

The tenant registration and Edit dialogs include Workspace modules: individual switches, Enable all, Disable all, and Use plan defaults. The catalog includes all 25 legacy switches and ESG Scoring (26 choices). Audit schedule logs requires Audit management. Platform owners and operators can change tenant selections; only owners can change Module defaults in the sidebar. Existing company permissions remain additional checks.

Run the central migration before serving this release:

```sh
php artisan config:clear
php artisan migrate --database=saas_central --path=database/migrations/central --force
php artisan view:clear
php artisan queue:restart
```

Deploy the same code and catalog to every regional application node. Clear/rebuild configuration caches on each node as appropriate for its environment.

New registrations save a snapshot of the selected plan's defaults. Initially all plans allow all modules; configure actual commercial packaging on Module defaults. Saving defaults or changing a tenant's plan does not silently change existing selections. Use plan defaults in Edit explicitly replaces the selection. An empty selection disables every optional module; login, profile and core administration remain available. Disabling preserves database records and files. Legacy tenants with a null selection retain their local module flags until a central selection is saved.

HTTP middleware checks module access before controllers, including shared admin helpers and tenant downloads. Menus, company dashboards and My Board use the central selection. Scheduled tasks skip disabled modules. Queued jobs carry their module requirements and are checked again before deserialization; disabled jobs are released for 300 seconds. Configure retry budgets for long pauses; finite retry limits may fail a job when it eventually resumes. Already-running requests/jobs are not cancelled.

The legacy `storage/issue_files` folder mixes audit, corrective, incident and emergency attachments. Downloads conservatively require all four modules until attachments have typed ownership. Full database backups and unmapped business actions/jobs require all modules. This prevents a new route or an ambiguous export from bypassing a restricted selection, but an unmapped feature may need a catalog mapping before a restricted tenant can use it.

When adding business endpoints, map the controller/shared method in `config/tenant_modules.php`, or set the route action's `tenant_modules` array. Add scheduled command mappings under `tasks`. Add background job class mappings under `jobs` (replace class namespace backslashes with underscores); core exceptions must be explicit. Queues created within a mapped module route/task inherit those requirements. Future jobs accessing multiple modules must declare that full set. Add access tests when extending the catalog.

Development MFA: use `APP_ENV=local` or `testing`, with `TENANCY_REQUIRE_MFA=false` (the default outside production), then clear/rebuild the configuration cache. Platform and company MFA prompts are skipped; passwords and role checks remain. `APP_ENV=production` always requires platform MFA even if the flag is false, and retains the company's configured MFA policy. Existing MFA secrets are preserved. Never use a development environment setting on a production server.
