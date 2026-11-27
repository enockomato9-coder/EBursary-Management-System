# EPay Project Audit

Audit date: 2026-11-27

## Scope and environment

- Repository: `enockomato9-coder/EPay`
- Current branch: `epay-completion`
- Working tree: clean before audit edits
- Development environment: GitHub Codespaces
- PHP CLI: 8.3.33
- Composer: available
- Node.js: 24.22.2
- MariaDB/MySQL server/client: not currently available in the environment
- `.env`: absent; only `.env.example` is present
- No database-backed tests or browser tests were run during the audit

## Architecture

EPay is a native PHP 8 application using:

- `public/index.php` as the front controller
- `app/Core/Router.php` for exact GET/POST route matching
- `app/bootstrap.php` for environment loading, autoloading, configuration, timezone setup, and sessions
- PDO in `app/Database/Connection.php`
- Controllers in `app/Controllers`
- PHP views in `app/Views`
- Numbered SQL migrations and an integrity-checking migration runner in `database/`
- Private upload storage below `storage/private/uploads/`

The application is currently organized consistently enough to complete incrementally without a framework migration.

## Implemented functionality

The existing codebase contains:

- Student, reviewer, administrator, and system-administrator roles
- Student registration and login
- Email-or-username login support
- Password verification, forced password changes, logout, session timeout, and session regeneration
- CSRF tokens on state-changing forms
- Student profile and location editing
- Location-matched programme browsing
- Student application creation and submission
- Required-document uploads
- Owner-only application and private-document access
- Reviewer assigned queues and review history
- Stage-specific reviewer assignment and recommendation submission
- Administrator application decisions and allocation records
- Database-backed administrator reports
- System-administrator account listing, filtering, account updates, and password reset actions
- Non-secret system settings
- Audit and security activity views
- Shared responsive dashboard sidebar and mobile drawer behavior

PHP syntax validation passed for all PHP application and database files checked during the audit.

## Verified in Codespaces

The following checks were completed in this environment:

- PHP 8.3 CLI syntax checks for application, database, route, and view PHP files
- Migration SQL dry-run parsing
- MariaDB 10.11 test-service setup
- All numbered migrations 01 through 08 applied successfully to a fresh disposable database
- Fictional seed SQL loaded into the disposable test database
- PHP development server started on port 8000
- Login page HTTP 200
- Unknown route HTTP 404
- Dashboard CSS HTTP 200
- Ephemeral system-administrator login and session regeneration
- Authenticated HTTP 200 for dashboard, users, account details, application oversight, audit logs, settings, and security routes
- System-administrator account creation POST and redirect
- One-time temporary-password presentation
- Automatic clearing of temporary-password session flash data after first render
- Purple, white, and gold dashboard palette confirmed in the served CSS

### Migration compatibility correction

Migration 07 initially failed under MariaDB 10.11.14. Confirmed root causes:

- MariaDB rejected `CHECK` expressions containing `OR`/`IS NULL` column-chain logic.
- Composite foreign keys also required explicit composite indexes on `student_profiles`.

The migration was corrected to remove unsupported location-chain and programme-scope `CHECK` expressions, retain composite indexes and foreign keys, and keep application-layer validation as the server-side source of truth for those combinations.

The corrected migration sequence passed 01 through 08 in a fresh MariaDB database.

## Confirmed critical defects

### System administration

1. `/system/users/view` calls `SystemAdminController::userDetails()`, but the required `app/Views/system_admin/user_details.php` view does not exist.
2. `/system/application-oversight` calls `SystemAdminController::applicationOversight()`, but no such method exists.
3. `SystemAdminController::recordAudit()` accepts three arguments, but account creation and password reset call it with five arguments. The extra entity-type and details values are not supported by the current method signature.
4. The system users view does not provide the search form, create-account form, password-reset controls, or individual detail links described as required, even though parts of the controller implement those operations.
5. Temporary passwords are placed in session flash data and then cleared while the system users view renders, but the list view does not currently display or provide a one-time presentation flow.

### Routing and pages

1. The router supports exact paths only; all route links and redirects must remain aligned with exact registered paths.
2. The system sidebar includes an application-oversight link to a route that currently throws an invalid method/runtime defect.
3. Disabled and incomplete navigation links are rendered as non-links, but several reviewer, administrator, system-administrator, and student features remain explicitly unavailable.

### Authentication and account management

1. Registration does not support a username, while migration 08 makes usernames available and login accepts both identity types.
2. Account creation is restricted to reviewer and administrator roles, which is appropriate unless account creation policy changes; ordinary forms do not permit system-admin creation.
3. The temporary-password and forced-password-change flow is implemented, but one-time presentation should be reviewed for consistency and browser-session behavior.

## Database and migration findings

- The migration runner is safe-oriented: it refuses existing databases without migration history, validates contiguous migration filenames and checksums, acquires a named lock, and marks migrations failed instead of silently rerunning them.
- No `.env` database configuration exists in the working environment.
- No database service or client is currently available, so migration execution and schema-backed testing remain pending.
- Migration 08 adds optional usernames and forced-password-change state to the `users` table.
- Migration 08 also adds a unique username constraint. Existing applications must provide or safely populate usernames before uniqueness assumptions are considered complete.
- Migration 07 adds geographic constraints and stage-level reviewer assignments. These changes should be validated against the actual database server and existing data before execution.
- Migration 07 was corrected and verified against MariaDB 10.11.14 in Codespaces. Existing databases that previously failed or partially attempted migration 07 require a reviewed schema check before retrying; do not delete migration history or bypass the runner.
- Migrations must not be applied automatically to an existing database. The exact migration runner and backup procedure are already documented in `database/README.md`.
- Seeded accounts are intentionally inactive and contain placeholder password hashes.

## UI and accessibility findings

- The shared dashboard CSS currently uses green variables and comments that describe a green theme; this conflicts with the required established purple, white, and gold identity.
- The shared sidebar does contain desktop collapse and mobile drawer behavior and persists desktop state in browser local storage.
- The sidebar markup requires repair around the account menu: the account menu opening markup is conditional but its closing markup appears to end the PHP condition before the menu links and closing container.
- The sidebar mobile override at 760px appears to conflict with the base fixed-sidebar styling and should be browser-tested as a shared layout rather than page-specific.
- Many tables are wrapped for horizontal overflow, but all workflow pages still need responsive browser verification.
- Several sidebar features are intentionally disabled. They should remain visibly unavailable instead of presenting fabricated behavior.

## Security findings

Positive controls observed:

- PDO prepared statements are used in the database access reviewed
- CSRF tokens protect POST workflows
- Passwords use `password_hash()` and `password_verify()`
- Sessions use strict mode, cookie-only sessions, HttpOnly cookies, Lax SameSite, and Secure cookies over HTTPS
- Session IDs are regenerated after login
- Private application documents are stored outside public document root
- Owner and assignment checks are present in student and reviewer workflows

Audit items requiring implementation or verification:

- Confirm all route handlers enforce active-account and role checks server-side
- Confirm every direct-object route validates ownership or assignment
- Confirm private-file path handling prevents traversal and verifies stored metadata
- Confirm every POST route validates CSRF
- Confirm audit details and actor/target values are complete
- Add failed-login monitoring only if it can be implemented without fake or unreliable events
- Run browser-level and database-level security tests inside Codespaces

## Missing or incomplete features

- System-administrator individual account details view
- System-administrator application oversight view
- Complete system user search/filter/create/reset/detail UI
- Required-document editing remains constrained to database/setup configuration
- Programme budget and eligibility editing UI
- Student correction/resubmission workflow
- Notifications, appeals, support, and role-permission matrices
- Profile editing UI for non-student accounts
- Multi-reviewer consensus
- Actual notifications and failed-login event streams

## Testing gaps

- No MariaDB/MySQL service is available yet in this Codespaces environment
- `.env` was not committed; verification used a disposable local test configuration
- PHP CLI lacks `pdo_mysql`, so database-backed migration and route execution could not complete in the final verification pass
- No browser test runner or browser is currently part of the existing project
- No route-level automated tests exist
- No automated tests exist for CSRF, authorization, direct-object access, upload restrictions, or migrations
- PHP syntax checks are the only technical validation completed during this audit
- Database-backed workflow testing for student, reviewer, and administrator roles remains to be added and run
- Browser-level sidebar and responsive-layout testing remains to be performed

## Recommended implementation order

1. Repair confirmed critical runtime defects:
   - Add `SystemAdminController::applicationOversight()`
   - Add the missing account-details view
   - Fix system-admin audit recording and one-time password presentation
   - Repair account-menu/sidebar markup
   Status: completed in the audited implementation changes.
2. Install a compatible MariaDB service inside Codespaces and create an isolated test database from `.env.example`.
3. Review migration 08 and the numbered migrations against the test database without touching production or real data.
4. Add database-backed route, authorization, and upload tests.
5. Complete system-administrator user-management UI and account-management flows.
6. Complete administrator programme and period management.
7. Complete student correction/resubmission and remaining constrained workflows.
8. Fix shared sidebar and purple/white/gold theme defects across all pages.
9. Finish security review and browser testing.
10. Update documentation and preserve final verification records.
