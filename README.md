# EBursary Management System

**National Electronic Bursary Application and Management Platform**

EBursary is an academic demonstration prototype for digitizing bursary applications and administration in Kenya. It is not an officially deployed government system.

## UI Preview

These screenshots are rendered from the current dashboard templates and styles using fictional preview names and empty application data. They show the interface only; they are not connected to a live database or real user accounts.

### Student Dashboard

![EBursary student dashboard preview](./docs/screenshots/student-dashboard.png)

### Administrator Dashboard

![EBursary administrator dashboard preview](./docs/screenshots/administrator-dashboard.png)

## Current implementation

- Native PHP 8.2, PDO, MySQL/MariaDB, HTML, CSS and vanilla JavaScript.
- Shared responsive dashboard sidebar with desktop collapse, mobile drawer, overlay, keyboard controls and saved desktop preference.
- Student profile/location editing and location-matched bursary programme browsing.
- Student deadline dashboard and preliminary county/constituency eligibility checks; programme-specific free-text criteria are surfaced for manual confirmation, not auto-interpreted.
- Student application submission, programme-required document uploads, status history and owner-only document downloads.
- Resumable application drafts with persisted form values and private document uploads; server-validated final submission records a versioned application snapshot and workflow history.
- Reviewer assignment-scoped queues, stage reviews, comments and recommendations.
- Reviewer requests for missing documents, student corrections, and resubmission through a new review cycle with prior reviews preserved.
- In-app notifications for application submissions, reviews, decisions and allocations, with owner-scoped read state.
- System-admin announcements stored in the database and delivered as role-targeted in-app notifications.
- Private inbox and sent folders, role-scoped direct/support conversations, message attachments, unread counts, read tracking and notifications.
- Student complaints and rejected-application appeals with staff assignment, private linked conversations, status history, notifications and administrator/system-administrator queues.
- Administrator programme, period, eligibility, required-document, geographic-scope and budget configuration, as well as application decisions, reviewer assignments, allocations and reports.
- System administrator user/role updates, programme/workflow and reviewer-assignment configuration, non-secret settings and audit/security activity views.

Application documents are stored under `storage/private/uploads/`, outside the public document root. The application does not transfer money.

## Requirements and local setup

- PHP 8.2 or newer with `pdo_mysql` and `fileinfo`
- XAMPP MariaDB/MySQL (start and manage it yourself through XAMPP)
- No package manager, paid API or external service is required

1. Copy `.env.example` to `.env` and set the local database host, port, name, username and password. Never commit `.env`.
2. Read the [database setup guide](./database/README.md). Do not apply migrations to an existing database until its history is checked and backed up. EBursary does not start, stop, reset or reconfigure database services.
3. Configure the web server document root as `public/`. Apache deployments need `mod_rewrite` and `AllowOverride All`; [`public/.htaccess`](./public/.htaccess) forwards application routes to the front controller.
4. From the project root, run `php -S 127.0.0.1:8000 -t public` and open `http://127.0.0.1:8000`.

The database migration runner and fictional sample data are separate operations. Seeded demo accounts are inactive and have no usable passwords.

## Local XAMPP handover

1. Install XAMPP with PHP 8.2+ and MariaDB/MySQL. In the XAMPP Control Panel, start Apache and MySQL yourself.
2. Confirm `C:\xampp\php\php.exe -m` lists `PDO`, `pdo_mysql`, and `fileinfo`. If missing, enable the matching extensions in XAMPP's `php.ini` and restart Apache.
3. In phpMyAdmin, execute `database/00_database.sql` to create the `ebursary_management` database with `utf8mb4`. Create a dedicated database user and grant it access to this database; avoid relying on an empty root password.
4. Copy `.env.example` to `.env` and set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USERNAME`, and `DB_PASSWORD` for that database. Keep `.env` private and untracked.
5. From the project root, run `C:\xampp\php\php.exe database\migrate.php --dry-run`, review the output, then run `C:\xampp\php\php.exe database\migrate.php`.
6. With the database selected in phpMyAdmin, import `database/seed_demo.sql` for fictional examples. Seed accounts are inactive and have no usable passwords.
7. For a fresh academic database, register the intended local system-administrator account. Have an authorized database administrator promote only that account, for example:

   ```sql
   UPDATE users
   SET role = 'system_admin', is_active = 1
   WHERE email = 'your-local-admin@example.test';
   ```

   Replace the placeholder with that local account's email. Do not promote shared or real users. The application intentionally has no default privileged credentials.
8. Configure Apache's document root to the repository's `public/` directory, enable `mod_rewrite`, and allow `.htaccess` overrides. Alternatively, run `C:\xampp\php\php.exe -S 127.0.0.1:8000 -t public` from the project root. Open `http://127.0.0.1:8000/login`.
9. As system administrator, create/activate reviewer and administrator accounts. As administrator, create a programme and application period at `/admin/programmes`, configure required documents, then assign a reviewer at `/admin/reviewers`.

## Codespaces verification

EBursary can be developed and tested in GitHub Codespaces with the same native PHP stack:

1. Confirm `php -m` lists both `PDO` and `pdo_mysql`; install/enable the PHP 8.3 MySQL extension only in the disposable Codespace environment if needed.
2. Copy `.env.example` to `.env` and set a dedicated test database, user, and password. Never point this test environment at production or personal data.
3. Create and use a test database with `utf8mb4` so migrations can be validated safely.
4. Run `php database/migrate.php --dry-run`.
5. Run migrations only against the reviewed disposable database.
6. Start the application with `php -S 0.0.0.0:8000 -t public` and forward port 8000. If `/login` returns 404, confirm the PHP server is running with `public/` as its document root; an external private Codespaces URL may also require GitHub sign-in.

The earlier audit applied migrations 01 through 09 to a fresh disposable MariaDB 10.11 database and ran database-backed HTTP workflows. Migrations 10 through 17 have passed SQL dry-run parsing, and the geography importer has SQLite-backed coverage; migrations 10 through 17 still require verification against an isolated MariaDB/MySQL database. See [the project audit](./docs/PROJECT_AUDIT.md) for precise results and remaining limits.

## Getting a local demonstration ready

1. Complete the XAMPP setup above and ensure there is at least one active system administrator account.
2. As system administrator, create or activate reviewer and administrator accounts.
3. As administrator, configure a programme, period, eligibility, budget and required documents at `/admin/programmes`; assign an active reviewer to each reviewer workflow stage.
4. Register a student, update its county/constituency under **My Profile**, submit an application with fictional documents, then test review, decision, allocation-record and in-app notification steps.

## Routes

| Role | Route | Purpose |
|---|---|---|
| Student | `/programmes` | Browse matching current/upcoming programme periods |
| Student | `/eligibility` | Check programme location and application-window match; review descriptive criteria manually |
| Student | `/deadlines` | View opening and closing dates for matching programmes |
| Student | `/profile` | Update education and location details |
| Student | `/applications` | View submitted applications and status |
| Student | `/applications/new?period_id=ID` | Submit an application and required files |
| All active roles | `/notifications` | View in-app notifications and mark them read |
| All active roles | `/messages` | View inbox/sent conversations and start authorized direct messages |
| Student / support staff | `/messages?type=support` | Start a customer support request; participants can reply and close it |
| Conversation participants | `/messages/show?id=ID` | Read/reply to a conversation and download private attachments |
| Student | `/cases` | Submit complaints, appeal rejected applications and follow case history |
| Administrator | `/admin/cases` | Assign and update student cases; responses are saved to the linked conversation |
| System administrator | `/system/cases` | National case oversight and staff assignment |
| Reviewer | `/review/assigned` | View applications at assigned workflow stages |
| Reviewer | `/review/history` | View completed reviews |
| Administrator | `/admin/applications` | Record approve/reject decisions for verified/recommended applications |
| Administrator | `/admin/programmes` | Manage programmes, periods, budgets, eligibility and document requirements |
| Administrator | `/admin/reviewers` | Assign or deactivate a reviewer per workflow stage |
| Administrator | `/admin/allocations` | Record allocations for approved applications (no transfer) |
| Administrator | `/admin/reports` | View database-backed application counts |
| System administrator | `/system/users` | Manage account roles and active state |
| System administrator | `/system/settings` | Edit existing non-secret setting values |
| System administrator | `/system/announcements` | Publish an in-app announcement to all users or a selected role |
| System administrator | `/system/audit-logs` | View recorded audit activity |
| System administrator | `/system/security` | View audited security-relevant activity |

## Manual end-to-end checks

Use only fictional/local accounts and documents.

1. **Sidebar:** Sign in to each available role. On desktop, collapse/expand and navigate to another page; reload and confirm preference persists. At a narrow viewport, open the menu, close it with the overlay, Escape, and a navigation link.
2. **Student:** Register or use an active student account. Set county/constituency in `/profile`. Browse `/programmes`, confirm only matching active/future periods appear, open an active programme, submit a valid requested amount and required test files, then open the saved application and download its document.
3. **Ownership:** While signed in as another student, change the application/document `id` in the URL. The other student's record and private file should not be returned.
4. **Reviewer:** As administrator, assign one active reviewer to the programme's current reviewer stage. Sign in as that reviewer, open `/review/assigned`, download an application document, and submit a recommendation with comments. Confirm the application and status history change, and verify another reviewer cannot access the assignment.
5. **Administrator:** In `/admin/applications`, approve or reject only a verified/recommended application. Record an allocation only for an approved application and confirm it cannot exceed the requested amount. This writes an administrative record only.
6. **System administrator:** Update another account's role/state, inspect audit activity, and edit an existing non-secret setting. Confirm self-role changes and disabling the last active system administrator are rejected.

PHP syntax checks can be run with `C:\xampp\php\php.exe -l <file>`. For local browser verification, use a fresh fictional account set and the dedicated database above.

## Incomplete or constrained features

- A reviewer stage is configured for one active reviewer. Multi-reviewer consensus is not implemented.
- Failed-login event monitoring is not instrumented; the Security Activity page displays existing audit events only.
- Email/push notification delivery, role-permission matrices and non-student profile editing are not implemented.
- Administrator accounts have role-wide access; county/constituency-scoped administrator assignments are not in the current schema.
- Browser automation was not available in the Codespaces environment; see the audit for database and HTTP test results.

The application requires a populated, authoritative county/constituency/ward
lookup before students can complete location selection. The pinned Kenyan
electoral geography source records are vendored under
[`database/data/kenya-regions/`](./database/data/kenya-regions/), with source
attribution, MIT licence, provenance and documented unresolved conflicts.
After reviewing and applying migration 17, import them with:

```sh
php database/migrate.php --dry-run
php database/migrate.php
php database/import_kenya_geography.php
```

The importer preserves internal geographic IDs, validates all 47 counties,
290 electoral constituencies and 1,450 County Assembly wards, and rolls back
if it finds unmatched rows or invalid parent relationships. Back up and inspect
the target database first; do not apply the migration to production without a
reviewed migration history and an approved backup.

## Project structure

```text
app/
  Controllers/      HTTP controllers and role checks
  Core/             Router
  Database/         PDO connection factory
  Models/           Application retrieval model
  Support/          Environment and view helpers
  Views/            Role dashboards, workflows and shared sidebar
config/             Application and database configuration
database/           Numbered MariaDB migrations, runner and fictional seed
public/             Web entry point and public assets only
storage/private/    Private application document storage
```
