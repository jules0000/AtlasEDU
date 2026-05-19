# AtlasEDU Product Requirements Document

| Field | Value |
|-------|--------|
| **PRODUCT NAME** | AtlasEDU — Phase 1 (Current Product) |
| **PREPARED BY** | Product Engineering |
| **DATE CREATED** | May 19, 2026 |
| **DOCUMENT VERSION** | 1.0 |

## Version log

| Version | Date | Notes |
|---------|------|--------|
| 1.0 | 2026-05-19 | Initial enterprise PRD; teacher portal target state; alignment with generous Starter tiers |

**Related documents**

- Subscription detail & billing matrix: [`PRD-subscription-plans.md`](PRD-subscription-plans.md) (Appendix B)
- Plan caps & feature flags (normative): [`plan-tiers.md`](plan-tiers.md) (Appendix C)

---

## Table of contents

1. [Overview](#1-overview)
2. [Features & Requirements](#2-features--requirements)
3. [Non-functional requirements](#3-non-functional-requirements)
4. [Master traceability matrix](#4-master-traceability-matrix)
5. [Appendices](#5-appendices)

---

# 1. Overview

## 1.1 Product vision

AtlasEDU is a unified, multi-tenant school management platform that gives private and growing schools a single source of truth for students, classes, attendance, fees, grades, and family communication. Each school operates as an isolated **tenant** with its own branding, users, and data. Subscription tiers (Starter, Standard, Pro) control scale and advanced capabilities while keeping core daily operations available on Starter.

Phase 1 focus:

- Operational backbone: classes, students, attendance, fees, grades, notices, CSV export
- Self-service school signup with Stripe trials and upgrades
- Role-based portals: school admin, teacher, student, parent, and platform super admin
- Plan-honest feature enforcement in UI and API

## 1.2 Core objectives (Phase 1)

- Centralize tenant, student, staff, and academic record management with strict `tenant_id` isolation
- Enable efficient school workflows: registration, attendance, billing, grading, and reporting
- Ensure data integrity, auditability, and role-based access control
- Support tenant self-service signup, trial, and billing without manual provisioning
- Improve family engagement through student and parent read-only portals
- Provide clear upgrade paths (SMS, bulk import, PDF report cards, API, multi-campus)

## 1.3 Core platform roles & actors

AtlasEDU supports multi-tenant architecture with tenant-level data isolation for privacy and security.

| Role | Responsibility | Access boundary |
|------|----------------|-----------------|
| **Super Admin** | Global platform oversight: tenant list, subscription status, impersonation, suspension | Cross-tenant visibility for platform administration only |
| **School Admin** | Full school operations: classes, students, fees, grades, notices, teachers, billing | Restricted to own tenant; all modules gated by subscription features |
| **Teacher** | Daily teaching workflows: attendance for assigned classes; (target) grades, homework, rosters | Restricted to assigned classes via `teacher_classes`; no tenant-wide admin |
| **Student** | View class notices, public notices, own fees and grades | Own student record and linked user account only |
| **Parent** | View linked children’s attendance and fees | Children linked via `parent_students` only |
| **Public Visitor** | Discover product, pricing, sign up, or sign in | No authenticated data access |

## 1.4 Platform scope

**In scope (Phase 1)**

- Web application (PHP pages, session auth)
- Tenant-centric school admin dashboard and modular sidebar
- Teacher portal (partial — see Section 2.8)
- Student and parent read-only portals
- Stripe Checkout, webhooks, subscription enforcement
- Email notifications (absence, fee events); SMS on Standard+ (Twilio)
- REST API v1 and API keys (Pro)
- Audit log (admin actions)
- CSV import/export; PDF report cards (Standard+)
- Super admin console

**Out of scope (Phase 1 — documented as Phase 2 or backlog)**

- Multi-factor authentication (MFA)
- SSO (Google/Microsoft) — flag exists, not implemented
- Custom domain routing / white-label host
- Homework UI (schema only)
- Timetable, library, transport modules
- Annual billing toggle (UI placeholder)
- GDPR data export pack
- Student ID card PDF

---

# 2. Features & Requirements

Each requirement uses this template: **ID**, **Title**, **Actors**, **User Story**, **Goal**, **Main Flow**, **Alternative Flow**, **Importance**, **Requirements**, **Dependencies**, **Implementation status**.

---

## 2.1 Landing & marketing

### LP-01 AtlasEDU marketing landing page

| | |
|---|---|
| **Actors** | Public visitors |
| **User story** | As a visitor, I want to understand what AtlasEDU offers so I can start a trial or sign in. |
| **Goal** | Communicate value and guide users to signup or login. |

**Main flow**

1. User opens `home.php` (or root redirect).
2. System displays hero, feature sections, trust metrics, and navigation.
3. User selects **Start free trial** or **Sign in**.
4. System redirects to `signup.php` or `login.php`.

**Alternative flow**

- User clicks **Pricing** → `pricing.php`.
- User clicks **Resources** → `docs.php`.
- User clicks **View live demo** → `login.php?tenant=demo`.

**Importance:** Medium

**Requirements**

**Header**

- Visible on load; logo links to `home.php`
- Nav: Platform (`#features`), Security (`#security`), Pricing, Resources
- Actions: Sign in, Start free trial

**Hero**

- Product name and value proposition
- Primary CTA: Start 14-day free trial
- Secondary CTA: View live demo / Sign in
- Trust row (uptime, institutions, records, security messaging)

**Content**

- Feature grid describing attendance, fees, grades, portals
- Security section
- Footer: copyright, links to `terms.php`, `privacy.php`

**Implementation status:** **Done** — `home.php`

**Dependencies:** Marketing copy; optional social links in footer

---

### LP-02 Public pricing page

| | |
|---|---|
| **Actors** | Public visitors, prospective school admins |
| **User story** | As a school owner, I want to compare plans so I can choose the right tier at signup. |
| **Goal** | Display Starter / Standard / Pro aligned with [`plan-tiers.md`](plan-tiers.md). |

**Main flow**

1. User opens `pricing.php`.
2. System shows three plans with caps and feature bullets.
3. User clicks plan CTA → `signup.php?plan={code}`.

**Alternative flow**

- Annual toggle (UI only) — non-functional; see PL-22 in subscription PRD.

**Importance:** High

**Requirements**

- Plans: `starter` ($39), `standard` ($99), `pro` ($199) with student/teacher caps
- Feature lists match canonical JSON in `plan-tiers.md`
- CTA per plan links to signup with plan preselected

**Implementation status:** **Done** — `pricing.php`, `docs/plan-tiers.md`

---

## 2.2 Registration system

### RS-01 School registration (tenant signup)

| | |
|---|---|
| **Actors** | Prospective school admin (registrar / owner) |
| **User story** | As a school representative, I want to register my school so we can use AtlasEDU on a trial. |
| **Goal** | Create tenant, trialing subscription, and school admin user in one flow. |

**Main flow**

1. User navigates from landing or pricing to `signup.php`.
2. User enters school details, admin account, and plan (default Starter).
3. System validates input and checks slug uniqueness.
4. System creates `tenants`, `tenant_subscriptions` (status `trialing`), `users` (role `school_admin`), default `academic_years` row.
5. System logs user in and redirects to `onboarding.php` or `dashboard.php`.

**Alternative flow**

- Slug already taken → error; prompt different slug
- Missing/invalid fields → inline error
- Password &lt; 8 characters → validation error

**Importance:** Critical

**Requirements**

1. Registration reachable from landing and pricing CTAs
2. **School name** (required) → `tenants.name`
3. **School URL slug** (required, lowercase alphanumeric + hyphens, unique) → `tenants.slug`
4. **Admin full name** (required) → `users.name`
5. **Admin email** (required, unique per tenant) → `users.email`
6. **Password** (required, minimum 8 characters) → `users.password_hash` (bcrypt)
7. **Plan** (optional, default `starter`) → `tenant_subscriptions.plan_id`
8. Trial end date = now + `TRIAL_DAYS` (default 14)
9. CSRF token on POST
10. Student and parent accounts are **not** self-registered here; provisioned by school admin (STU-01, PAR-01)

**Implementation status:** **Done** — `signup.php`

**Dependencies:** Database seeded with `subscription_plans`; `.env` `TRIAL_DAYS`

**Note:** Unlike multi-type registration in healthcare portals, AtlasEDU has a **single school signup** path only.

---

## 2.3 Login & logout system

### LOG-01 Login via email and password

| | |
|---|---|
| **Actors** | All registered users |
| **User story** | As a user, I want to sign in with email and password so I can access my role-specific portal. |
| **Goal** | Authenticate and route by role and tenant. |

**Main flow**

1. User opens `login.php`.
2. User enters email, password, and optionally **school slug** (required for all roles except super admin).
3. System resolves tenant by slug; validates user is active and tenant not suspended.
4. System verifies password (bcrypt; legacy MD5 upgraded on success).
5. System creates session and redirects via `Auth::portalHome()`:
   - `super_admin` → `super/index.php`
   - `school_admin` → `dashboard.php`
   - `teacher` → `teacher/dashboard.php`
   - `student` → `student/dashboard.php`
   - `parent` → `parent/dashboard.php`

**Alternative flow**

- Invalid credentials → generic error (no user enumeration)
- Expired subscription → redirect to `billing.php` on subsequent requests (`PlanLimits::assertTenantActive`)
- Empty slug for school user → login failure

**Importance:** Critical

**Requirements**

- Fields: **School slug** (text, optional for super admin), **Email** (required), **Password** (required)
- **Remember me** checkbox (optional cookie for email prefill)
- Link to forgot password
- Link to signup
- CSRF on POST

**Implementation status:** **Done** — `login.php`, `includes/Auth.php`

**Dependencies:** User account exists; tenant `status = active`

---

### LOG-02 Logout

| | |
|---|---|
| **Actors** | All authenticated users |
| **User story** | As a user, I want to sign out so my session is not left active. |
| **Goal** | Invalidate session and return to login. |

**Main flow**

1. User clicks Sign out (sidebar or portal nav).
2. System destroys session.
3. System redirects to `login.php`.

**Alternative flow**

- Session already expired → redirect to login on next protected page

**Importance:** High

**Requirements**

- Logout available on all role portals
- Session cleared; legacy session keys removed

**Implementation status:** **Done** — `logout.php`

---

### LOG-03 Forgot password

| | |
|---|---|
| **Actors** | All registered users |
| **User story** | As a user, I want to reset my password if I forgot it. |
| **Goal** | Secure token-based password reset. |

**Main flow**

1. User clicks Forgot password on login page → `forgot-password.php`.
2. User enters email (and tenant context as implemented).
3. System creates `password_reset_tokens` row with expiry.
4. System sends or displays reset link (email integration / debug display).
5. User opens `reset-password.php?token=...`, enters new password.
6. System updates `password_hash`, marks token used.

**Alternative flow**

- Unknown email → do not reveal existence (security)
- Expired/used token → error; prompt new request

**Importance:** High

**Requirements**

- Email field; new password min 8 characters; confirm password match
- Token single-use with expiry
- CSRF on forms

**Implementation status:** **Done** — `forgot-password.php`, `reset-password.php`

**Dependencies:** Email service for production delivery

---

### LOG-04 Multi-factor authentication (Phase 2)

| | |
|---|---|
| **Actors** | All registered users |
| **User story** | As a user, I want MFA so my account is protected even if my password is compromised. |
| **Goal** | Email or TOTP second factor after password validation. |

**Importance:** Medium (enterprise target)

**Implementation status:** **Phase 2** — not implemented

---

## 2.4 School admin dashboard

### ADM-01 School admin report summary dashboard

| | |
|---|---|
| **Actors** | School admin, super admin (when impersonating) |
| **User story** | As a school admin, I want an at-a-glance summary so I can monitor school scale and jump to modules. |
| **Goal** | Display KPI cards and visual summary. |

**Main flow**

1. Admin signs in and lands on `dashboard.php`.
2. System shows counts: total classes, students, class notices, public notices.
3. Admin clicks card links to manage pages.
4. System renders pie chart of the four counts.

**Alternative flow**

- Subscription inactive → redirect to billing (except allowed read-only pages)

**Importance:** High

**Requirements**

- KPI cards with deep links: `manage-class.php`, `manage-students.php`, `manage-notice.php`, `manage-public-notice.php`
- Google Charts pie chart of same metrics
- Tenant-scoped counts via `TenantQuery`

**Target enhancements (PRD)**

- Attendance rate (today / week) on dashboard
- Fee collection summary (% paid vs pending)
- Plan usage meters (students/teachers vs cap) with link to `billing.php`

**Implementation status:** **Partial** — core KPIs **Done**; enhanced KPIs **Not started**

**Evidence:** `dashboard.php`

---

## 2.5 Class management

### CLS-01 Add class

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want to create classes/sections so I can enroll students. |
| **Goal** | Insert class row scoped to tenant. |

**Main flow**

1. Admin opens `add-class.php`.
2. Admin enters class name and section.
3. System validates and inserts `tblclass` with `tenant_id`.

**Importance:** High

**Requirements**

- **Class name** (`cname`, required) → `tblclass.ClassName`
- **Section** (`section`, required, select A–Z) → `tblclass.Section`
- CSRF; tenant scope on insert

**Implementation status:** **Done** — `add-class.php`

---

### CLS-02 Manage and edit class

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want to list and edit classes. |
| **Goal** | Maintain class catalog. |

**Main flow**

1. Admin opens `manage-class.php` → list tenant classes.
2. Admin opens `edit-class-detail.php` for a row.
3. Admin updates fields and saves.

**Importance:** High

**Implementation status:** **Done** — `manage-class.php`, `edit-class-detail.php`

---

## 2.6 Student management

### STU-01 Add student

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want to register a student with portal credentials. |
| **Goal** | Create `tblstudent` and linked `users` (role `student`) when email provided. |

**Main flow**

1. Admin opens `add-students.php`.
2. Admin completes form; system checks `PlanLimits::canAddStudent`.
3. System inserts student and optional user account.
4. System confirms success.

**Alternative flow**

- At student cap → block with upgrade message to `billing.php`

**Importance:** Critical

**Requirements (field-level)**

| Field | Form name | Required | Notes |
|-------|-----------|----------|-------|
| Student name | `stuname` | Yes | |
| Student email | `stuemail` | Yes | Portal login |
| Class | `stuclass` | Yes | FK to `tblclass.ID` |
| Gender | `gender` | Yes | |
| Date of birth | `dob` | Yes | |
| Student ID | `stuid` | Yes | School roll number |
| Photo | `image` | Yes | Upload |
| Father name | `fname` | Yes | |
| Mother name | `mname` | Yes | |
| Contact number | `connum` | Yes | 10 digits |
| Alternate number | `altconnum` | Yes | 10 digits |
| Address | `address` | No | Textarea |
| Portal username | `uname` | Yes | |
| Portal password | `password` | Yes | Hashed |

**Implementation status:** **Done** — `add-students.php`

---

### STU-02 Manage and edit students

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want to view, edit, and delete students. |
| **Goal** | Maintain student records. |

**Implementation status:** **Done** — `manage-students.php`, `edit-student-detail.php`, `search.php`

---

### STU-03 CSV import students

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want to bulk import students from CSV. |
| **Goal** | Batch create students with plan row limits. |

**Main flow**

1. Admin opens `import-students.php`.
2. Admin uploads CSV.
3. System enforces row cap: **25 rows** without `bulk_import`; unlimited with Standard+.
4. System enforces total student cap per plan.

**Importance:** High

**Implementation status:** **Done** — `import-students.php`

---

### STU-04 Parent account linking

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want parents linked to students so they can use the parent portal. |
| **Goal** | Rows in `parent_students` and `users` (role `parent`). |

**Implementation status:** **Partial** — schema and parent portal exist; dedicated admin UI for parent invite may be manual/SQL

**Dependencies:** Parent user + `parent_students` links

---

## 2.7 Teacher administration

### TEA-01 Invite teacher

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want to create teacher accounts within my plan’s teacher seat limit. |
| **Goal** | Create `users` with role `teacher`. |

**Main flow**

1. Admin opens `invite-teachers.php` (requires feature `teachers`).
2. Admin enters name, email, password.
3. System checks `PlanLimits::canAddTeacher`.
4. System creates user.

**Requirements**

- **Name** (required)
- **Email** (required, unique per tenant)
- **Password** (required, min 8 characters)
- Button disabled when at cap

**Implementation status:** **Done** — `invite-teachers.php`

---

### TEA-02 Assign teacher to class

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want to assign teachers to classes so they only see their classes in the teacher portal. |
| **Goal** | Rows in `teacher_classes` (optional `subject_id`). |

**Main flow**

1. Admin assigns via onboarding or teacher management (as implemented).
2. Teacher dashboard queries `teacher_classes` for scoped classes.

**Implementation status:** **Partial** — `teacher_classes` table used; dedicated assign UI may be limited to onboarding

**Evidence:** `onboarding.php`, `teacher/dashboard.php`

---

## 2.8 Teacher portal (priority)

### TCH-01 Teacher dashboard

| | |
|---|---|
| **Actors** | Teacher |
| **User story** | As a teacher, I want a dashboard showing my classes and today’s work so I can start teaching tasks quickly. |
| **Goal** | Role-specific home with KPIs and shortcuts. |

**Main flow**

1. Teacher signs in → `teacher/dashboard.php`.
2. System shows greeting, stat cards, class cards, recent notices.
3. Teacher clicks **Mark attendance** for a class.

**Alternative flow**

- No classes assigned → empty state directing teacher to contact admin

**Importance:** Critical

**Requirements — current (implemented)**

- KPIs: my classes count, total students in assigned classes, students marked today, notice count (titles only)
- Class list with per-class **Mark attendance** link (`attendance.php?class_id=`)
- Recent notices: title + date (max 6), school-wide query (not class-filtered)

**Requirements — target (enterprise)**

- Attendance completion % for today across assigned classes
- List of classes not yet marked today
- Quick links: attendance, roster, grades (when permitted)
- Notices filtered to assigned classes only
- Tenant branding (logo/name) in header

**Implementation status:** **Partial** — `teacher/dashboard.php`

---

### TCH-02 My classes and roster (read-only)

| | |
|---|---|
| **Actors** | Teacher |
| **User story** | As a teacher, I want to see my class rosters without editing school records. |
| **Goal** | Read-only student list per assigned class. |

**Main flow**

1. Teacher selects a class from dashboard or nav.
2. System lists students in that class (name, ID, contact summary).

**Importance:** High

**Implementation status:** **Not started** (class cards show count only)

---

### TCH-03 Teacher attendance experience

| | |
|---|---|
| **Actors** | Teacher, school admin |
| **User story** | As a teacher, I want to mark attendance in a teacher-friendly interface for only my classes. |
| **Goal** | Mark present/absent/late/excused without admin chrome. |

**Main flow**

1. Teacher opens attendance from teacher nav or dashboard.
2. System shows only classes from `teacher_classes`.
3. Teacher selects date and class, marks each student, saves.
4. System writes `attendance_records` with `marked_by` = teacher user id.

**Alternative flow**

- Admin uses same `attendance.php` with full class list and admin sidebar

**Importance:** Critical

**Requirements**

- Status values: `present`, `absent`, `late`, `excused`
- Unique per student per date per tenant
- Optional absence email when `email_notifications` (Starter+)

**Current gap:** Teachers use `attendance.php` with **admin** header/sidebar (`includes/header.php`, `includes/sidebar.php`).

**Implementation status:** **Partial** — logic **Done**; teacher UX **Not started**

**Evidence:** `attendance.php`, `teacher/attendance.php` (redirect only)

---

### TCH-04 View class notices

| | |
|---|---|
| **Actors** | Teacher |
| **User story** | As a teacher, I want to read full notice content for my school and classes. |
| **Goal** | Read-only notice list with body text. |

**Requirements — current**

- Notice titles and dates on dashboard only

**Requirements — target**

- Full `NoticeMsg` body
- Filter by assigned `ClassId` + school-wide public notices (read-only)

**Implementation status:** **Partial**

---

### TCH-05 Teacher grade entry

| | |
|---|---|
| **Actors** | Teacher |
| **User story** | As a teacher, I want to enter marks for my subjects so admins do not bottleneck grading. |
| **Goal** | CRUD on `exam_results` for assigned class/subject only. |

**Main flow**

1. Teacher opens grades for assigned class.
2. Teacher selects exam term and subject (from `teacher_classes.subject_id`).
3. Teacher enters marks; system validates max marks and saves.

**Importance:** High

**Dependencies:** Plan feature `grades`; subjects and exam terms configured by admin

**Implementation status:** **Not started** (admin-only `grades.php`)

---

### TCH-06 Homework module

| | |
|---|---|
| **Actors** | Teacher |
| **User story** | As a teacher, I want to assign homework so students and parents can see due work. |
| **Goal** | CRUD on `homework_assignments`. |

**Importance:** Medium

**Dependencies:** Plan feature `homework` (Standard+); table exists in schema

**Implementation status:** **Not started**

---

### TCH-07 Teacher profile and password

| | |
|---|---|
| **Actors** | Teacher |
| **User story** | As a teacher, I want to update my name and password. |
| **Goal** | Self-service account maintenance. |

**Requirements**

- Profile: name, email (read-only or editable per policy)
- Change password with current password confirmation

**Implementation status:** **Not started** (admin has `profile.php`, `change-password.php`)

---

### TCH-08 Attendance history

| | |
|---|---|
| **Actors** | Teacher |
| **User story** | As a teacher, I want to review past attendance for my class. |
| **Goal** | Read-only 30-day grid per assigned class. |

**Implementation status:** **Not started**

---

### TCH-09 Teacher navigation parity

| | |
|---|---|
| **Actors** | Teacher |
| **User story** | As a teacher, I want sidebar links for every workflow I am allowed to perform. |
| **Goal** | Teacher chrome (`teacher_header`, `teacher_sidebar`) on all teacher pages. |

**Current:** Dashboard, Attendance (2 items)

**Target:** Dashboard, Attendance, My classes, Grades (if `grades`), Homework (if `homework`), Notices, Profile, Sign out

**Implementation status:** **Partial** — `includes/teacher_sidebar.php`

---

### TCH-10 Tenant branding in teacher portal

| | |
|---|---|
| **Actors** | Teacher |
| **User story** | As a teacher, I want to see my school’s name/logo so the portal feels like our institution. |
| **Goal** | Display `tenants.name`, `tenants.logo`, `primary_color` in teacher header. |

**Implementation status:** **Not started**

---

## 2.9 Attendance

### ATT-01 Mark daily attendance

| | |
|---|---|
| **Actors** | School admin, teacher |
| **User story** | As staff, I want to record who attended class on a given date. |
| **Goal** | Persist `attendance_records` and trigger absence notifications. |

**Main flow**

1. User opens `attendance.php`.
2. User selects class and date (default today).
3. User sets status per student; submits.
4. System upserts records; queues absence emails if configured.

**Alternative flow**

- Teacher without class assignment → only assigned classes (target); currently may see all classes when using admin page

**Importance:** Critical

**Implementation status:** **Done** (functional); teacher UX **Partial** (see TCH-03)

**Evidence:** `attendance.php`, `includes/NotificationService.php`

---

### ATT-02 Attendance reporting

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want attendance in date-range reports and CSV export. |
| **Goal** | Operational reporting. |

**Implementation status:** **Done** — `between-dates-reports.php`, `export.php` (attendance dataset)

---

## 2.10 Notices

### NTC-01 Add class notice

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want to post a notice to a specific class. |
| **Goal** | Insert `tblnotice` scoped to class. |

**Requirements**

- **Notice title** (`nottitle`, required)
- **Class** (`classid`, required)
- **Message** (`notmsg`, required)
- Feature gate: `notices`

**Implementation status:** **Done** — `add-notice.php`

---

### NTC-02 Manage class notices

**Implementation status:** **Done** — `manage-notice.php`, `edit-notice-detail.php`

---

### NTC-03 Add public notice

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want school-wide announcements visible to all portals. |
| **Goal** | Insert `tblpublicnotice`. |

**Requirements**

- Title, message; feature `public_notices`

**Implementation status:** **Done** — `add-public-notice.php`, `manage-public-notice.php`

---

### NTC-04 Notice visibility in portals

| | |
|---|---|
| **Actors** | Student, parent, teacher |
| **User story** | As a user, I want to see relevant notices on my dashboard. |
| **Goal** | Students: class notices + public; parents: via child context; teachers: read-only. |

**Implementation status:** **Partial** — student **Done**; teacher **Partial** (titles only)

---

## 2.11 Fees

### FEE-01 Fee heads

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want to define fee types and amounts. |
| **Goal** | CRUD `fee_heads`. |

**Requirements**

- Name, amount, recurring flag
- Feature gate: `fees`

**Implementation status:** **Done** — `fees.php`

---

### FEE-02 Invoices and payments

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want to invoice students and record payments. |
| **Goal** | Manage `fee_invoices` and `fee_payments`. |

**Implementation status:** **Done** — `fees.php`

---

### FEE-03 Fee visibility in family portals

| | |
|---|---|
| **Actors** | Student, parent |
| **User story** | As a family member, I want to see fee status. |
| **Goal** | Read-only invoice list on portals. |

**Dependencies:** Features `student_portal`, `parent_portal`

**Implementation status:** **Done** — `student/dashboard.php`, `parent/dashboard.php`

---

## 2.12 Grades & report cards

### GRD-01 Subjects and exam terms

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want to configure subjects and terms before entering marks. |
| **Goal** | CRUD `subjects`, `exam_terms`. |

**Implementation status:** **Done** — `grades.php`

---

### GRD-02 Enter exam results

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want to record marks per student, subject, and term. |
| **Goal** | Upsert `exam_results`. |

**Requirements**

- `marks_obtained`, `max_marks`, optional `grade`
- Feature gate: `grades`

**Implementation status:** **Done** — `grades.php`

---

### GRD-03 Student grade view

**Implementation status:** **Done** — `student/dashboard.php`

---

### GRD-04 PDF report card

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want printable report cards for parents. |
| **Goal** | Generate PDF per student/term. |

**Dependencies:** Feature `pdf_reports` (Standard+)

**Implementation status:** **Done** — `report-card.php`

---

## 2.13 Reports & export

### RPT-01 Admission date-range report

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want students admitted between two dates. |
| **Goal** | Filtered list report. |

**Feature gate:** `reports`

**Implementation status:** **Done** — `between-dates-reports.php`, `between-date-reprtsdetails.php`

---

### RPT-02 CSV export

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want to export students, attendance, or fees to CSV. |
| **Goal** | Download operational data. |

**Feature gate:** `export`

**Implementation status:** **Done** — `export.php`

---

## 2.14 Billing & subscriptions

### BIL-01 Subscription and billing management

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want to view usage, upgrade plan, and pay via Stripe. |
| **Goal** | Self-service SaaS billing aligned with entitlements. |

**Summary**

- Functional requirements **FR-LIM**, **FR-FEAT**, **FR-BILL**, **FR-NOTIF** defined in [`PRD-subscription-plans.md`](PRD-subscription-plans.md)
- Caps: students, teachers, SMS/month, CSV import rows
- Checkout: `billing.php?checkout=starter|standard|pro`
- Webhook: `webhooks/stripe.php`
- Expired tenant: read-only except billing, profile, password, logout

**Implementation status:** **Done** (see subscription PRD matrix)

**Evidence:** `billing.php`, `includes/PlanLimits.php`, `includes/StripeService.php`

---

## 2.15 Student portal

### STP-01 Student read-only portal

| | |
|---|---|
| **Actors** | Student |
| **User story** | As a student, I want to see my notices, fees, and grades online. |
| **Goal** | Read-only dashboard. |

**Main flow**

1. Student signs in with school slug + credentials.
2. System shows class notices (for student’s class), public notices, fee invoices, exam results.

**Importance:** High

**Requirements**

- No write operations
- Data scoped to `student_id` linked to user
- PWA manifest linked (`manifest.json`)

**Implementation status:** **Done** — `student/dashboard.php`

**Dependencies:** Features `student_portal`, `grades`, `fees` for respective sections

---

## 2.16 Parent portal

### PAR-01 Parent read-only portal

| | |
|---|---|
| **Actors** | Parent |
| **User story** | As a parent, I want to monitor my child’s attendance and fees. |
| **Goal** | Multi-child selector with per-child data. |

**Main flow**

1. Parent signs in.
2. Parent selects child from dropdown (if multiple).
3. System shows last 14 days attendance and fee invoices.

**Importance:** High

**Requirements**

- Child list from `parent_students`
- Attendance limit 14 days (current)
- Feature gate: `parent_portal`

**Implementation status:** **Done** — `parent/dashboard.php`

**Target enhancement:** Grades and notices per child (Phase 2)

---

## 2.17 Super admin

### SUP-01 Platform dashboard

| | |
|---|---|
| **Actors** | Super admin |
| **User story** | As platform operator, I want to see all tenants and subscription health. |
| **Goal** | Cross-tenant overview. |

**Implementation status:** **Done** — `super/index.php`

---

### SUP-02 Impersonate school admin

| | |
|---|---|
| **Actors** | Super admin |
| **User story** | As support, I want to access a tenant as school admin for troubleshooting. |
| **Goal** | Session switch to tenant admin with audit expectation. |

**Target:** Log impersonation in `audit_logs`

**Implementation status:** **Done** (functional); audit **Partial**

**Evidence:** `super/impersonate.php`

---

### SUP-03 Suspend tenant

| | |
|---|---|
| **Actors** | Super admin |
| **User story** | As platform operator, I want to suspend abusive or non-paying tenants. |
| **Goal** | Set `tenants.status = suspended`; block login. |

**Implementation status:** **Done** — `super/suspend.php`

---

## 2.18 API & integrations

### API-01 REST API v1

| | |
|---|---|
| **Actors** | Integration engineer (tenant Pro plan) |
| **User story** | As IT, I want to read students and attendance via API. |
| **Goal** | Machine access with API key and plan gate. |

**Main flow**

1. Admin creates API key on `api-keys.php` (Pro, feature `api`).
2. Client sends `X-API-Key` header.
3. System validates key and tenant feature.

**Endpoints (current)**

| Method | Path | Description |
|--------|------|-------------|
| GET | `?path=students` | Up to 100 students |
| GET | `?path=attendance&date=` | Attendance for date |
| POST | `?path=webhooks` | Inbound webhook stub |

**Implementation status:** **Done** — `api/v1/index.php`, `api-keys.php`

---

## 2.19 Notifications

### NOT-01 Email and SMS queue

| | |
|---|---|
| **Actors** | System (triggered by attendance/fees) |
| **User story** | As a school, I want families notified of absences and fee events. |
| **Goal** | Reliable queued delivery with plan caps. |

**Main flow**

1. Application enqueues row in `notification_queue`.
2. Cron runs `cron/process-notifications.php`.
3. Email sent always when configured; SMS only if `sms` feature and under monthly cap.

**Implementation status:** **Done** — `includes/NotificationService.php`

---

## 2.20 CMS

### CMS-01 About and contact pages

| | |
|---|---|
| **Actors** | School admin |
| **User story** | As an admin, I want to edit public about/contact content for my school site. |
| **Goal** | Update `tblpage` rows. |

**Feature gate:** `cms`

**Implementation status:** **Done** — `about-us.php`, `contact-us.php`

---

## 2.21 Security, audit, and compliance

### SEC-01 CSRF protection

All state-changing POST forms must validate CSRF token via `includes/Csrf.php`.

**Implementation status:** **Done**

---

### SEC-02 Password policy

| Rule | Phase 1 | Target |
|------|---------|--------|
| Minimum length | 8 characters | 8+ with complexity optional |
| Storage | bcrypt (`password_hash`) | Same |
| Legacy | MD5 upgraded on login | Same |

**Implementation status:** **Partial** — length enforced; complexity **Phase 2**

---

### SEC-03 Tenant data isolation

- All school tables include `tenant_id`
- Queries use `TenantQuery` or explicit `tenant_id` bind
- Login resolves tenant; cross-tenant access denied

**Implementation status:** **Done**

---

### SEC-04 Audit logging

| Event | Logged |
|-------|--------|
| Password change | Yes (`AuditLog`) |
| Sensitive admin actions | Partial |
| Super admin impersonation | Target |

**Implementation status:** **Partial** — `includes/AuditLog.php`

---

### SEC-05 Subscription access control

Inactive subscription (`past_due` beyond grace, `canceled`, etc.) → redirect to billing; write operations blocked except allowlist.

**Implementation status:** **Done** — `PlanLimits::assertTenantActive()`

---

### SEC-06 Session security (target)

- Session regeneration on login (Phase 2)
- Secure cookie flags in production HTTPS (deployment config)

**Implementation status:** **Partial**

---

# 3. Non-functional requirements

| ID | Category | Requirement | Status |
|----|----------|-------------|--------|
| NFR-01 | Performance | Admin list pages return within 3s for tenants up to 1,000 students (single-server baseline) | Target |
| NFR-02 | Availability | 99.9% uptime SLA for hosted SaaS (operational commitment) | Target |
| NFR-03 | Scalability | Tenant isolation supports horizontal scaling via shared DB + `tenant_id` | Done |
| NFR-04 | Security | HTTPS in production; secrets in `.env` only | Done |
| NFR-05 | Billing | Stripe webhook processing idempotent for duplicate events | Done |
| NFR-06 | Data | Daily DB backups for production (operational) | Target |
| NFR-07 | Compliance | Audit trail for admin password changes; expand for impersonation | Partial |
| NFR-08 | Localization | English UI only Phase 1 | Done |
| NFR-09 | Accessibility | Form labels and semantic HTML on new portals (ongoing) | Partial |

---

# 4. Master traceability matrix

| ID | Module | Role | Importance | Status | Evidence |
|----|--------|------|------------|--------|----------|
| LP-01 | Landing | Public | Medium | Done | `home.php` |
| LP-02 | Pricing | Public | High | Done | `pricing.php` |
| RS-01 | Signup | Public | Critical | Done | `signup.php` |
| LOG-01 | Login | All | Critical | Done | `login.php` |
| LOG-02 | Logout | All | High | Done | `logout.php` |
| LOG-03 | Forgot password | All | High | Done | `forgot-password.php` |
| LOG-04 | MFA | All | Medium | Phase 2 | — |
| ADM-01 | Admin dashboard | School admin | High | Partial | `dashboard.php` |
| CLS-01 | Add class | School admin | High | Done | `add-class.php` |
| CLS-02 | Manage class | School admin | High | Done | `manage-class.php` |
| STU-01 | Add student | School admin | Critical | Done | `add-students.php` |
| STU-02 | Manage student | School admin | High | Done | `manage-students.php` |
| STU-03 | Import CSV | School admin | High | Done | `import-students.php` |
| STU-04 | Parent link | School admin | Medium | Partial | schema |
| TEA-01 | Invite teacher | School admin | High | Done | `invite-teachers.php` |
| TEA-02 | Assign class | School admin | High | Partial | `onboarding.php` |
| TCH-01 | Teacher dashboard | Teacher | Critical | Done | `teacher/dashboard.php` |
| TCH-02 | Class roster | Teacher | High | Done | `teacher/classes.php`, `teacher/roster.php` |
| TCH-03 | Teacher attendance UX | Teacher | Critical | Done | `teacher/attendance.php` |
| TCH-04 | Teacher notices | Teacher | Medium | Done | `teacher/notices.php` |
| TCH-05 | Teacher grades | Teacher | High | Done | `teacher/grades.php` |
| TCH-06 | Homework | Teacher | Medium | Done | `teacher/homework.php` |
| TCH-07 | Teacher profile | Teacher | Medium | Done | `teacher/profile.php`, `teacher/change-password.php` |
| TCH-08 | Attendance history | Teacher | Medium | Done | `teacher/attendance-history.php` |
| TCH-09 | Teacher nav | Teacher | High | Done | `includes/teacher_sidebar.php` |
| TCH-10 | Teacher branding | Teacher | Low | Done | `includes/teacher_header.php` |
| TEA-02 | Assign class | School admin | High | Done | `invite-teachers.php` |
| ATT-01 | Mark attendance | Admin, teacher | Critical | Done | `attendance.php`, `teacher/attendance.php` |
| ATT-02 | Attendance reports | School admin | Medium | Done | `export.php` |
| NTC-01–03 | Notices | School admin | High | Done | notice pages |
| NTC-04 | Notice portals | Student, teacher | Medium | Partial | portals |
| FEE-01–03 | Fees | Admin, family | High | Done | `fees.php`, portals |
| GRD-01–04 | Grades / PDF | Admin, student | High | Done | `grades.php`, `report-card.php` |
| RPT-01–02 | Reports / export | School admin | Medium | Done | report, export pages |
| BIL-01 | Billing | School admin | Critical | Done | see subscription PRD |
| STP-01 | Student portal | Student | High | Done | `student/dashboard.php` |
| PAR-01 | Parent portal | Parent | High | Done | `parent/dashboard.php` |
| SUP-01–03 | Super admin | Super admin | High | Done | `super/*` |
| API-01 | REST API | Pro tenant | Medium | Done | `api/v1/index.php` |
| NOT-01 | Notifications | System | High | Done | `NotificationService.php` |
| CMS-01 | CMS pages | School admin | Low | Done | `about-us.php` |
| SEC-01–06 | Security | Platform | Critical | Partial | `Csrf.php`, `Auth.php` |

**Teacher portal cluster:** largest concentration of **Partial** / **Not started** items (TCH-02 through TCH-10).

---

# 5. Appendices

## Appendix A — RBAC permission matrix

| Module | Super admin | School admin | Teacher | Student | Parent |
|--------|:-----------:|:------------:|:-------:|:-------:|:------:|
| Tenant billing | — | R/W | — | — | — |
| Classes | R | CRUD | R (assigned) | — | — |
| Students | R | CRUD | R (assigned roster target) | R (self) | R (linked) |
| Attendance | R | CRUD | W (assigned) | R (self/parent) | R (child) |
| Notices (class) | R | CRUD | R (target) | R | — |
| Public notices | R | CRUD | R | R | — |
| Fees | R | CRUD | — | R | R |
| Grades | R | CRUD | W (target) | R | — |
| Homework | R | R | CRUD (target) | R (target) | R (target) |
| Teachers | R | CRUD | — | — | — |
| API keys | — | CRUD (Pro) | — | — | — |
| Campuses | — | CRUD (Pro) | — | — | — |
| Super console | CRUD | — | — | — | — |
| Audit log | R | R | — | — | — |

Legend: **C**reate, **R**ead, **U**pdate, **D**elete, **W**rite (subset), **—** no access.

## Appendix B — Subscription PRD summary

Full requirements, user stories, and implementation matrix: [`PRD-subscription-plans.md`](PRD-subscription-plans.md).

Key plan codes: `starter`, `standard`, `pro`. Enforcement: `includes/PlanLimits.php`, `includes/sidebar.php`, page-level `requireFeature()`.

## Appendix C — Feature flag vocabulary

Canonical list and per-tier matrix: [`plan-tiers.md`](plan-tiers.md).

## Appendix D — Data dictionary (key entities)

| Table | Purpose |
|-------|---------|
| `tenants` | School organization (slug, branding, status) |
| `tenant_subscriptions` | Plan, Stripe IDs, trial/period dates |
| `subscription_plans` | Catalog with `features` JSON and caps |
| `users` | All login accounts with `role` |
| `tblclass` | Class/section |
| `tblstudent` | Student demographic and academic record |
| `teacher_classes` | Teacher assignment to class/subject |
| `parent_students` | Parent–child links |
| `attendance_records` | Daily attendance per student |
| `fee_heads`, `fee_invoices`, `fee_payments` | Fee billing |
| `subjects`, `exam_terms`, `exam_results` | Grading |
| `homework_assignments` | Homework (UI pending) |
| `tblnotice`, `tblpublicnotice` | Notices |
| `audit_logs`, `api_keys`, `notification_queue` | Platform services |

## Appendix E — Glossary

| Term | Definition |
|------|------------|
| **Tenant** | One school customer; all data scoped by `tenant_id` |
| **Slug** | URL-safe school identifier used at login (e.g. `demo`) |
| **Trialing** | Subscription status during free trial before payment |
| **Grace period** | Days after `past_due` before hard read-only (`GRACE_DAYS`, default 3) |
| **Feature flag** | String in plan `features` JSON gating modules |
| **Portal home** | Role-specific landing URL after login |

---

*End of document — AtlasEDU PRD v1.0*
