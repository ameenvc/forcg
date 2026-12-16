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
