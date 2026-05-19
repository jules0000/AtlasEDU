# AtlasEDU plan tiers — source of truth

**Normative document.** Product, database (`subscription_plans`), [`includes/PlanLimits.php`](../includes/PlanLimits.php), marketing ([`pricing.php`](../pricing.php)), and enforcement must match this file.

Product requirements (all modules): [`PRD-AtlasEDU.md`](PRD-AtlasEDU.md).  
Implementation tracking (billing): [`PRD-subscription-plans.md`](PRD-subscription-plans.md).

---

## Tier philosophy

| Tier | Positioning | Customers pay for |
|------|-------------|-------------------|
| **Starter** | Complete small-school operating system | Low caps; no SMS, API, or white-label |
| **Standard** | Growing school | Higher caps, SMS, bulk import, PDF report cards, homework |
| **Pro** | District / multi-site | API, custom domain, multi-campus, SSO (future) |

**One-liners (marketing)**

- **Starter:** Everything you need to run a small school—attendance, fees, grades, and family portals—in one subscription.
- **Standard:** Scale up with SMS, imports, and homework for growing faculties.
- **Pro:** Integrate, brand, and operate multiple campuses.

---

## Pricing and numeric caps

| Plan code | Display name | Price (USD/mo) | max_students | max_teachers | SMS / month |
|-----------|--------------|----------------|--------------|--------------|-------------|
| `starter` | Starter | $39 | 400 | 5 | 0 |
| `standard` | Standard | $99 | 1,000 | 25 | 500 |
| `pro` | Pro | $199 | 2,500 | 100 | 2,000 |

SMS caps are enforced in application code (`PlanLimits::$smsCaps`), not in the `subscription_plans` table.

Stripe price IDs: column `stripe_price_id` or `.env` keys `STRIPE_PRICE_STARTER`, `STRIPE_PRICE_STANDARD`, `STRIPE_PRICE_PRO`.

---

## Feature flag vocabulary

Each flag is stored in `subscription_plans.features` (JSON array). Keys are lowercase snake_case.

| Flag | User-facing capability |
|------|------------------------|
| `attendance` | Daily attendance marking and reports |
| `notices` | Class notices (admin) |
| `public_notices` | Public notice board |
| `reports` | Admission / date-range reports |
| `export` | CSV export (students, attendance, fees) |
| `fees` | Fee heads, invoices, payments |
| `grades` | Terms, subjects, mark entry, grade views |
| `student_portal` | Student read-only portal |
| `parent_portal` | Parent read-only portal |
| `teachers` | Teacher user seats (with numeric cap) |
| `email_notifications` | Email alerts (e.g. absence, fee due) |
| `cms` | About / contact CMS pages |
| `audit_log` | Read-only admin audit log |
| `sms` | SMS notifications (Twilio) |
| `bulk_import` | Unlimited rows per CSV student import |
| `homework` | Homework / assignments module |
| `pdf_reports` | Printable PDF report cards |
| `priority_support` | Priority email support SLA (operational) |
| `api` | REST API, webhooks, API keys UI |
| `custom_domain` | Tenant custom domain / white-label |
| `multi_campus` | Multiple campuses per tenant |
| `sso` | SSO (Google/Microsoft) — **future** |

---

## Per-plan inclusion matrix

✓ = included. Standard inherits all Starter flags; Pro inherits all Standard flags.

| Capability | Starter | Standard | Pro |
|------------|:-------:|:--------:|:---:|
| Students (cap) | 400 | 1,000 | 2,500 |
| Teachers (cap) | 5 | 25 | 100 |
| Attendance | ✓ | ✓ | ✓ |
| Class & public notices | ✓ | ✓ | ✓ |
| Fees | ✓ | ✓ | ✓ |
| Grades (mark entry) | ✓ | ✓ | ✓ |
| Parent & student portals | ✓ | ✓ | ✓ |
| CSV export | ✓ | ✓ | ✓ |
| Email notifications | ✓ | ✓ | ✓ |
| Reports & CMS | ✓ | ✓ | ✓ |
| Audit log | ✓ | ✓ | ✓ |
| CSV import | 25 rows/import | Unlimited | Unlimited |
| SMS | — | 500/mo | 2,000/mo |
| PDF report cards | — | ✓ | ✓ |
| Homework | — | ✓* | ✓* |
| Priority support | — | ✓ | ✓ |
| REST API & webhooks | — | — | ✓ |
| Custom domain | — | — | ✓ |
| Multi-campus | — | — | ✓ |
| SSO | — | — | ✓* |

\*Homework UI and SSO are planned; flags exist in DB for Standard/Pro.

### Canonical `features` JSON

**Starter**

```json
["attendance","notices","public_notices","reports","export","fees","grades","student_portal","parent_portal","teachers","email_notifications","cms","audit_log"]
```

**Standard** — Starter plus:

```json
["sms","bulk_import","homework","pdf_reports","priority_support"]
```

**Pro** — Standard plus:

```json
["api","custom_domain","multi_campus","sso"]
```

---

## Module inventory (code entry points)

| Area | Feature flag | Primary files |
|------|--------------|---------------|
| Students | (numeric cap) | `add-students.php`, `import-students.php` |
| Teachers | `teachers` | `invite-teachers.php`, `onboarding.php` |
| Attendance | `attendance` | `attendance.php` |
| Fees | `fees` | `fees.php` |
| Grades | `grades` | `grades.php` |
| PDF report card | `pdf_reports` | `report-card.php` |
| Notices | `notices` | `add-notice.php`, `manage-notice.php` |
| Public notices | `public_notices` | `add-public-notice.php`, `manage-public-notice.php` |
| Reports | `reports` | `between-dates-reports.php` |
| Export CSV | `export` | `export.php` |
| CMS | `cms` | `about-us.php`, `contact-us.php` |
| Billing / upgrade | — | `billing.php`, `pricing.php` |
| API | `api` | `api-keys.php`, `api/v1/index.php` |
| Campuses | `multi_campus` | `campuses.php` |
| SMS | `sms` | `NotificationService` (queue + send) |

---

## Explicitly NOT on Starter

Keeps upgrade path clear:

- SMS (variable cost)
- Unlimited bulk CSV import (Starter: **25 rows per import**)
- PDF report cards (`pdf_reports`)
- Homework module
- REST API / webhooks
- Custom domain / white-label
- Multi-campus
- SSO / dedicated CSM

---

## Trial, subscription, and fallbacks

| Rule | Value | Config |
|------|-------|--------|
| Free trial length | 14 days | `TRIAL_DAYS` |
| Past-due grace | 3 days after period end | `GRACE_DAYS` |
| Active statuses | `trialing`, `active` | — |
| Expired access | Redirect to billing; read-only: `billing.php`, `profile.php`, `change-password.php`, `logout.php` | `PlanLimits::assertTenantActive()` |

**No subscription row:** restrictive defaults for limits only — **50 students**, **1 teacher**, **no feature flags** (`hasFeature` returns false). This applies to misconfigured tenants, not normal signup (signup always creates a subscription).

---

## Bulk import policy

| Plan | Rows per CSV import |
|------|---------------------|
| Starter | 25 (feature `bulk_import` absent) |
| Standard / Pro | Unlimited (`bulk_import` present) |

---

## Sync checklist (when changing tiers)

1. [`database/seed.sql`](../database/seed.sql)
2. [`database/migrate_plans_generous.sql`](../database/migrate_plans_generous.sql)
3. [`includes/PlanLimits.php`](../includes/PlanLimits.php) — `$smsCaps`
4. [`pricing.php`](../pricing.php) — `$planMeta`
5. **This file** — `docs/plan-tiers.md`
6. [`docs/PRD-subscription-plans.md`](PRD-subscription-plans.md) — implementation matrix rows

---

## Version

| Date | Change |
|------|--------|
| 2026-05-19 | Initial generous tier spec (aligned with migrate_plans_generous) |
