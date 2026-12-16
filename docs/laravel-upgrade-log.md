# Laravel upgrade log (local branch `laravel-upgrade`)

Target: Laravel 13 on PHP 8.3+. Work goes one major version at a time. Nothing on this branch is deployed.

Test runtime: Debian packages from packages.sury.org (php7.4 for the baseline, php8.1 for Laravel 8). Tests run with all `TENANCY_*` variables unset and a throwaway local `.env` that only holds a random APP_KEY and an in-memory SQLite connection.

## Baseline: Laravel 7.30.6, PHP 7.4.33 (commit f98b8a7)

- `vendor/bin/phpunit tests/Feature/Tenancy`: 196 tests, 195 passed, 1 skipped.
- Full `vendor/bin/phpunit` (Unit + Feature): 342 tests, 3 failures, 1 skipped. The 3 failures are pre-existing:
  - RiskAiOrganizationTest::testGuestsAndOrdinaryUsersCannotChangeSharedKnowledge (expects 401, gets 302)
  - RiskAiTest::testGuestsCannotRequestDrafts (expects 401, gets 302)
  - RiskAiTest::testMfaRequirementIsRetained (expects a redirect, gets 200)
- Without any APP_KEY the full suite shows 23 errors + 4 failures; those are environment-only.

## Step 1: Laravel 8.83.29 on PHP 8.1

Packages: laravel/framework 7.30.6 -> 8.83.29, laravel/ui 2.0.0 -> 3.4.6, staudenmeir/eloquent-json-relations 1.4.3 -> 1.5.4,
barryvdh/laravel-dompdf 0.8.7 -> 2.2.0 (dompdf 0.8.6 -> 2.0.8), maatwebsite/excel 3.1.48 -> 3.1.70 (phpspreadsheet 1.29.0 -> 1.30.9),
studio-42/elfinder 2.1.62 -> 2.1.70, consoletvs/charts 6.6.0 -> 6.9.0, laravel/tinker 2.8.2 -> 2.11.1,
facade/ignition ^2.17, nunomaduro/collision ^5.11, phpunit 9.6, mockery ^1.4.4. The lock now needs PHP 8.1.

Code changes (Laravel 8 upgrade guide):
- `Paginator::useBootstrap()` in AppServiceProvider, before the tenancy early return, because Laravel 8 switched default pagination markup to Tailwind.
- Maintenance middleware now extends `PreventRequestsDuringMaintenance`; `public/index.php` loads `storage/framework/maintenance.php` when present.
- `database/factories/UserFactory.php` converted to a class-based factory; `App\User` uses `HasFactory`. No test or seeder used the legacy factory.

Results: Tenancy 196 tests, 195 passed, 1 skipped. Full suite 342 tests, the same 3 pre-existing failures, 1 skipped.
Package smoke script (PDF via dompdf and mPDF, Excel export/import, Form/Html helpers, charts, elFinder classes, JSON relations, Google2FA, Azure disk, mail, pagination markup, PhpWord, Intervention Image) gives the same output on 7.30.6/PHP 7.4 and 8.83.29/PHP 8.1.

### Security advisories on the Laravel 8 step

Composer 2.11 blocks package versions with advisories. Every Laravel 8 release, every league/flysystem 1.x release, dompdf below 3.1.6, every consoletvs/charts release, Carbon 2, and guzzle/psr7 held back by the abandoned Azure Flysystem adapter are affected.
The 65 affected advisory IDs are listed one by one in `composer.json` under `config.policy.advisories.ignore-id`, each with a reason, and with `on-audit: false` so `composer audit` still reports them. These are temporary and must be empty before anything goes live. The current production lock (Laravel 7) is itself affected by more advisories.

## Step 2: Laravel 9.52.24 on PHP 8.1

Packages: laravel/framework 8.83.29 -> 9.52.24, league/flysystem 1.1.10 -> 3.36.0, barryvdh/laravel-elfinder 0.4.7 -> 0.5.5
(elfinder-flysystem-driver 0.4.3), barryvdh/laravel-dompdf 2.2.0 -> 3.1.2 (dompdf 2.0.8 -> 3.1.6, no open advisories),
matthewbdaly/laravel-azure-storage 1.6.3 -> 2.0.8, staudenmeir/eloquent-json-relations 1.5.4 -> 1.7.3, doctrine/dbal 2 -> 3.10.7,
guzzlehttp/guzzle 7.8.2 -> 7.19.0, guzzlehttp/psr7 1.9.1 -> 2.13.8, swiftmailer -> symfony/mailer 6.4,
facade/ignition -> spatie/laravel-ignition ^1.6, nunomaduro/collision ^6.4.
Removed: fideloper/proxy and fruitcake/laravel-cors (Laravel 9 ships both).
uxweb/sweet-alert: upstream stops at Laravel 8, so `local-packages/uxweb-sweet-alert` holds an unchanged copy of 2.0.5 (MIT) with wider illuminate constraints,
loaded through a Composer path repository (copied, not symlinked). (The repo's .gitignore ignores any `packages/` folder, hence the name.)

Code changes:
- TrustProxies extends Laravel's own middleware; `HEADER_X_FORWARDED_ALL` (removed in Symfony 6) is spelled out as FOR|HOST|PORT|PROTO, the same set. No trusted proxies are configured, as before.
- HTTP kernel uses `Illuminate\Http\Middleware\HandleCors` with the existing `config/cors.php`.
- `NewRiskAddedEmailHelper` catches Symfony Mailer's `TransportExceptionInterface` instead of `Swift_TransportException`; the two RiskSubmissionTest cases throw the Symfony exception.
- Backup downloads (two controllers) used Flysystem 1 `getMimetype()`/`getSize()` on the raw driver, which do not exist in Flysystem 3. They now use the disk's `readStream()`, `mimeType()` and `size()`.

Results: Tenancy 196 tests, 195 passed, 1 skipped. Full suite: same 3 pre-existing failures. Smoke script unchanged except that Symfony Mailer refuses a message with no From address (Swift Mailer sent it); it passes with MAIL_FROM_ADDRESS set. Every App/Database class loads.
Remaining advisory ignores: laravel/framework 9.x (EOL), Carbon 2, consoletvs/charts.

Notes to check by hand before go-live: dompdf 3 always uses the HTML5 parser, so PDF layouts need a visual check; elFinder file manager; Azure uploads; real SMTP send.


## Step 3: Laravel 10.50.5 on PHP 8.3

Runtime moves to PHP 8.3 here (Laravel 10 supports 8.1-8.3; the resolved lock needs 8.3, and Laravel 13 needs 8.3+). `"php": "^8.3"`.
Packages: laravel/framework 9.52.24 -> 10.50.5, laravel/ui 3.4.6 -> 4.6.3, eloquent-json-relations -> ^1.8, spatie/laravel-ignition ^2.4,
nunomaduro/collision ^7.10, mockery ^1.6, monolog 3. PHPUnit stays on 9.6 for now.

Code changes:
- `$dates` was removed in Laravel 10: 18 models now declare the same columns in `$casts` as `datetime`.
- `App\Tenancy\Application::publicPath()`: Laravel 10 `public_path()` calls `app()->publicPath()` instead of reading the `path.public` binding that TenantContext points at the tenant folder. Without a fix, `public_path()` for anything outside storage/files/uploads would have pointed at the shared public folder while a tenant is active. The method now honours the binding, which keeps the Laravel 7 behaviour. New test `TenantIsolationTest::test_every_public_path_follows_the_tenant_public_folder` passes on Laravel 7 and 10, and fails on 10 without the fix.
- `tests/CreatesApplication.php`: Laravel 10 forwards Symfony command events (`CommandStarting`) only outside unit tests. The tenancy guard that refuses company commands without a tenant listens to that event, so tests now turn the forwarding on to match production (this was the one new Tenancy failure).
- HTTP kernel `$routeMiddleware` renamed to `$middlewareAliases`.

Results: Tenancy 197 tests (one new), 196 passed, 1 skipped. Full suite 343 tests, the same 3 pre-existing failures. Smoke script and class-load check clean.
Remaining advisory ignores: laravel/framework 10.x (EOL; the JSON DoS fix is only in 12.74+/13.38+), Carbon 2, consoletvs/charts.


## Stopped before Laravel 11: what blocks it

`composer prohibits laravel/framework 11.40.0` and `13.0.0` plus the package manifests show:
- **laravelcollective/html 6.4.1**: abandoned, supports Laravel 10 at most. 66 `Form::`/`Html::` calls in 13 files. Options: move to spatie/laravel-html (supports 10-13, different API), or keep a local copy with wider constraints, the way uxweb/sweet-alert is handled.
- **consoletvs/charts 6.9.0**: supports Laravel 10 at most and has an unfixed advisory (JavaScript injection in rendered chart scripts, `<=6.9.0`). Version 8.0.0 supports only Laravel 12 and 13, and it's a rewrite for Chart.js 4 (the pages load Chart.js 2 today). 12 chart classes and 9 views use it. So Laravel 11 has no charts release at all, and moving to 8.x changes the chart code and the JS library. This needs a decision.
- **matthewbdaly/laravel-azure-storage 2.0.8**: abandoned and stuck on Flysystem 3 adapters from 2022. The replacement is azure-oss/storage-blob-laravel (Laravel 10-13). The `azure` disk is used by `BaseController` uploads and is prefixed per tenant in TenantContext.
- Routine bumps: nunomaduro/collision 8, eloquent-json-relations ^1.11 (1.15 for 13), laravel/tinker 2.10+ (3.x for 13), PHPUnit 10.5/11 with phpunit.xml migration (the `<filter><whitelist>` block is already deprecated), spatie/laravel-ignition (13 needs PHP 8.4) or drop it.
- Laravel 12/13: Carbon 3 (`diffIn*` returns signed floats; 3 call sites), maatwebsite/excel 4.x needed for 13 (22 files use Excel), laravel/ui 4.6.4.
- Laravel 13 needs PHP 8.3+. Some newest package majors (spatie/laravel-ignition 2.13, endroid/qr-code 6.4) need PHP 8.4/8.5, so PHP 8.4 is the safer runtime target.

## Step 4: Laravel 10.50.5 -> 11.57.2 (PHP 8.3)

The blockers listed above were handled within the package rules set for this upgrade (keep current behaviour):
- **consoletvs/charts**: the advisory is fixed in 6.9.1, and 6.11.0 supports Laravel 11-12. No local copy needed. Rendered chart scripts were compared for a sample chart: same data and options, only escaping and loader markup differ. Chart.js 2 is unchanged, so the pages should look the same (to be checked in a browser).
- **laravelcollective/html**: kept as a local copy in `local-packages/laravelcollective-html` (same source as 6.4.1, version 6.4.1.1, illuminate constraints widened to 10-13, PHP >=8.2). Loaded as a Composer path repository, like uxweb/sweet-alert. Composer still reports it as abandoned; the 66 Form/Html calls are unchanged.
- **Azure storage**: matthewbdaly/laravel-azure-storage replaced by azure-oss/storage-blob-laravel 2.2.1 (driver `azure-storage-blob`). `config/filesystems.php` maps the same AZURE_STORAGE_* variables (name/key, or a connection string, endpoint, container, url). TenantContext still sets `filesystems.disks.azure.prefix`. Checked against the Azurite emulator: uploads land under `tenants/<tenant>/...`, another tenant can't see them, and storeAs/get/exists/delete work. Azure is not configured on the live server today.
- Carbon 3 (3.15.2, clears the Carbon advisories): `diffInDays()` now returns a signed float. The 3 call sites take `(int) abs(...)`, which gives the Laravel 10 result (whole days, unsigned). diffForHumans output checked unchanged.
- Other packages: collision 8.5, PHPUnit 10.5 (phpunit.xml migrated with `--migrate-configuration`), spatie/laravel-ignition 2.12, maatwebsite/excel 3.1.70, eloquent-json-relations 1.13, tinker 2.11.

Migrations (separate commit 2df208c): new tenants are provisioned by running every migration, so a fresh `migrate` + `db:seed` must give the same schema as before. On MariaDB 11.8, Laravel 11 first gave 83 column differences and a failed seed, because `->change()` no longer keeps attributes that aren't restated (Laravel 10 kept them through Doctrine DBAL). Fixes: restated `->nullable()`/`->default()`, `unsignedDecimal` -> `decimal()->unsigned()`, and the DBAL-era types (DATETIME, DOUBLE, DOUBLE(8,2)) kept explicitly. The hseissues migration also lost its `DB::transaction` wrapper: DDL commits implicitly, and PHP 8 PDO then throws "There is no active transaction" (this affected every PHP 8 step). Result: Laravel 10 (with and without the edits) and Laravel 11 give identical schemas and seed data, except DBAL's `COMMENT '(DC2Type:json)'` on objectives.objective_type_id, which has no effect.

Results: Tenancy 197 tests, 196 passed, 1 skipped. Full suite 343 tests, the same 3 pre-existing failures, 1 skipped. PHPUnit 10 reports 6 deprecations for doc-comment metadata (`@dataProvider` etc.); handled with the PHPUnit upgrade later. Smoke script, class-load check, `view:cache` clean. (`route:list` stops in `getModuleNames()` without a tenant on Laravel 10 too; not new.)
Remaining advisory ignores: 35, all laravel/framework 11.x (fixed only in 12.74+/13.38+).

## Step 5: Laravel 11.57.2 -> 12.77.0 (PHP 8.3)

Packages: laravel/framework ^12.74 (12.77.0), laravel/ui 4.6.4, eloquent-json-relations 1.14.2, PHPUnit 11.5, collision 8.9, maatwebsite/excel still 3.1.70, charts 6.11.0, Carbon 3.15.2. doctrine/dbal removed: Laravel 11+ no longer uses it and the app doesn't call it.

Code changes:
- Tests: `@dataProvider` doc comments became `#[DataProvider]` attributes and the 7 provider methods are static (PHPUnit 11 requires static providers; PHPUnit 12 drops doc-comment metadata). No test logic changed.
- Checked from the Laravel 12 upgrade guide: image validation now rejects SVG by default, but every `image` rule here already lists `mimes:` without svg; the app doesn't use HasUuids; the `local` disk sets its own root, so the new storage/app/private default doesn't apply.
- Azure disk note: with azure-oss, set either AZURE_STORAGE_CONNECTION_STRING or AZURE_STORAGE_NAME/KEY(/ENDPOINT), not both; the package refuses a mix.

Results: Tenancy 197 tests, 196 passed, 1 skipped (no PHPUnit deprecations left). Full suite 343 tests, the same 3 pre-existing failures, 1 skipped. Smoke script all OK (output same as Laravel 10 except the version and the known chart-script markup). Class-load check, `view:cache`, Azurite tenant-prefix test clean. Fresh migrate + seed: same schema and data as Laravel 10 (only the DBAL json comment).
**Composer audit: no security advisories. The temporary ignore list is now empty and removed from composer.json**; Composer's default advisory blocking is back on. The only audit note left is laravelcollective/html marked abandoned (kept as a reviewed local copy; see step 4).

## Step 6: Laravel 12.77.0 -> 13.48.0 (PHP 8.3, also checked on 8.4)

Packages: laravel/framework ^13.38 (13.48.0), laravel/tinker 3.2, eloquent-json-relations 1.15. Everything else resolves unchanged: consoletvs/charts 6.11.0, maatwebsite/excel 3.1.70, spatie/laravel-ignition 2.12.1 and PHPUnit 11.5 all support Laravel 13 on PHP 8.3, so no Excel 4 or charts 8 move was needed and Excel/chart behaviour stays as it is. Carbon 3 was already handled in step 4.

Checked from the Laravel 13 upgrade guide (no code change needed):
- Cache prefix and session cookie name: both are set in config/cache.php and config/session.php, so the new hyphenated framework defaults don't apply. Existing cache keys and session cookies stay valid.
- Cache `serializable_classes`: the app caches only booleans and URL strings, no PHP objects.
- Session serialization: no `serialization` key is set, so it stays `php`; existing sessions survive the deploy.
- CSRF: `App\Http\Middleware\VerifyCsrfToken` extends the framework class, which is now a deprecated alias of `PreventRequestForgery`. Tokens are still checked; in addition, browser requests marked `Sec-Fetch-Site: same-origin` are accepted without a token (Laravel's new default). Cross-site requests still need a valid token.
- Domain route precedence: the SaaS admin domain routes are already registered first.
- No upsert, joined delete with ORDER BY/LIMIT, Js::from or bootstrap-3 pagination view references.

Results (PHP 8.3): Tenancy 197 tests, 196 passed, 1 skipped. Full suite 343 tests, the same 3 pre-existing failures, 1 skipped. Smoke script identical to step 5 apart from the version. Class-load check, `view:cache`, Azurite tenant-prefix test clean. Fresh migrate + seed: same schema and data as Laravel 10 (only the DBAL json comment). Chart script output same as step 4.
Results (PHP 8.4.28, box only): `composer check-platform-reqs` passes; Tenancy and full suite give the same results; smoke and class-load identical (XLSX one byte smaller from zip compression).
Composer audit: no security advisories, no ignore list. Abandoned: laravelcollective/html (local copy, see step 4).

## Before go-live (manual checks)

Nothing in this branch has been pushed or deployed. The live server still runs f98b8a7 on PHP 7.4.33.
- Server runtime: a new PHP 8.3 or 8.4 image/containers with the same extensions (bcmath, gd, intl, mbstring, pdo_mysql, zip, xml, curl), built and tested away from the live containers first.
- Database: take backups, then run `php artisan migrate --pretend` for each tenant. There are no new migrations, so this should show nothing to run. Then provision one throwaway tenant on MySQL 8.0 and compare its schema with an existing tenant.
- In a browser: chart pages (Chart.js 2, same options; loader script changed), Form-heavy pages, sweet-alert messages, PDF exports (dompdf 3 / mPDF) for layout, Excel import/export, elFinder file manager, MFA (Google2FA) login, password reset mail.
- Mail: Symfony Mailer needs MAIL_FROM_ADDRESS set; send a real SMTP test.
- Azure: if Azure storage is turned on later, test uploads with real credentials (set either the connection string or name/key, not both). Azure isn't configured on the server today.
- Sessions: users stay signed in (session serialization stays php; cookie name unchanged), but clear compiled caches on deploy (`optimize:clear`, `view:cache`).
- The 3 pre-existing RiskAi test failures (401 vs 302, MFA redirect) exist on Laravel 7 too and are unrelated to the upgrade.
