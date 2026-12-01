# EPay Project Audit

Audit date: 2026-11-30
Repository: `enockomato9-coder/EPay`
Branch: `epay-final-completion`

## Architecture

EPay remains a native PHP 8.2+ / PDO / MariaDB application. `public/index.php`
is the front controller, `app/Core/Router.php` dispatches exact routes, and the
numbered SQL migrations define the schema. Private student documents are kept
under `storage/private/uploads/`, outside the public document root. This is an
academic demonstration prototype, not a deployed government service; it does
not transfer funds.

## Implemented workflows

- Student registration, login, profile and location updates, matching
  programmes, application submission, status history and owner-only document
  access.
- Reviewer stage assignments, assigned queues, review records, recommendations,
  history and assignment-authorized document downloads.
- Administrator programme, period, eligibility, budget and required-document
  configuration; reviewer assignment; application decisions; allocation
  records; and database-backed reports.
- System administrator user search, account creation and updates, forced
  password changes, audit/security views, application oversight, and non-secret
  settings.
- User-scoped notifications for submissions, reviews, decisions and allocations;
  notifications can be marked read with CSRF protection.
- Purple, white and gold application styling; desktop sidebar collapse,
  mobile drawer, overlay and keyboard controls.
- Apache front-controller rewrite rules in `public/.htaccess`. In Codespaces,
  the PHP development server must use `-t public`.

## Environment and database verification

- PHP CLI 8.3.33; loaded config `/opt/php/8.3.33/ini/php.ini`.
- The host already had the PHP 8.3 MySQL extension package. The matching
  `pdo_mysql.so` was enabled for this PHP ABI, and `php -m` showed both `PDO`
  and `pdo_mysql`.
- An actual PHP PDO connection succeeded against an isolated MariaDB 10.11.14
  instance on port 3307.
- Migrations 01 through 09 were applied in order to a freshly created,
  disposable `epay_test` database. The fictional `database/seed_demo.sql` data
  loaded successfully.
- Schema inspection found 18 tables, 29 foreign keys, both new budget columns,
  and the expected application/status indexes. The migration runner was also
  run in dry-run mode after schema application.
- Test accounts were fictional seed accounts with disposable test passwords.
  `.env` is ignored and was not committed.

## HTTP and workflow test results

Using `php -S 0.0.0.0:8000 -t public`, the app returned 200 for `/login`,
`/register`, the CSS assets and authenticated role pages; `/` redirected to
`/login`; an unknown route returned 404; and an unauthenticated administrator
request redirected to login. The initial port 8000 404 was because no web server
was listening. Once started with the correct document root, local HTTP routes
responded normally.

Across the workflow and focused follow-up HTTP checks, 67 assertions passed.
Four final administrator input-validation assertions and three uniqueness
checks also passed, bringing the documented total to 74:

- Registration, login, profile updates, location-matched programme discovery,
  programme details, application submission and tracking.
- Valid PDF upload, student-owned download, no public static access to private
  storage, and rejection of other students' application/document requests.
- Assigned reviewer access, document download, recommendation, and denial of
  an unassigned reviewer's access.
- Administrator decision, allocation, programme creation and editing, period
  creation and editing, document-requirement creation and editing, reviewer
  assignment and reports.
- System administrator search/filter, account details, oversight/audit/settings
  routes, account creation, one-time temporary password, forced password
  change, account role update and non-secret setting creation.
- Workflow notifications, mark-read, invalid CSRF rejection, cross-account
  notification denial, logout/session termination, impossible date rejection,
  and protection against changing the geographic scope of a programme with
  existing applications.
- Malformed programme, period and document-requirement IDs are rejected, and a
  document requirement cannot reference a nonexistent programme.
- Duplicate programme, period and document-requirement inserts return conflict
  responses instead of generic server errors.
- Database records confirmed the submitted → recommended → approved → allocated
  history, associated review and audit events, and four notification records.

An initial integration attempt exposed a null-reference TypeError when first
opening a student's profile. Location loading was changed to return initialized
arrays; the subsequent profile and application workflow checks passed. One
early system-user test assertion expected usernames to be displayed in the
table; it was corrected to check the displayed full name. The system-user
filtering and remaining checks then passed.

The Codespaces forwarded port hostname redirected the unauthenticated shell
request to the GitHub Codespaces sign-in page. The application itself was
verified locally on the forwarded listener. Browser automation was unavailable
(no browser executable or Playwright/Puppeteer package was installed), so no
visual screenshot or mobile-device rendering test is claimed.

Changed PHP files passed `php -l`; `database/migrate.php --dry-run` validated
migrations 01 through 09; and `git diff --check` passed.

## Remaining constraints

- Email/push notification delivery and failed-login event monitoring are not
  implemented; notifications are in-app only.
- Administrator access is role-wide: the schema has reviewer-stage assignments
  but no administrator county/constituency scope assignment. County-specific
  administrator authorization must be added before production use.
- Reviewer workflow supports one active reviewer per stage; consensus review
  is not implemented. The administrator records a decision after reviewer
  recommendations.
- Non-student profile editing, password recovery and a granular role-permission
  matrix are not implemented.
- Browser-level responsive checks were not available. Manual sidebar
  interaction and XAMPP/Apache behavior still need visual confirmation.
- Migrations 10 through 17 and their complete database-backed workflows still
  require verification against an isolated MariaDB/MySQL database. The older
  01–09 verification below is not evidence that these later migrations ran.

## Handover

See the README's **Local XAMPP handover** section and `database/README.md` for
the exact database setup, migration, seed and first-system-administrator steps.
Never apply migrations to an important existing database without a verified
backup and migration-history review.

## Follow-up completion work (2026-11-30)

- Added migration 11 to add `application_progress.draft_data`; migration 10
  created the progress table but did not include this column even though the
  draft controller depended on it.
- Implemented final student submission with server-side validation, county /
  constituency / ward relationship validation, required-document checks,
  versioned submission snapshot, status history, audit logging, and student /
  assigned-reviewer notifications.
- Enabled secure document upload and replacement from draft save and final
  submission. Files are stored outside the public directory with randomized
  names and server-detected MIME checks.
- Restored saved values and existing upload indicators when reopening a draft.
- `php -l` passed for all PHP files under `app/` and `database/`.
- `php database/migrate.php --dry-run` validated migrations 01 through 11.
- `git diff --check` passed.
- This Codespace's PHP runtime lacks `pdo_mysql`, and no configured disposable
  database connection was available. Database migration application and
  database-backed/browser end-to-end tests were therefore not run for this
  follow-up.

## Messaging implementation (2026-11-30)

- Added migration 12 for conversations, participants/read cursors, messages,
  and private attachment metadata.
- Added private inbox/sent views, conversation threads, replies, attachment
  downloads, per-conversation unread counts/read tracking, and in-app
  notifications.
- Direct messages are authorized by role and existing relationships: students
  may message peers at the same institution and staff connected by application
  assignments; reviewers may message students in their assignment scope;
  administrators may message active accounts. Students may open support
  requests with active administrators/system administrators; participants can
  close requests.
- Attachments are constrained by allowlisted extension and server-detected
  MIME type, 10 MB total per message, randomized filenames and private storage.
- Added migration 13 to provide `users.deleted_at`; existing authentication
  and account-management paths referenced this field without a migration.
- PHP syntax checks, migration dry-run, whitespace checks, and SQLite-backed
  authorization/inbox/unread/thread/read-cursor checks passed.
- Attachment transfer through HTTP and MySQL application of migrations 12–13
  remain unverified in this environment because `pdo_mysql` is unavailable.
- Added migration 14 and reviewer/student correction flow: reviewers can request
  missing information or files; students can save corrections and resubmit even
  after the original application period closes; the application review cycle
  increments so assigned reviewers can review again while all earlier reviews
  remain in history.
- SQLite-backed checks verified an initial stage assignment, the pause while
  an application is incomplete, and reopening the same stage in a later cycle.

## Complaints and appeals follow-up (2026-11-30)

- Added migration 15 for student complaints and appeals, staff assignment,
  status history, response notes, and a linked private conversation.
- Students can open complaints, appeal only their own rejected applications,
  and view case history. Duplicate open appeals for the same application are
  rejected. Case submission creates a staff notification and audit event.
- Administrators and system administrators have a prioritized queue, can
  update status and assignee, and send a notification and conversation reply
  with each update. Reviewer accounts do not have access to the case queue.
- SQLite-backed workflow checks passed for appeal creation, assignment,
  conversation participants, first message, case history, notification and
  audit record. Student and administrator case views rendered their case
  history, associated application and linked conversation.
- PHP syntax checks passed for application and migration PHP files;
  `php database/migrate.php --dry-run` parsed migrations 01 through 15; and
  `git diff --check` passed.
- This runtime exposes `PDO` and `pdo_sqlite`, but not `pdo_mysql` or a local
  MariaDB/MySQL server. Migration 15 was not applied to MySQL and staff
  case-update transactions, browser interactions and attachment transfer
  remain unverified against the live database driver.
- At the time of this earlier audit, a suitable nationwide dataset had not yet
  been found. The dataset, provenance and importer status are documented in the
  later Kenyan geography follow-up below.
- The [official IEBC website](https://www.iebc.or.ke/) links a document titled
  [Physical Locations of Constituency Offices in Kenya (290 Constituencies)](https://www.iebc.or.ke/docs/Physical_Locations_of_Constituency_Offices_in_Kenya_290_Constituencies.pdf).
  This supports the constituency count but is an office-location document,
  not a verified county/constituency/ward boundary dataset; no geography was
  imported from it.
- IEBC's [Boundary Delimitation resource page](https://www.iebc.or.ke/resources/?Boundary_Delimitation)
  lists the Final Report on the First Review relating to constituency and ward
  boundaries. Its summary includes a table of ward totals by county, but not
  the complete list of ward names and their constituency relationships needed
  for the application lookup. A third-party extractor references
  `api.iebc.or.ke/geojson/`; that subdomain did not resolve during this
  follow-up, so it was not treated as an accessible or independently validated
  data source.

## Student deadline and eligibility follow-up (2026-11-30)

- Added a deadline view with opening/closing dates and days remaining, using
  the student's location-matched active programme periods.
- Added a preliminary eligibility view that explicitly separates automated
  county/constituency and date checks from programme-specific free-text
  criteria, which require manual review.
- Updated the student sidebar to link directly to the deadline and eligibility
  pages. Shared CSS palette tokens now use the requested `#3B176D` and
  `#7138C8` purples.
- Database-backed validation and browser rendering for these views remain
  pending; this runtime still has SQLite only.
- Enabled system administrators to use the administrator programme/workflow
  and reviewer-assignment configuration screens, and replaced the disabled
  system-navigation placeholder with those working routes.

## System announcements follow-up (2026-11-30)

- Added migration 16 for persisted announcements and a system-administrator
  publishing/history page.
- System administrators can target all active accounts or one role. The
  operation transactionally stores the announcement, creates in-app
  notifications, and records an audit event; inactive and soft-deleted
  accounts are excluded. Email and push delivery remain unavailable.
- SQLite-backed tests passed for role targeting, all-active broadcast,
  publication history persistence, excluded accounts and audit records.
- `php -l` passed for all application and migration PHP files, the migration
  dry-run parsed migrations 01 through 16, and `git diff --check` passed.
- MySQL migration application and browser-level announcement delivery remain
  unverified because this runtime lacks `pdo_mysql` and a database server.

## Kenyan electoral geography follow-up

- Vendored source records for Kenya, counties, constituencies and wards from
  `nicanor-korir/kenya-regions` at commit
  `7d6ed81ef158392137a983240499019ce074e229`, including its MIT licence,
  source notes, the IEBC hierarchy CSV and the original 27-conflict report.
  See [`database/data/kenya-regions/SOURCE.md`](../database/data/kenya-regions/SOURCE.md).
- Added forward-only migration 17. It creates the Kenya country root, adds
  text official-code, ISO and P-code fields, records county ancestry on wards,
  and adds composite foreign keys for ward and application-residence lineage.
  Existing location IDs and application records are not deleted or renumbered.
- Added a transactional, prepared-statement importer. It matches existing
  geographic rows by source codes, p-codes, canonical names and published
  aliases; keeps matching row IDs; refuses to delete unmatched rows; and
  validates exact totals, unique codes, all parent relationships and per-parent
  child counts before commit.
- Connected the hierarchy to student registration, profile editing and
  application draft/correction forms. Server-side checks now validate
  constituency→county and ward→constituency→county relationships, including on
  draft saves. Administrator application/report views filter by dependent
  geographic selections; reviewer, administrator and national oversight views
  display application residence names.
- `php tests/kenyan_geography_importer.php` passed against an isolated
  in-memory SQLite fixture. It imported 47/290/1,450 records, verified
  ancestry and 27 unresolved conflicts, preserved existing Nairobi/profile/
  application IDs, passed a second import without duplication, and confirmed
  rollback when an unmatched legacy county prevented exact counts. It also
  accepted a valid application geography and rejected wrong-parent draft and
  submission locations.
- The same fixture exercised the administrator application-list and report
  controllers with a county→constituency→ward filter, verifying the returned
  application, student, and rendered location report.
  Registration and profile templates were rendered with dependent selections
  and their county/constituency data bindings checked; registration's server
  validator accepted valid ancestry and rejected a mismatched chain.
- Pinned JSON/CSV code-and-parent consistency checks, SHA-256 verification,
  PHP syntax checks for changed PHP files, `php database/migrate.php --dry-run`
  (migrations 01–17), and `git diff --check` passed.
- The actual import and migration have **not** been run against MariaDB/MySQL
  in this Codespace: PHP has SQLite support but no `pdo_mysql` extension or
  database server. Do not claim a live database has the nationwide counts
  until the documented migration and importer are run on a reviewed disposable
  MySQL/MariaDB database and the SQL count/ancestry checks are verified.
- The import CLI was checked and stopped before connecting because `pdo_mysql`
  is unavailable. Migration 17's dry-run only verifies SQL parsing; it does not
  apply the DDL or verify live-database records.
- The reference's structured JSON names are used as published; the source CSV
  is cross-checked for code coverage and parent codes. Differences in names
  are not locally reconciled. The 27 disagreements against the IEBC boundary
  cross-check remain explicitly recorded and unresolved.
