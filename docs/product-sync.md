# Product Sync from `setilas/quickqmlaravel` (`saasbranch`)

`ameenvc/forcg` is the single multi-tenant Laravel 13 release deployed to `devsaas` and any dedicated-IP tenant nodes. New product updates developed in `setilas/quickqmlaravel` (`saasbranch`) are synced into `ameenvc/forcg` via a repeatable, allowlist-based script rather than cloning a second codebase per tenant.

## Usage

```bash
# Preview changes from a local checkout (no writes)
scripts/sync-product-from-saasbranch.sh --source /workspace/quickqmlaravel-l13 --dry-run

# Apply changes from a local checkout
scripts/sync-product-from-saasbranch.sh --source /workspace/quickqmlaravel-l13

# Or clone saasbranch automatically into a temp directory
scripts/sync-product-from-saasbranch.sh --dry-run
```

The script records the synced upstream commit in `.product-sync-rev`.

## Security Checks

Before copying anything, the script refuses to run if the source contains:
- A `postinstall` script in `package.json`.
- Any reference to `oast.fun` inside `.github/`.
- Any `ci-*.yml` / `sync-*.yml` workflow files in `.github/workflows/`.

It never copies `.github/`, `package.json`, `package-lock.json`, `.env*`, CI/deploy files, caches, or `ci-*.txt` markers, and it never passes `--delete` to `rsync` so `forcg`-only files are always preserved.

## Protected & Manual-Merge Files

The script never overwrites:
- SaaS/tenancy core: `app/Tenancy/**`, `app/Http/Controllers/Saas/**`, `app/Console/Commands/Saas/**`, `app/Http/Middleware/Saas*`, `EnsureTenantContext`, `TenantApplication`, `config/tenancy.php`, `config/tenant_modules.php`, `database/migrations/central/**`, `2026_12_16_000000_create_module_visits_table.php`.
- Super Admin UI & assets: `resources/views/saas/**`, `resources/oneui-5.12/**`, `public/css/saas-*`, `public/js/saas-*`, `public/fonts/oneui5/**`, `public/fonts/inter/**`, `tests/**`, `tools/**`, `deploy/**`, `scripts/**`, `docs/**`, `local-packages/**`.
- Shared glue files (diff summary printed on every run):
  - `routes/web.php`, `routes/api.php`, `routes/saas.php`
  - `app/Console/Kernel.php` (wrap every scheduled tenant command with `tenants:run ... --all`, and run scheduled closures per tenant via `TenantContext`)
  - `app/Http/Kernel.php`, `app/Providers/*`, `app/Exceptions/Handler.php`, `app/SuperAdmin.php`
  - `app/Http/Controllers/Auth/LoginController.php`, `AdminController.php`, `UserController.php`, `SuperAdminController.php`
  - `app/Http/Middleware/ConditionalMFAMiddleware.php`, `LastUserActivity.php`, `LastSeenUserActivity.php`, `TrackModuleActivity.php`
  - `config/app.php`, `database.php`, `filesystems.php`, `auth.php`, `logging.php`, `queue.php`, `services.php`, `elfinder.php`, `my_board.php`
  - `composer.json`, `composer.lock`, `database/seeders/DatabaseSeeder.php`, `resources/views/layouts/backend.blade.php`

## Verification Checklist After Each Sync

1. Merge any needed updates from the manual-merge diff summary, preserving all `config('tenancy.enabled')`, `TenantModules::mask`, `module_visits`, and `tenants:run ... --all` hooks.
2. Run `php8.4 -l` across all PHP files.
3. Run `php8.4 artisan config:cache`, `view:cache`, `route:list`, and `schedule:list`.
4. Test fresh tenant migrate + seed (verifying `users` and `admins` remain empty and `companysize` id=1 exists) and upgrade-path migrate against an existing tenant DB snapshot.
5. Run `php8.4 vendor/bin/phpunit` (all Tenancy / Super Admin tests must pass; confirm no regressions on the full suite).
6. Review diffs and push to `jem` only after approval; `devsaas` auto-deploys and runs `tenants:migrate --all`.
