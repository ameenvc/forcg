# CGBOD SaaS implementation program

Approved sequence: A → B → C → D → E → F. The user selected automated subscriptions and will provide the payment provider and cloud host. No payment provider, infrastructure account, real DNS change, production deployment, or subscription charge is inferred from this selection.

The current increment is **Phase A platform-access security**. This tracker distinguishes implemented code from production verification and later work; it is not a claim that A–F are complete.

| Phase | State | Current deliverable / next acceptance gate |
| --- | --- | --- |
| A — Secure foundation | In progress | Implemented platform roles, mandatory TOTP MFA, one-time recovery, step-up, administrator enable/disable, session-version revocation, security event UI, optional separate provisioning identity and dependency-audit workflow. Remaining: supported framework/PHP upgrade, real DB/OS privilege rollout, comprehensive patch/advisory baseline and key-rotation plan. |
| B — Recoverable onboarding | In progress | Added stage checkpoints, last-progress timestamps, node processor locking, interrupted reconciliation, gated resume and queued cancellation. Separate access status from DB/DNS/TLS/app readiness. Acceptance: terminate a processor after database creation and recover safely without data loss or duplicate accounts. |
| C — Reliable operations | Planned | Backups including registry/files/keys, restore exercises, node/worker/scheduler health, alerts, registry failure procedures and audit retention. Acceptance requires an actual clean-target restore and observed failure/recovery, not just generated scripts. |
| D — Commercial management | Automated subscriptions selected; provider pending | Versioned plans/entitlements/usage, subscription ledger, signed/idempotent provider events, renewal/cancellation/grace rules, invitations and offboarding. Provider-specific checkout, webhook verification, taxes and live reconciliation require the chosen provider and business rules. Never substitute a mock payment for a successful charge. |
| E — Regional scale | Cloud host pending | Node inventory/heartbeats/capacity, privileged schema rollout, regional migration validation/rollback, TLS checks and data-flow map. Real server provisioning and HA topology depend on the host, network and availability/recovery targets. |
| F — Targeted enterprise | Planned, requirements pending | SSO/SCIM, customer-owned domains and scoped management APIs/webhooks according to actual customer requirements. Choose identity provider/protocol, claims mapping and deprovisioning policy before enabling federation. |

## Order and dependencies

1. Verify and deploy Phase A access controls; preserve a tested recovery path and review legacy owners.
2. Resolve the framework/dependency compatibility inventory in [the upgrade plan](saas-framework-upgrade.md). The application still runs its original framework until a tested upgrade is actually delivered.
3. Implement B with failure-injection tests; carry the same operation and correlation model into C.
4. Establish C's measured restore/monitoring evidence before treating pilot onboarding as production reliability.
5. Build D around the chosen payment provider with server-side entitlements and idempotent event processing; billing remains unconfigured until those provider details arrive.
6. Use the actual cloud topology for E, then add F features against concrete contracts.

Existing Phase B–F foundations remain available: per-node operation queues, database/file tenancy, Cloudflare DNS actions, regional locality guards and the modern administration UI. Their previously documented limitations are not closed by Phase A.

## Information to capture before provider-dependent work

Payment provider and merchant country; billing currencies and tax/invoice requirements; monthly/annual, seat and storage pricing; trial/grace/cancellation policy; cloud provider and regional server inventory; DNS/proxy/TLS topology; expected tenant/data volumes; availability target; acceptable data loss (RPO) and recovery time (RTO); enterprise identity requirements. Credentials belong in protected deployment configuration, not chat.

## Delivery record

- Initial access-security increment: central migration `2026_11_23_000000_add_platform_security.php`; migration and recovery instructions in [platform security](platform-security.md).
- Automated subscriptions explicitly selected by the user; provider and cloud host not yet supplied.
- No production infrastructure, paid subscriptions or data-recovery success has been claimed or simulated as complete.

- 1 December 2026: [B2B gap analysis](b2b-saas-gap-analysis.md) records the remaining commercial and operational requirements. [Tenant control center](tenant-control-center.md) consolidates existing per-tenant controls and explicitly identifies unconfigured capabilities. This interface increment does not close the Phase A–F acceptance gates above.
- 1 December 2026: [Operation recovery](tenant-operation-recovery.md) adds node locking, setup ownership/checkpoints, interrupted reconciliation, gated resume and queued cancellation. Real MariaDB process-kill recovery is tested with a synthetic schema. Phase B remains in progress: legacy partial-schema repair, full app/DNS/TLS readiness and broader infrastructure recovery are not complete.
- 1 December 2026: [Tenant readiness](tenant-readiness.md) adds separate DNS/public HTTPS/signed application checks, expiring results, automatic checks after setup/DNS, dashboard actions and an explicit batch command. Phase B now has public readiness evidence; full legacy workflow validation, production rollout and ongoing monitoring/alerts remain open.
