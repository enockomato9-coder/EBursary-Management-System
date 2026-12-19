<?php

declare(strict_types=1);

use App\Support\Env;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/Support/Env.php';

/**
 * Split this project's plain SQL migrations without splitting quoted values or comments.
 *
 * @return list<string>
 */
function splitSqlStatements(string $sql): array
{
    $statements = [];
    $statement = '';
    $quote = null;
    $inLineComment = false;
    $inBlockComment = false;
    $length = strlen($sql);

    for ($index = 0; $index < $length; $index++) {
        $character = $sql[$index];
        $next = $index + 1 < $length ? $sql[$index + 1] : '';

        if ($inLineComment) {
            $statement .= $character;
            if ($character === "\n") {
                $inLineComment = false;
            }
            continue;
        }

        if ($inBlockComment) {
            $statement .= $character;
            if ($character === '*' && $next === '/') {
                $statement .= $next;
                $index++;
                $inBlockComment = false;
            }
            continue;
        }

        if ($quote !== null) {
            $statement .= $character;
            if ($character === '\\' && $next !== '') {
                $statement .= $next;
                $index++;
                continue;
            }

            if ($character === $quote) {
                if ($next === $quote) {
                    $statement .= $next;
                    $index++;
                } else {
                    $quote = null;
                }
            }
            continue;
        }

        if ($character === '-' && $next === '-' && isset($sql[$index + 2]) && ord($sql[$index + 2]) <= 32) {
            $statement .= '--';
            $index++;
            $inLineComment = true;
            continue;
        }

        if ($character === '#') {
            $statement .= $character;
            $inLineComment = true;
            continue;
        }

        if ($character === '/' && $next === '*') {
            $statement .= '/*';
            $index++;
            $inBlockComment = true;
            continue;
        }

        if ($character === "'" || $character === '"' || $character === '`') {
            $quote = $character;
            $statement .= $character;
            continue;
        }

        if ($character === ';') {
            $trimmed = trim($statement);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $statement = '';
            continue;
        }

        $statement .= $character;
    }

    if ($quote !== null || $inBlockComment) {
        throw new RuntimeException('A migration contains an unterminated quoted value or block comment.');
    }

    $tail = trim($statement);
    if ($tail !== '') {
        $statements[] = $tail;
    }

    return $statements;
}

try {
    $arguments = array_slice($argv, 1);
    $dryRun = in_array('--dry-run', $arguments, true);
    if (count(array_diff($arguments, ['--dry-run'])) > 0) {
        throw new InvalidArgumentException('Usage: php database/migrate.php [--dry-run]');
    }

    $projectRoot = dirname(__DIR__);
    Env::load($projectRoot . DIRECTORY_SEPARATOR . '.env');

    $migrationDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'migrations';
    $migrationPaths = glob($migrationDirectory . DIRECTORY_SEPARATOR . '*.sql') ?: [];
    $migrations = [];

    foreach ($migrationPaths as $path) {
        $filename = basename($path);
        if (!preg_match('/\A([0-9]{2})_[a-z0-9_]+\.sql\z/', $filename, $matches)) {
            throw new RuntimeException('Unexpected migration filename: ' . $filename);
        }

        $migrations[(int) $matches[1]] = [
            'name' => $filename,
            'path' => $path,
        ];
    }

    ksort($migrations, SORT_NUMERIC);
    $expectedVersion = 1;
    foreach ($migrations as $version => $migration) {
        if ($version !== $expectedVersion) {
            throw new RuntimeException('Migration versions must be unique and contiguous, starting at 01.');
        }
        $expectedVersion++;

        $checksum = hash_file('sha256', $migration['path']);
        if ($checksum === false) {
            throw new RuntimeException('Unable to calculate checksum for ' . $migration['name'] . '.');
        }

        $sql = file_get_contents($migration['path']);
        if ($sql === false) {
            throw new RuntimeException('Unable to read ' . $migration['name'] . '.');
        }

        $statements = splitSqlStatements($sql);
        if ($statements === []) {
            throw new RuntimeException('Migration is empty: ' . $migration['name'] . '.');
        }

        $migrations[$version]['checksum'] = $checksum;
        $migrations[$version]['statements'] = $statements;
    }

    if ($migrations === []) {
        throw new RuntimeException('No migrations were found.');
    }

    if ($dryRun) {
        foreach ($migrations as $migration) {
            printf(
                "Validated %s (%d SQL statements, SHA-256 %s)\n",
                $migration['name'],
                count($migration['statements']),
                $migration['checksum']
            );
        }
        echo "Dry run complete; no database connection was made.\n";
        exit(0);
    }

    $database = require $projectRoot . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $database['host'],
        $database['port'],
        $database['name']
    );

    try {
        $pdo = new PDO($dsn, $database['username'], $database['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $exception) {
        throw new RuntimeException(
            'Database connection failed. Check .env and create the configured database with database/00_database.sql first.',
            0,
            $exception
        );
    }

    $trackingTableExists = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = 'schema_migrations'"
    )->fetchColumn() > 0;

    if (!$trackingTableExists) {
        $existingTables = (int) $pdo->query(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE()"
        )->fetchColumn();

        if ($existingTables > 0) {
            throw new RuntimeException(
                'This database already contains tables but has no migration history. No changes were made; see database/README.md before proceeding.'
            );
        }

        $pdo->exec(
            "CREATE TABLE schema_migrations (
                migration_name VARCHAR(100) NOT NULL PRIMARY KEY,
                checksum CHAR(64) NOT NULL,
                status ENUM('running', 'applied', 'failed') NOT NULL,
                started_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                finished_at TIMESTAMP NULL DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    } else {
        $trackedMigrationCount = (int) $pdo->query(
            'SELECT COUNT(*) FROM schema_migrations'
        )->fetchColumn();

        if ($trackedMigrationCount === 0) {
            $existingTables = (int) $pdo->query(
                "SELECT COUNT(*) FROM information_schema.tables
                 WHERE table_schema = DATABASE() AND table_name <> 'schema_migrations'"
            )->fetchColumn();

            if ($existingTables > 0) {
                throw new RuntimeException(
                    'This database has tables but an empty migration history. No migrations were run; see database/README.md before proceeding.'
                );
            }
        }
    }

    $lockName = 'ebursary_management_schema_migrations';
    $lockStatement = $pdo->prepare('SELECT GET_LOCK(:lock_name, 30)');
    $lockStatement->execute(['lock_name' => $lockName]);
    if ((int) $lockStatement->fetchColumn() !== 1) {
        throw new RuntimeException('Could not acquire the database migration lock.');
    }

    try {
        $trackedRows = $pdo->query(
            'SELECT migration_name, checksum, status FROM schema_migrations ORDER BY migration_name'
        )->fetchAll();
        $tracked = [];
        foreach ($trackedRows as $row) {
            $tracked[$row['migration_name']] = $row;
        }

        $knownNames = array_column($migrations, 'name');
        foreach ($tracked as $name => $row) {
            if (!in_array($name, $knownNames, true)) {
                throw new RuntimeException('The database tracks a migration missing from this project: ' . $name . '.');
            }
        }

        $pendingSeen = false;
        foreach ($migrations as $migration) {
            $row = $tracked[$migration['name']] ?? null;
            if ($row === null) {
                $pendingSeen = true;
                continue;
            }

            if ($row['status'] !== 'applied') {
                throw new RuntimeException(
                    'Migration ' . $migration['name'] . ' is marked ' . $row['status'] . '. Inspect the database manually; it will not be rerun automatically.'
                );
            }

            if ($pendingSeen) {
                throw new RuntimeException('Applied migrations are out of order. No pending migration was run.');
            }

            if (!hash_equals($row['checksum'], $migration['checksum'])) {
                throw new RuntimeException(
                    'Applied migration ' . $migration['name'] . ' has changed. Add a new migration instead of editing an applied file.'
                );
            }
        }

        $insertTracking = $pdo->prepare(
            "INSERT INTO schema_migrations (migration_name, checksum, status)
             VALUES (:migration_name, :checksum, 'running')"
        );
        $markApplied = $pdo->prepare(
            "UPDATE schema_migrations SET status = 'applied', finished_at = CURRENT_TIMESTAMP
             WHERE migration_name = :migration_name AND status = 'running'"
        );
        $markFailed = $pdo->prepare(
            "UPDATE schema_migrations SET status = 'failed', finished_at = CURRENT_TIMESTAMP
             WHERE migration_name = :migration_name AND status = 'running'"
        );

        foreach ($migrations as $migration) {
            if (isset($tracked[$migration['name']])) {
                printf("Already applied: %s\n", $migration['name']);
                continue;
            }

            $insertTracking->execute([
                'migration_name' => $migration['name'],
                'checksum' => $migration['checksum'],
            ]);

            try {
                foreach ($migration['statements'] as $statement) {
                    $pdo->exec($statement);
                }

                $markApplied->execute(['migration_name' => $migration['name']]);
                printf("Applied: %s\n", $migration['name']);
            } catch (Throwable $exception) {
                $markFailed->execute(['migration_name' => $migration['name']]);
                throw new RuntimeException(
                    'Migration ' . $migration['name'] . ' failed and was marked failed. Review its partial effects before taking any recovery action.',
                    0,
                    $exception
                );
            }

            $tracked[$migration['name']] = ['status' => 'applied'];
        }

        echo "All migrations are applied.\n";
    } finally {
        $releaseLock = $pdo->prepare('SELECT RELEASE_LOCK(:lock_name)');
        $releaseLock->execute(['lock_name' => $lockName]);
    }
} catch (Throwable $exception) {
    fwrite(STDERR, 'Migration runner error: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
