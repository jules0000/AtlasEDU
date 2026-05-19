# PRD: AtlasEDU subscription plans

**Appendix to:** [`PRD-AtlasEDU.md`](PRD-AtlasEDU.md) (master product requirements — Section 2.14 / Appendix B)

**Product:** AtlasEDU multi-tenant school SaaS  
**Source of truth (tiers):** [`plan-tiers.md`](plan-tiers.md)  
**Last updated:** 2026-05-19

---

## 1. Overview and goals

### Problem

Schools churn when the entry plan feels crippled (no fees, grades, or portals) while marketing promises a full product. AtlasEDU adopts a **generous Starter** strategy: include core daily operations, differentiate on **scale, SMS, imports, and enterprise integrations**.

### Goals

1. **G1 — Starter value:** A 50–150 student school can run attendance, fees, grades, and portals on Starter without hitting artificial module walls.
2. **G2 — Clear upgrades:** Standard sells SMS, bulk import, PDF report cards; Pro sells API, branding, and multi-campus.
3. **G3 — Honest enforcement:** Limits and feature flags in code match this PRD and `plan-tiers.md`.
4. **G4 — Traceability:** Implementation matrix below tracks Done / Partial / Not started per requirement.

### Non-goals (this release)

- Annual billing (UI placeholder only)
- Homework UI (schema only)
- SSO, custom domain routing, GDPR export pack
- Timetable, library, transport modules

---

## 2. Personas

| Persona | Plan | Needs |
|---------|------|--------|
| **Maria** — owner, 80-student private school | Starter | Fees, grades, 3 teachers, parent email on absence |
| **James** — registrar, 600 students | Standard | Bulk import, SMS, PDF report cards |
| **District IT** — 3 campuses | Pro | API sync, custom domain, multi-campus |

---

## 3. User stories

| ID | Story | Acceptance |
|----|-------|------------|
| US-01 | As Maria, I sign up for Starter with a 14-day trial so I can evaluate the full core product. | Trial subscription created; core modules available |
| US-02 | As Maria, I add students until I reach 400 and see a clear upgrade path. | Block at cap; link to billing |
| US-03 | As James, I import 500 students via CSV on Standard. | No row cap when `bulk_import` present |
| US-04 | As James, I send SMS to parents within my monthly allowance. | Block when cap exceeded or no `sms` feature |
| US-05 | As District IT, I use the REST API on Pro. | API key + request rejected without `api` |
| US-06 | As any admin, I upgrade via Stripe and my plan in the app matches what I paid for. | `tenant_subscriptions.plan_id` updated from webhook |

---

## 4. Functional requirements

### Limits (FR-LIM)

| ID | Requirement |
|----|-------------|
| FR-LIM-01 | Enforce `max_students` on manual add and import |
| FR-LIM-02 | Enforce `max_teachers` on teacher invite / create |
| FR-LIM-03 | Starter CSV import capped at 25 rows per file |
| FR-LIM-04 | Enforce SMS monthly cap per plan (0 / 500 / 2000) |

### Feature gates (FR-FEAT)

| ID | Requirement |
|----|-------------|
| FR-FEAT-01 | `requireFeature` on paid modules: fees, grades, export, pdf report cards, API keys, campuses, teachers |
| FR-FEAT-02 | Sidebar hides or badges unavailable features |
| FR-FEAT-03 | API v1 requests require tenant plan `api` |
| FR-FEAT-04 | SMS queue/send requires `sms` and under monthly cap |

### Billing (FR-BILL)

| ID | Requirement |
|----|-------------|
| FR-BILL-01 | Stripe Checkout passes plan code in session metadata |
| FR-BILL-02 | Webhook updates `plan_id`, `status`, `stripe_subscription_id` |
| FR-BILL-03 | Usage meters on billing: students, teachers, SMS allowance text |
| FR-BILL-04 | Expired / past_due beyond grace → read-only except billing profile |

### Notifications (FR-NOTIF)

| ID | Requirement |
|----|-------------|
| FR-NOTIF-01 | Absence emails when `email_notifications` (Starter+) |
| FR-NOTIF-02 | SMS only Standard+ with cap enforcement |

---

## 5. Non-functional requirements

| ID | Requirement |
|----|-------------|
| NFR-01 | Webhook handler idempotent-safe for repeated Stripe events |
| NFR-02 | Feature checks use subscription `features` JSON from DB |
| NFR-03 | No secrets in plan documentation |

---

## 6. Acceptance criteria (summary)

- Starter tenant with active subscription can open fees, grades, attendance, export; cannot open API keys, campuses, or PDF report cards.
- Standard tenant can import >25 rows, open report cards, send SMS until cap.
- Pro tenant can create API keys and call API v1.
- Checkout for Standard updates DB from Starter to Standard without manual SQL.

---

## 7. Implementation status matrix

**Statuses:** Done | Partial | Not started | Doc only

Update this table when shipping changes. Evidence = primary file(s).

| ID | Requirement | Intended tier | Status | Evidence / notes |
|----|-------------|---------------|--------|------------------|
| PL-01 | Student cap enforcement | All | **Done** | `add-students.php`, `import-students.php` |
| PL-02 | Teacher cap (5/25/100) | All | **Done** | `PlanLimits::canAddTeacher`, `invite-teachers.php` |
| PL-03 | Fees module gate | Starter+ | **Done** | `fees.php` → `fees` |
| PL-04 | Grades module gate | Starter+ | **Done** | `grades.php` → `grades` |
| PL-05 | API keys gate | Pro | **Done** | `api-keys.php` → `api` |
| PL-06 | Multi-campus gate | Pro | **Done** | `campuses.php` → `multi_campus` |
| PL-07 | Bulk import: 25 vs unlimited | Starter / Std+ | **Done** | `import-students.php`; `docs.php` updated |
| PL-08 | Email on absence | Starter+ | **Done** | `attendance.php` + `email_notifications` |
| PL-09 | PDF report cards | Standard+ | **Done** | `report-card.php` → `pdf_reports`; sidebar gated |
| PL-10 | SMS monthly cap enforcement | Std/Pro | **Done** | `PlanLimits::canSendSms`, `NotificationService` |
| PL-11 | SMS feature gate | Standard+ | **Done** | `NotificationService::queue` + `processPending` |
| PL-12 | Homework module | Standard+ | **Done** | `teacher/homework.php`; teacher CRUD |
| PL-13 | Plan-aware sidebar | All | **Done** | `includes/sidebar.php` |
| PL-14 | Usage meters on billing | All | **Done** | `billing.php` |
| PL-15 | Stripe checkout updates `plan_id` | All | **Done** | `StripeService::handleWebhook`, checkout metadata |
| PL-16 | API request plan check | Pro | **Done** | `api/v1/index.php` |
| PL-17 | Custom domain enforcement | Pro | **Not started** | `tenants.custom_domain` unused |
| PL-18 | SSO | Pro (future) | **Doc only** | Flag in JSON only |
| PL-19 | Marketing/pricing alignment | All | **Done** | `pricing.php` |
| PL-20 | DB seed generous caps | All | **Done** | `database/seed.sql`, `migrate_plans_generous.sql` |
| PL-21 | Fallback limits without subscription | — | **Done** | Documented in `plan-tiers.md` (50/1, no features) |
| PL-22 | Annual pricing toggle | — | **Not started** | `pricing.php` UI non-functional |
| PL-23 | Teacher invite onboarding | Starter+ | **Done** | `onboarding.php` |
| PL-24 | ID card / student PDF | Starter wow | **Not started** | No implementation file |
| PL-25 | Gates for export / notices | Starter+ | **Done** | `export.php`, `add-notice.php`, `manage-notice.php` |

### Decision log

| Date | Decision |
|------|----------|
| 2026-05-19 | PDF report cards gated on `pdf_reports` (Standard+), not `grades` only |
| 2026-05-19 | No subscription = 50 students / 1 teacher / no features (documented, not Starter caps) |
| 2026-05-19 | Notices and export use `requireFeature` for tenants without plan flags |

---

## 8. Out of scope / backlog

- PL-12 Homework UI
- PL-17 Custom domain routing
- PL-18 SSO
- PL-22 Annual billing
- PL-24 Student ID card PDF
- SMS usage counter on billing dashboard (display only today)
- `stripe_price_id` column population in seed

---

## 9. References

- [`plan-tiers.md`](plan-tiers.md)
- [`database/seed.sql`](../database/seed.sql)
- [`includes/PlanLimits.php`](../includes/PlanLimits.php)
- [`pricing.php`](../pricing.php)
- [`billing.php`](../billing.php)
- Generous tiers design: `.cursor/plans/generous_plan_tiers_049b43ef.plan.md` (historical)
