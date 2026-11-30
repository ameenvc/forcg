# Platform security — Phase A first implementation

This release adds mandatory platform MFA, role permissions, step-up checks, administrator management, session-version invalidation, security events, and an optional separate provisioning database identity. It does **not** complete the framework upgrade, production privilege changes, penetration testing, or infrastructure recovery work. See [the program tracker](saas-program.md).

## Upgrade safely

Deploy this code to the platform and regional application nodes, preferably during a maintenance window. Back up the central registry and the application encryption key first. Run the central migrations once, before serving the new routes:

```bash
php artisan config:clear
php artisan migrate --database=saas_central --path=database/migrations/central --force
php artisan config:cache
php artisan view:clear
php artisan queue:restart
```

`APP_ENV=production` always requires platform MFA, even if `TENANCY_REQUIRE_MFA=false`. Development/testing skips MFA by default; set `TENANCY_REQUIRE_MFA=true` to test enrollment and challenges. Clear/rebuild cached configuration after changing environment settings. Company MFA middleware also skips prompts outside production when this flag is false, while retaining existing secrets and production company policies. There is no dashboard bypass. Existing administrator rows retain owner privileges, reflecting their previous full access. Review and reduce those roles after deployment. New administrator records default to read-only, while the installer explicitly creates an owner.

Existing sessions without a security-version stamp must sign in again. Every authenticated request checks account enablement and the session security version. Role/access changes increment that version and invalidate previous sessions on their next request. This mechanism protects platform accounts; tenant-user session revocation remains a separate future task.

Verify HTTPS, secure cookies, trusted-proxy settings and server time synchronization on the real deployment. TOTP depends on accurate clocks. Treat application keys and session storage as secrets. Changing the encryption key without a controlled re-encryption plan will break MFA and Cloudflare token decryption.

## MFA and recovery

After password authentication, the administrator must enroll in or verify MFA before viewing tenants, changing settings, or using administrator APIs. First-time enrollment provides a manually entered authenticator key. Use a time-based, six-digit account in an authenticator app. The pending key expires after ten minutes, is encrypted in the server session, and is stored encrypted in the administrator record only after a valid code.

Eight recovery codes are shown once. Store them outside the application in a password manager. Only hashes are retained. Each recovery code is consumed atomically and can be used once. TOTP verification tracks the last accepted counter so a code cannot be replayed in another session. Verification attempts are throttled per platform account, with separate rate-limit buckets for password login and other actions, and codes are not flashed into old form input. Setup/recovery responses use `Cache-Control: no-store`.

Sensitive mutations require MFA verified within the last five minutes. If it is stale, verify again and resubmit the action. The application does not retain or automatically replay a password, token, or mutation while waiting for step-up. A just-used authenticator code cannot be reused; wait for the next code or use an unused recovery code.

If the authenticator and recovery codes are both lost, a trusted server operator can run:

```bash
php artisan saas:recover-admin admin@example.com
```

The command prompts for confirmation and a new password without accepting credentials on the command line. It clears MFA, increments the session security version, rotates the remember token, and creates a security event. It does not change the role or enable a disabled account. The administrator must sign in and enroll again. Protect OS/SSH access and verify the person's identity before using this break-glass procedure.

## Roles

| Role | Access |
| --- | --- |
| Owner | All platform actions, administrators, security events, plans, Cloudflare settings |
| Operator | Tenant directory, registration, organization name/access status, provisioning, client owner reset, DNS results/apply and Cloudflare read/test; cannot change plans, credentials or platform administrators |
| Support | Tenant directory and client owner password reset; cannot provision, change plans, suspend, or apply DNS |
| Billing | Tenant directory and plan-label changes only; actual billing integration is Phase D |
| Read-only | Tenant directory and DNS-result metadata, with no mutation rights |

Backend checks protect direct requests as well as visible controls. An owner cannot demote/disable their own account using the UI; another owner must do that. Administrator updates lock the administrator rows and preserve at least one enabled owner. All roles must enroll in MFA in production.

The Administrators screen creates individual accounts and changes roles/enablement. Initial administrator passwords must be shared through a secure channel. Invitation-based onboarding remains a later item. Owners can inspect Security events for password login successes/failures, MFA events, administrator changes, console recovery and Cloudflare settings changes. Tokens, passwords, setup keys and verification codes are excluded. Failed-login events store a hashed email identifier rather than the supplied password. This database log is not yet an immutable external audit archive; retention and export belong to Phase C.

## Split database credentials

The runtime and provisioning connections can now use different identities on the **same** regional database server. Application requests continue using `TENANCY_TENANT_CONNECTION`. A regional operation processor can select:

```dotenv
TENANCY_TENANT_CONNECTION=tenant_host
TENANT_DB_HOST=regional-db.internal
TENANT_DB_USERNAME=<runtime account>
TENANT_DB_PASSWORD=<runtime secret>

# Supply only to the regional operation-processor process environment:
TENANCY_PROVISIONING_CONNECTION=tenant_provisioner
TENANT_PROVISIONING_DB_USERNAME=<schema/provisioning account>
TENANT_PROVISIONING_DB_PASSWORD=<provisioning secret>
```

The provisioner creates and initializes the database using its privileged identity, and tenant context cleanup restores the normal runtime configuration. Host, port, socket and driver must match so setup cannot silently target another regional server. The normal tenant database name is selected at activation. An optional `TENANT_PROVISIONING_DATABASE_URL` is supported but must describe that same server.

Grant the runtime only the permissions the company workflows actually require. Schema migrations need the privileged identity too; the older `tenants:migrate` command currently uses the runtime connection and must not simply be scheduled with a restricted DML-only runtime identity. A dedicated privileged fleet-migration workflow remains open. This release does not create database users/grants automatically and does not implement per-tenant database identities. Without the new setting, legacy same-identity behavior is preserved; that fallback is compatibility, not proof of least privilege.

Put provisioning secrets only in the processor service's environment, not the web process `.env`, repository or dashboard. If the same PHP-FPM process receives the privileged secrets, configuring two connection names alone does not create a security boundary. Production DBA/OS permissions still require verification.

## Validation

The added security tests cover password-only access denial, enrollment, encrypted secrets, hashed single-use recovery codes, TOTP replay protection, verification throttling, role enforcement, recent-MFA checks, default read-only accounts, disabled accounts, old-session rejection, role-change session revocation, separate connection configuration and trusted-console recovery. Existing SaaS tests explicitly opt out of MFA to keep their original isolation/lifecycle scope; the security test suite exercises mandatory MFA separately.

A read-only Composer advisory audit was attempted in the workspace but could not complete: the advisory endpoint returned an outbound network 403 after configuring the environment CA correctly. No clean dependency result is claimed. The repository workflow runs a locked-dependency audit on relevant changes, weekly, and manually, without application scripts/plugins, write permissions or deployment credentials. Its first remote run/result has not been verified in this workspace. Advisory failures are deliberately not ignored.

The first increment was also exercised in Chromium through owner and read-only MFA enrollment, administrator creation, recovery-code sign-in, role-aware controls and desktop/phone layouts. A separate synthetic MariaDB integration created a tenant using a privileged setup identity, read its owner through a DML-only runtime identity, confirmed that runtime DDL was denied, and verified runtime configuration cleanup. These are isolated test results, not evidence of production grants or an upgraded production runtime.
