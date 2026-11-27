# EPay Management System

**National Electronic Bursary Application and Management Platform**

EPay is an academic demonstration prototype for digitizing bursary applications and administration in Kenya. It is not an officially deployed government system.

## Current implementation

- Native PHP 8.2, PDO, MySQL/MariaDB, HTML, CSS and vanilla JavaScript.
- Shared responsive dashboard sidebar with desktop collapse, mobile drawer, overlay, keyboard controls and saved desktop preference.
- Student profile/location editing and location-matched bursary programme browsing.
- Student application submission, programme-required document uploads, status history and owner-only document downloads.
- Reviewer assignment-scoped queues, stage reviews, comments and recommendations.
- Administrator application decisions, reviewer assignments, allocation records and database-backed reports.
- Administrator bursary programme, application-period, eligibility, geographic-scope and budget configuration.
- System administrator user/role updates, non-secret settings and audit/security activity views.

Application documents are stored under `storage/private/uploads/`, outside the public document root. The application does not transfer money.

## Requirements and local setup

- PHP 8.2 or newer with `pdo_mysql` and `fileinfo`
- XAMPP MariaDB/MySQL (start and manage it yourself through XAMPP)
- No package manager, paid API or external service is required

1. Copy `.env.example` to `.env` and set the local database host, port, name, username and password. Never commit `.env`.
2. Read the [database setup guide](./database/README.md). Do not apply migrations to an existing database until its history is checked and backed up. EPay does not start, stop, reset or reconfigure database services.
3. Configure the web server document root as `public/`.
4. From the project root, run `php -S 127.0.0.1:8000 -t public` and open `http://127.0.0.1:8000`.

The database migration runner and fictional sample data are separate operations. Seeded demo accounts are inactive and have no usable passwords.

## Codespaces verification

EPay can be developed and tested in GitHub Codespaces with the same native PHP stack:

1. Install the PHP MySQL extension and MariaDB only in the disposable Codespace environment.
2. Copy `.env.example` to `.env` and set a dedicated test database, user, and password. Never point this test environment at production or personal data.
3. Create and use a test database with `utf8mb4` so migrations can be validated safely.
4. Run `php -d extension=/usr/lib/php/20230831/pdo_mysql.so database/migrate.php --dry-run`.
5. Run migrations only against the reviewed disposable database.
6. Start the application with `php -d extension=/usr/lib/php/20230831/pdo_mysql.so -S 0.0.0.0:8000 -t public`.

The first PHP 8.3/MariaDB 10.11 Codespaces verification applied migrations 01 through 08 successfully and loaded only fictional seed data. Database-backed student/reviewer/administrator workflow testing and browser automation should continue through the same disposable environment.

## Getting a local demonstration ready

1. Register a student account, sign in, and set its county and (for NG-CDF programmes) constituency under **My Profile**.
2. An authorized local database administrator must ensure there is at least one active system administrator account. For a fresh academic database only, register your own account, then promote that account using phpMyAdmin or an equivalent trusted database tool; do not promote a shared or real user's account. The application does not create an initial privileged account or provide a default password.
3. Use the existing schema/sample records or a reviewed, authorized database setup to provide an active programme, a current application period, its required documents, and reviewer workflow stages. Programme and application-period management screens are not implemented yet.
4. As system administrator, activate and assign a reviewer role. As administrator, assign one active reviewer to each reviewer workflow stage.
5. Test the student submission, reviewer recommendation, administrator decision and allocation-record steps described below.

## Routes

| Role | Route | Purpose |
|---|---|---|
| Student | `/programmes` | Browse matching current/upcoming programme periods |
| Student | `/profile` | Update education and location details |
| Student | `/applications` | View submitted applications and status |
| Student | `/applications/new?period_id=ID` | Submit an application and required files |
| Reviewer | `/review/assigned` | View applications at assigned workflow stages |
| Reviewer | `/review/history` | View completed reviews |
| Administrator | `/admin/applications` | Record approve/reject decisions for verified/recommended applications |
| Administrator | `/admin/reviewers` | Assign or deactivate a reviewer per workflow stage |
| Administrator | `/admin/allocations` | Record allocations for approved applications (no transfer) |
| Administrator | `/admin/reports` | View database-backed application counts |
| System administrator | `/system/users` | Manage account roles and active state |
| System administrator | `/system/settings` | Edit existing non-secret setting values |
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

PHP syntax checks can be run with `C:\xampp\php\php.exe -l <file>`. Route/database behavior must be checked against a correctly configured local MariaDB instance; this work did not connect to or change a database.

## Incomplete or constrained features

- Programme editing after creation and required-document editing are not implemented; create programmes and periods through `/admin/programmes`, seed or otherwise configure the remaining metadata through an authorized setup process.
- A reviewer stage is configured for one active reviewer. Multi-reviewer consensus is not implemented.
- Student correction/resubmission for `incomplete` or `returned` applications is not implemented.
- Failed-login event monitoring is not instrumented; the Security Activity page displays existing audit events only.
- Notifications, appeals, support, role-permission matrices, and profile editing for non-students are not implemented.
- No authenticated routes or browser/database integration tests were run in this environment.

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
