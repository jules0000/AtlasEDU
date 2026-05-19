# AtlasEDU

Multi-tenant SaaS school management: attendance, fees, grades, notices, Stripe billing, and role-based portals.

## Requirements

- PHP 8.1+
- MySQL 5.7+ / MariaDB
- Apache or nginx with mod_rewrite (optional)

## Installation

1. Copy `.env.example` to `.env` and set database and Stripe keys.
2. Open `install.php` in your browser to create tables and seed data.
3. Visit `home.php` for marketing or `login.php` to sign in.

### Demo accounts (after install)

| Role | Email / username | Password | School slug |
|------|------------------|----------|-------------|
| Super admin | super@AtlasEDU.local (or `.env` SUPER_ADMIN_EMAIL) | `ChangeMe123!` (or `.env`) | *(leave empty)* |
| School admin | admin@demo.eduauth.local | `Admin123!` | `demo` |
| Student & parent (unified) | family@demo.eduauth.local or username `demostudent` | `Family123!` | `demo` |

Student and parent use the **same family portal** at `/student/dashboard.php`. Credentials are created when you add a student (email or username + password). No separate parent account is required.

## Documentation

**Master product requirements (enterprise PRD):** [`docs/PRD-AtlasEDU.md`](docs/PRD-AtlasEDU.md) — roles, use cases, field requirements, traceability matrix.

**Subscription tiers:** [`docs/plan-tiers.md`](docs/plan-tiers.md) (caps and feature flags).  
**Billing implementation matrix:** [`docs/PRD-subscription-plans.md`](docs/PRD-subscription-plans.md).

## Features

- Multi-tenant isolation (`tenant_id` on all school data)
- Subscription plans with Stripe Checkout and webhooks
- School admin, teacher, and unified family portal (student & parent)
- Attendance, fees, exams/grades
- CSV export, audit log, API keys (Pro)
- Parent PWA manifest

## Stripe

Set `STRIPE_SECRET_KEY`, `STRIPE_WEBHOOK_SECRET`, and price IDs in `.env`. Webhook endpoint: `/webhooks/stripe.php`.

## License

Proprietary — for commercial deployment by the license holder.
