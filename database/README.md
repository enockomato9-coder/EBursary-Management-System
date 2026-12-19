# EBursary database setup

This guide is for a local XAMPP/MariaDB demonstration database. The SQL scripts do not start, stop, drop, or reset a database. Do not run these steps against a database containing data you need unless you have a verified backup and have reviewed its migration history.

## Requirements

- XAMPP's PHP CLI (PHP 8.2 recommended) with `pdo_mysql`
- XAMPP's MariaDB/MySQL service, started manually when you are ready
- MariaDB 10.2.1 or newer for enforced `CHECK` constraints

Check the bundled server version with `SELECT VERSION();`. The migrations use InnoDB, `utf8mb4`, and MariaDB-compatible enums and constraints; they do not depend on MySQL-only collations or MySQL JSON behavior.

## Initialize a new local database

1. Copy the project-root `.env.example` to `.env`. Configure `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USERNAME`, and `DB_PASSWORD` for your local database. The default database name is `ebursary_management`. Keep `.env` private and untracked.
2. Start the database service from the XAMPP Control Panel yourself. The application and scripts do not manage the service.
3. Open phpMyAdmin, select the SQL tab, and execute [`00_database.sql`](./00_database.sql). It uses `CREATE DATABASE IF NOT EXISTS` and does not drop existing databases. If you choose a custom `DB_NAME`, edit this initialization script and the `USE` statement to match.
4. In phpMyAdmin, create a dedicated local database user for this schema and grant only the privileges needed for schema creation/alteration and normal database operations. Set the credentials in `.env`; do not rely on an empty password outside a disposable local environment.
5. From the project root, check migration filenames and SQL parsing without connecting to a server:

   ```powershell
   C:\xampp\php\php.exe database\migrate.php --dry-run
   ```

6. After confirming `.env` points to the intended database, apply the schema:

   ```powershell
   C:\xampp\php\php.exe database\migrate.php
   ```

   The runner applies `01_...sql` onward in order. It records each migration name, SHA-256 checksum, and status in `schema_migrations`. Applied files cannot be silently edited or rerun. A named database lock prevents two migration runners from applying concurrently.
7. To add the fictional sample records, use phpMyAdmin with `ebursary_management` selected and import [`seed_demo.sql`](./seed_demo.sql). The seed uses stable demo identifiers and upserts so it can be re-imported without duplicating its records.

## Existing databases and recovery

- The runner refuses to initialize migration tracking if it finds existing tables without a `schema_migrations` table. It does this before creating the tracking table or altering application tables. Do not delete the database or its tables to bypass this safeguard.
- If older EBursary scripts were already run manually, stop and compare their schema with the current migrations. Establishing a baseline or adapting existing data requires a reviewed, database-specific migration plan; this project does not guess which scripts were previously applied.
- MariaDB DDL commonly commits implicitly. If a migration fails partway through, the runner marks it `failed` and will not rerun it. Inspect the error and actual schema, back up first, then plan a targeted repair. Do not delete a tracking row or rerun a partial migration blindly.
- Once a migration is recorded as applied, leave that SQL file unchanged. Add a new numbered migration for future schema changes; checksum mismatch causes the runner to stop before applying pending migrations.
- `00_database.sql` is a one-time database initializer and is intentionally outside the numbered migration tracker.

## Demo data and privacy

`seed_demo.sql` is labelled fictional. It uses `.test` email addresses, `DEMO-` application/admission identifiers, made-up institution names, and no phone numbers or real personal information. Seed users are inactive and have an invalid placeholder password hash; they cannot authenticate. No usable demo passwords are provided.

The seed creates programmes, periods, workflow stages, reviewer assignments, document requirements, applications, status history, and review examples. It creates requirement metadata only; it does not create uploaded files. Uploaded documents must remain under the project's private storage directory, never in the public document root.

## Schema and security notes

- Migration 09 adds optional programme-level and period-level budgets. Programme, period, eligibility and required-document configuration is available to authorized administrators through `/admin/programmes`.
- Migration 10 adds application-level personal, residence, guardian, education, financial, progress and snapshot tables. Migration 11 adds persisted draft form data. Neither migration changes previously applied migration files.
- Migration 12 adds private conversations, participants/read cursors, messages and attachment metadata. Migration 13 adds `users.deleted_at`, which existing authentication and account-management controllers already use. Review existing schema state before applying either migration; the runner refuses checksum changes to applied files.
- Migration 14 adds a review-cycle number to applications and reviews so document corrections can be reviewed again without losing earlier review records.
- Migration 15 adds student complaint/appeal case records and status history, with case conversations linked to the private messaging schema.
- Migration 16 adds persistent system announcements; publication creates in-app notifications for the selected audience.
- Migration 17 adds the Kenya country root, official county/constituency/ward code fields, direct ward-to-county ancestry, and composite location constraints on application residences. It does not delete or renumber existing geographic records.
- Application-period availability is derived from its opening and closing dates rather than stored as a second, potentially stale status.
- Workflow stages are the canonical workflow definition; the former JSON workflow configuration and free-text review stage duplicate have been removed.
- Applications reference student profiles, and composite location constraints prevent a student's county, constituency, and ward from disagreeing.
- A review must reference a reviewer assigned to that workflow stage. The application layer must still enforce that the assigned user's account role matches the stage's configured role and that the stage belongs to the application's programme.
- `password_hash` is for password hashes only. Seed users are disabled with invalid placeholder hashes.
- Keep uploaded-file paths relative to private storage. Validate file contents and size in PHP; database metadata alone does not make uploads safe.
- Do not put credentials, full uploaded document contents, or unnecessary personal data in `system_settings` or `audit_logs`. Restrict access to those tables and define retention rules before production use.

## Migration 07 compatibility

Migration `07_scope_reviewer_assignments.sql` was verified against MariaDB 10.11.14 in a fresh Codespaces test database.

MariaDB rejected the original location-chain and programme-scope `CHECK` expressions. Migration 07 now:

- Adds explicit composite indexes for student location foreign keys.
- Adds composite foreign keys for county/constituency/ward location chains.
- Adds an application-period closing-date `CHECK`.
- Creates stage-level reviewer assignments.
- Replaces the review-stage foreign key with the assignment composite key.

Location scope is also enforced by application-layer validation and role/assignment checks. The migration does not depend on unsupported `OR`/`IS NULL` `CHECK` expressions.

For a database where migration 07 is recorded `failed`, inspect the existing schema before recovery. Do not delete the migration tracking row or rerun partial DDL blindly. Back up the database and use a database-specific repair plan.

## Kenyan electoral geography (migration 17)

The project vendors the pinned records from
[`nicanor-korir/kenya-regions`](https://github.com/nicanor-korir/kenya-regions),
commit `7d6ed81ef158392137a983240499019ce074e229`. Review
[`data/kenya-regions/SOURCE.md`](./data/kenya-regions/SOURCE.md) for IEBC/OCHA
provenance, MIT attribution, distinct official/ISO/P-code schemes, and the 27
unresolved source conflicts. The imported hierarchy is electoral counties,
constituencies and County Assembly wards—not administrative sub-counties.

Before migration 17 on an existing database, take and verify a backup and run
this read-only preflight. It identifies application residence rows whose
existing county, constituency and ward references would violate the composite
constraints. A nonzero result must be investigated and handled through a
reviewed, database-specific migration; do not delete or silently rewrite those
application records to make the migration pass.

```sql
SELECT COUNT(*) AS inconsistent_application_residences
FROM application_residences r
LEFT JOIN constituencies co ON co.id = r.constituency_id
LEFT JOIN wards w ON w.id = r.ward_id
WHERE
    (r.constituency_id IS NOT NULL AND r.county_id IS NOT NULL
     AND (co.id IS NULL OR co.county_id <> r.county_id))
 OR (r.ward_id IS NOT NULL
     AND (r.county_id IS NULL OR r.constituency_id IS NULL
          OR co.id IS NULL OR w.id IS NULL
          OR co.county_id <> r.county_id
          OR w.constituency_id <> r.constituency_id));
```

In a disposable reviewed development/test database, first inspect migration
history, run `php database/migrate.php --dry-run`, then apply pending
migrations. Import the geography with:

```sh
php database/import_kenya_geography.php
```

The import uses a transaction, prepared statements and an idempotent
source-code/name matching strategy. It adopts existing matching rows without
changing their IDs, updates their canonical source attributes, and never
deletes unmatched rows. It fails and rolls back unless the database contains
exactly 47 counties, 290 constituencies and 1,450 wards with complete unique
codes, valid country/county/constituency ancestry, and the expected number of
children for every parent. Unmatched existing geography is reported by the
exact-count failure and must be reviewed rather than removed.

After import, verify the results directly:

```sql
SELECT
    (SELECT COUNT(*) FROM counties) AS counties,
    (SELECT COUNT(*) FROM constituencies) AS constituencies,
    (SELECT COUNT(*) FROM wards) AS wards;

SELECT COUNT(*) AS invalid_ward_ancestry
FROM wards w
JOIN constituencies co ON co.id = w.constituency_id
WHERE w.county_id <> co.county_id;
```

The expected results are `47`, `290`, `1450`, and `0`. The importer reports
the 27 source disagreements without resolving them; the preserved records and
conflict list remain available under `database/data/kenya-regions/`.

The database-independent importer, relationship, preservation, idempotency,
student-form and administrative-filter checks run with:

```sh
php tests/kenyan_geography_importer.php
```

This SQLite fixture test does not apply the MariaDB migration or confirm counts
in a configured application database.
