# HAWI ACADEMY — ELMS (School Management System)

A complete, modern, production-quality School Management System for Nursery/KG – Grade 12.
Built on plain PHP (5.6+), MySQL/MariaDB, HTML5, CSS3, and vanilla JavaScript — no framework or build step required.

**Project URL:** `http://localhost/ELMS/`

---

## Stack

| Layer | Technology |
|-------|------------|
| Language | PHP 5.6+ (tested on PHP 5.6.40) |
| Database | MySQL / MariaDB via MySQLi (`db_class.php`, `db.php`) |
| Auth | Session-based RBAC (`core/Auth.php`, `core/UserTable.php`, `core/RoleManager.php`) |
| UI | `master-style.css` design system + Tailwind CSS (CDN), Font Awesome 6, Chart.js (CDN) |
| JS | Vanilla JS (`assets/js/modern-ui.js`), AJAX/Fetch |
| Build | None — drop-in on XAMPP / any LAMP stack |

---

## Folder Layout (key)

```
admin/            Admin portal (dashboard, users, classes, subjects, exams, reports)
teacher/          Teacher portal (dashboard, attendance, marks entry, roster)
student/          Student portal (dashboard, marks, attendance, fees)
parent/           Parent portal (dashboard, child switcher, linked-child views)
accountant/       Finance portal (dashboard, fee structures, invoices, collect payment)
cashier/          Cashier portal (search student, receive payment, receipts)
owner/            Owner portal (statistics, financial & academic oversight)
director/         Director portal (academic monitoring, plans)
vdirector/        Vice Director portal (teacher & student supervision)
hrm/              HR Manager portal (employees, leave, payroll)
registrar/        Registrar portal (admissions, registration, records)
academic/         Academic Officer portal (curriculum, timetable, report verification)
librarian/        Librarian portal (books, issues, returns, fines)
staff/            Staff portal (profile, attendance, leave, notices)
core/             Auth, DB, UserTable, RoleManager, AccessHelper, ActivityLog, 2FA, Mailer
includes/         DB bootstrap, modern layout helpers, CSRF, notify API, widgets
database/         Schema + migrations (auto-imported on fresh install)
tests/            run_tests.php — grading, attendance, permissions, invoice math, CSRF, role hierarchy
assets/js/modern-ui.js   Dark mode, mobile drawer, notifications, toasts, global search
```

---

## Quick Start

1. Place the project in your web root (e.g. `C:\xampp\htdocs\ELMS`).
2. Create a MySQL database named `elms` (or edit `db_config.php`).
3. Visit `http://localhost/ELMS/` — the DB bootstrap (`includes/elms_db_bootstrap.php`) auto-imports the schema on first run.
4. Log in with a demo account below.

### Demo Login Accounts

| Role | Username | Password | Portal |
|------|----------|----------|--------|
| Super Admin | `admin` | `admin123` | `admin/` |
| Owner | `owner` | `password` | `owner/` |
| Director | `director` | `password` | `director/` |
| Vice Director | `vdirector` | `password` | `vdirector/` |
| HR Manager | `hrm` | `password` | `hrm/` |
| Accountant | `accountant1` | `password` | `accountant/` |
| Cashier | `cashier` | `password` | `cashier/` |
| Registrar | `registrar` | `password` | `registrar/` |
| Academic Officer | `academic_coordinator` | `password` | `academic/` |
| Teacher | `teacher1` | `password` | `teacher/` |
| Student | `student1` | `password` | `student/` |
| Parent | `parent1` | `password` | `parent/` |
| Librarian | `librarian` | `password` | `librarian/` |
| Staff | `staff` | `password` | `staff/` |

> All demo passwords are `password` except the pre-existing `admin`/`admin123`.

---

## Database Migrations (additive, safe to re-run)

`database/migration_elms_core_academic.sql` — auto-imported on fresh/empty DB by the bootstrap. Adds:

- `grades` (Nursery, KG, Grade 1–12)
- `classes` (with grade reference + capacity)
- `sections` (A/B/C within class + academic year)
- `semesters`, `academic_years_enhanced`
- `programs` (regular, amharic, afaan_oromo)
- `curricula`, `curriculum_subjects`
- `teacher_assignments` (class/subject/section/semester)
- `student_enrollments`, `student_promotions`, `student_transfers`
- `classrooms`, `timetable` (with conflict-detection fields)
- `lesson_plans`, `annual_plans`, `weekly_plans`
- `staff`, `employee_documents`, `leave_requests`, `payroll`, `expenses`, `income`
- `assessment_types`, `question_bank`
- `examinations`, `examination_questions`, `exam_attempts`, `exam_answers`
- `marks`, `grade_scales`
- `report_cards`
- `invoices`, `invoice_items`
- `payments` (with provider support), `payment_providers`, `payment_transactions`, `payment_webhooks`
- `receipts`, `refunds`
- `library_books`, `book_categories`, `book_issues`, `library_fines`
- `student_documents`, `student_id_cards`
- `audit_logs`, `system_settings`
- `announcements` (enhanced), `notifications` (enhanced), `messages`

Existing tables and records are preserved (`CREATE TABLE IF NOT EXISTS`, `INSERT IGNORE`).

---

## Features by Role

### Owner
Overall school statistics, total students/teachers/staff, income & expenditure, outstanding fees, financial summaries, academic & teacher performance reports, user & role management, system configuration, backup & restore, audit logs, school-wide reports, financial approval.

### Administration / Admin
Student registration & admission, user management, academic year/grade/subject management, class capacity, teacher assignments, parent management, student promotion/transfer/archive, announcements, school settings, ID cards, QR codes, attendance & examination monitoring, report generation.

### Director
Overall academic monitoring, teacher & student performance monitoring, annual/semester plans, lesson plans, weekly progress, examination monitoring, class/teacher attendance, student discipline, academic analysis, announcements, approval of academic activities, printable reports.

### Vice Director
Teacher supervision, classroom monitoring, lesson plan & annual plan review, weekly plan monitoring, syllabus coverage, teacher & student attendance, examination supervision, classroom observation, academic performance, discipline, follow-up reports.

### HR Manager
Employee registration & profiles, contracts, qualifications, documents, staff attendance, leave management & approval, payroll preparation, salary history, performance evaluation, promotion, termination, ID cards, monthly HR reports.

### Accountant
Student fee management, fee structures by grade, tuition/registration/transport/exam fees, discounts & scholarships, payment history, outstanding balances, invoices, receipts, bank transactions, cash register, daily/monthly financial reports, income & expenditure, reconciliation, payroll records, financial statements, payment approvals.

### Cashier
Search student, verify info, generate invoices, receive cash/bank/online payments, print/reprint receipts, payment history, daily cash collection, payment balance, cash closing report. Restricted — no unauthorized financial modifications.

### Registrar
New student applications, admission exams, entrance results, registration, parent info, previous school, documents, photo upload, ID generation, grade/section assignment, transfers, withdrawal, promotion, records, registration reports.

### Academic Officer
Academic calendar, curriculum, grade/section management, subject & teacher assignments, class timetable, examination schedules, assessment management, grade configuration, marks monitoring, report card verification, roster preparation, academic analysis, semester/year closing.

### Teacher
Assigned classes & subjects, my students, timetable, daily/period attendance, attendance history, annual/semester/weekly/daily lesson plans, teaching progress, classwork/homework/assignments, submissions, online exams, question bank, marks entry, results, performance, conduct evaluation, report card prep, roster, comments, parent communication, download/print reports.

### Student
Profile, ID card, classes, subjects, timetable, attendance, homework, classwork, assignments, online exams (with timer), results, subject marks, semester/annual report cards, progress, conduct, announcements, messages, fee statements, payment history, downloadable materials.

### Parent
Multiple children, child profiles, attendance, performance, results, report cards, homework monitoring, teacher communication, announcements, fee statements, outstanding payments, online payments, receipts, discipline notifications, meeting schedules.

### Librarian
Book registration, categories, ISBN, inventory, issue/return, due dates, overdue, borrower history, fines, reports, search & filter.

### Staff
Profile, attendance, schedule, leave applications & status, salary info, notices, messages, ID card, documents.

---

## Core Modules

- **Academic:** grades, classes, sections, subjects, curricula, enrollments, promotions, transfers
- **Examinations:** exam creation, timetable, question bank, online attempts, automatic marking, marks entry with audit, result publication
- **Report Cards:** per-student/per-term report cards, rosters, transcripts, print-ready layouts, CSV export
- **Finance:** fee structures, invoices, payments, receipts, refunds, payment providers (Telebirr, CBE, Awash — sandbox only until live credentials available), transaction audit trail
- **Attendance:** student, teacher, staff; daily/monthly; late, absent, excused; percentage; QR support
- **Timetable:** grade/section/teacher/subject-based, classroom assignment, conflict detection (double-booking prevention), printable
- **Admissions:** application, entrance exam, registration, parent link, documents, photo, ID card, grade/section assignment
- **Communication:** internal messaging, teacher-parent, announcements, notification center, read/unread
- **HRM:** employees, profiles, contracts, attendance, leave, payroll, performance, promotion, termination
- **Library:** books, categories, ISBN, issues, returns, fines, history
- **Reports Center:** filters (year, term, class, section, subject, date range), table view, CSV export, print-friendly

---

## Reports Center

`admin/reports.php` — report types: Student Roster, Attendance, Marks & Results, Fees & Payments, Report Cards.
Filters: academic year, term, class, section, subject, date range. Export: CSV (native), Print (`@media print`). PDF/Excel export requires PhpSpreadsheet/dompdf (install via composer if desired).

---

## Design System

- Collapsible role-based sidebar, top bar with global search, notification bell, profile menu, dark/light mode toggle
- Breadcrumbs, stat cards, data tables, badges, alerts, toasts, empty states, modal dialogs, confirmation dialogs
- Mobile-first: drawer sidebar + bottom nav on small screens
- Every role sees only permitted menu items
- One shared design system with role-specific navigation; consistent colors (#1E3A8A primary, #2563EB secondary, #F59E0B accent)

---

## Security

- Password hashing (`password_hash`/`password_verify`), session management & regeneration, CSRF protection (`includes/csrf.php`), SQL injection prevention (prepared statements everywhere), XSS protection (`htmlspecialchars` output escaping), input validation, file upload validation, audit logging (`audit_logs`), login history, account activation/deactivation, unauthorized access protection via `Auth::requireRole()`.
- Logging out one user does not prevent another from logging in. Users cannot access another role's dashboard by URL manipulation.

---

## Running Tests

```bash
php tests/run_tests.php
```

Covers: grading scale (A–F), grade points, attendance rate, invoice balance math, CSRF token validation, permission checks, role hierarchy.

**Last run: 43 passed, 0 failed.**

---

## Online Payments

A secure payment gateway integration layer supports Telebirr, CBE Birr, Awash Bank, and others. **Live transactions are NOT enabled** until official API credentials and provider documentation are provided. Providers are seeded in `sandbox`/`disabled` mode. Cash and Bank Transfer are `live`. Payments are never marked successful on browser redirect alone — webhook verification + immutable transaction logs are used.

---

## Notes

- Existing legacy pages (e.g. `admin/dashboard.php`, `common.php` sidebar) remain untouched and functional.
- Modern pages live alongside: `admin/modern_dashboard.php`, `teacher/dashboard.php`, etc.
- No composer/package.json — all frontend libs loaded by CDN in `styles.php`.
- All forms use prepared statements, CSRF tokens, and server-side validation.
