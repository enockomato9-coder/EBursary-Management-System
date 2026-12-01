<?php

declare(strict_types=1);

use App\Support\Env;
use App\Support\KenyanGeographyImporter;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$projectRoot = dirname(__DIR__);
require $projectRoot . '/app/Support/Env.php';
require $projectRoot . '/app/Support/KenyanGeographyImporter.php';

try {
    if (count($argv) !== 1) {
        throw new InvalidArgumentException('Usage: php database/import_kenya_geography.php');
    }
    if (!in_array('mysql', PDO::getAvailableDrivers(), true)) {
        throw new RuntimeException(
            'The PDO MySQL driver is unavailable. No database connection or import was attempted.'
        );
    }

    Env::load($projectRoot . '/.env');
    $database = require $projectRoot . '/config/database.php';
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $database['host'],
        $database['port'],
        $database['name']
    );
    $pdo = new PDO($dsn, $database['username'], $database['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $importer = new KenyanGeographyImporter(
        $pdo,
        $projectRoot . '/database/data/kenya-regions'
    );
    $result = $importer->import();
    printf(
        "Verified and imported %d counties, %d constituencies, and %d wards.\n",
        $result['counties'],
        $result['constituencies'],
        $result['wards']
    );
    printf(
        "%d documented ward code/name disagreements remain unresolved; source assignments were preserved.\n",
        $result['unresolved_conflicts']
    );
    echo "Review database/data/kenya-regions/name-conflicts.json for the full conflict list.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Kenyan geography import failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
