<?php

declare(strict_types=1);

use App\Support\KenyanGeographyImporter;

require dirname(__DIR__) . '/app/Support/KenyanGeographyImporter.php';

$assert = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$createDatabase = static function (): PDO {
    $db = new PDO('sqlite::memory:', options: [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec(
        'CREATE TABLE countries (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL UNIQUE,
            country_code TEXT NOT NULL UNIQUE
        );
        CREATE TABLE counties (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            country_id INTEGER NOT NULL,
            name TEXT NOT NULL UNIQUE,
            county_code TEXT UNIQUE,
            official_code TEXT UNIQUE,
            iso_code TEXT UNIQUE,
            pcode TEXT UNIQUE,
            FOREIGN KEY (country_id) REFERENCES countries(id)
        );
        CREATE TABLE constituencies (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            county_id INTEGER NOT NULL,
            official_code TEXT UNIQUE,
            pcode TEXT UNIQUE,
            name TEXT NOT NULL,
            UNIQUE (county_id, name),
            UNIQUE (id, county_id),
            FOREIGN KEY (county_id) REFERENCES counties(id)
        );
        CREATE TABLE wards (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            county_id INTEGER NOT NULL,
            constituency_id INTEGER NOT NULL,
            official_code TEXT UNIQUE,
            name TEXT NOT NULL,
            UNIQUE (constituency_id, name),
            UNIQUE (id, constituency_id),
            UNIQUE (id, constituency_id, county_id),
            FOREIGN KEY (constituency_id, county_id)
                REFERENCES constituencies(id, county_id)
        );
        CREATE TABLE student_profiles (
            id INTEGER PRIMARY KEY,
            county_id INTEGER NOT NULL,
            constituency_id INTEGER NOT NULL,
            ward_id INTEGER NOT NULL,
            FOREIGN KEY (constituency_id, county_id)
                REFERENCES constituencies(id, county_id),
            FOREIGN KEY (ward_id, constituency_id)
                REFERENCES wards(id, constituency_id)
        );
        CREATE TABLE application_residences (
            application_id INTEGER PRIMARY KEY,
            county_id INTEGER NOT NULL,
            constituency_id INTEGER NOT NULL,
            ward_id INTEGER NOT NULL,
            location_name TEXT,
            sub_location_name TEXT,
            village_or_estate TEXT,
            physical_address TEXT,
            FOREIGN KEY (constituency_id, county_id)
                REFERENCES constituencies(id, county_id),
            FOREIGN KEY (ward_id, constituency_id, county_id)
                REFERENCES wards(id, constituency_id, county_id)
        );'
    );

    return $db;
};

$dataDirectory = dirname(__DIR__) . '/database/data/kenya-regions';

$db = $createDatabase();
$db->exec("INSERT INTO countries (id, name, country_code) VALUES (1, 'Kenya', 'KE')");
$db->exec(
    "INSERT INTO counties (id, country_id, name, county_code)
     VALUES (9, 1, 'Nairobi City', '047'), (10, 1, 'Kiambu', '022')"
);
$db->exec(
    "INSERT INTO constituencies (id, county_id, name)
     VALUES (90, 9, 'Westlands')"
);
$db->exec(
    "INSERT INTO wards (id, county_id, constituency_id, name)
     VALUES (900, 9, 90, 'Kitisuru')"
);
$db->exec(
    'INSERT INTO student_profiles (id, county_id, constituency_id, ward_id)
     VALUES (1, 9, 90, 900)'
);
$db->exec(
    'INSERT INTO application_residences
        (application_id, county_id, constituency_id, ward_id)
     VALUES (700, 9, 90, 900)'
);

$importer = new KenyanGeographyImporter($db, $dataDirectory);
$result = $importer->import();
$assert($result === [
    'counties' => 47,
    'constituencies' => 290,
    'wards' => 1450,
    'unresolved_conflicts' => 27,
], 'The importer returned unexpected coverage or conflict counts.');

$nairobi = $db->query(
    "SELECT id, name, county_code, official_code, iso_code, pcode
     FROM counties WHERE official_code = '47'"
)->fetch();
$assert(
    $nairobi !== false &&
    (int) $nairobi['id'] === 9 &&
    $nairobi['name'] === 'Nairobi' &&
    $nairobi['county_code'] === '047' &&
    $nairobi['official_code'] === '47' &&
    $nairobi['iso_code'] === 'KE-30' &&
    $nairobi['pcode'] === 'KE047',
    'The existing Nairobi county row or its internal ID was not preserved.'
);

$profile = $db->query(
    'SELECT county_id, constituency_id, ward_id FROM student_profiles WHERE id = 1'
)->fetch();
$residence = $db->query(
    'SELECT county_id, constituency_id, ward_id FROM application_residences WHERE application_id = 700'
)->fetch();
$assert(
    $profile === ['county_id' => 9, 'constituency_id' => 90, 'ward_id' => 900] &&
    $residence === ['county_id' => 9, 'constituency_id' => 90, 'ward_id' => 900],
    'Existing student or application geographic references changed.'
);
$assert(
    $db->query('PRAGMA foreign_key_check')->fetch() === false,
    'The imported SQLite fixture has a foreign-key violation.'
);

$wardCode = $db->query('SELECT official_code FROM wards WHERE id = 900')->fetchColumn();
$assert($wardCode === '1366', 'Official ward codes must be stored as text.');

$secondResult = $importer->import();
$assert($secondResult === $result, 'A repeated import changed its result.');
$assert(
    (int) $db->query('SELECT COUNT(*) FROM counties')->fetchColumn() === 47 &&
    (int) $db->query('SELECT COUNT(*) FROM constituencies')->fetchColumn() === 290 &&
    (int) $db->query('SELECT COUNT(*) FROM wards')->fetchColumn() === 1450,
    'A repeated import duplicated geographic rows.'
);
$assert(
    (int) $db->query('SELECT id FROM counties WHERE official_code = "47"')->fetchColumn() === 9,
    'A repeated import changed an adopted county ID.'
);

$db->exec(
    'CREATE TABLE users (
        id INTEGER PRIMARY KEY,
        full_name TEXT NOT NULL,
        role TEXT NOT NULL,
        is_active INTEGER NOT NULL
    );
    CREATE TABLE bursary_programmes (
        id INTEGER PRIMARY KEY,
        name TEXT NOT NULL
    );
    CREATE TABLE application_periods (
        id INTEGER PRIMARY KEY,
        programme_id INTEGER NOT NULL,
        period_name TEXT NOT NULL
    );
    CREATE TABLE applications (
        id INTEGER PRIMARY KEY,
        application_number TEXT,
        period_id INTEGER NOT NULL,
        student_id INTEGER NOT NULL,
        status TEXT NOT NULL,
        requested_amount REAL,
        allocated_amount REAL,
        submission_date TEXT,
        created_at TEXT,
        updated_at TEXT
    );
    INSERT INTO users (id, full_name, role, is_active)
        VALUES (1, "Test Administrator", "administrator", 1),
               (2, "Test Student", "student", 1);
    INSERT INTO bursary_programmes (id, name) VALUES (1, "Test bursary");
    INSERT INTO application_periods (id, programme_id, period_name)
        VALUES (1, 1, "2026");
    INSERT INTO applications (id, application_number, period_id, student_id, status, requested_amount)
        VALUES (700, "EP-TEST-700", 1, 2, "submitted", 1000)'
);
require dirname(__DIR__) . '/app/Controllers/AdministratorController.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$_SESSION['user_id'] = 1;
$_GET = ['county_id' => '9', 'constituency_id' => '90', 'ward_id' => '900'];
$administrator = new App\Controllers\AdministratorController($db);
ob_start();
$administrator->applications();
$applicationsHtml = ob_get_clean();
$assert(
    str_contains($applicationsHtml, 'Kitisuru') &&
    str_contains($applicationsHtml, 'Test Student'),
    'The administrator application list did not display the selected geography and student.'
);
ob_start();
$administrator->reports();
$reportsHtml = ob_get_clean();
$assert(
    str_contains($reportsHtml, 'By county, constituency and ward') &&
    str_contains($reportsHtml, 'Kitisuru') &&
    str_contains($reportsHtml, 'Nairobi'),
    'The dependent administrative report filter did not return the selected geography.'
);

require dirname(__DIR__) . '/app/Support/view.php';
$counties = $db->query('SELECT id, name FROM counties ORDER BY name')
    ->fetchAll(PDO::FETCH_ASSOC);
$constituencies = $db->query(
    'SELECT id, county_id, name FROM constituencies ORDER BY name'
)->fetchAll(PDO::FETCH_ASSOC);
$wards = $db->query(
    'SELECT id, constituency_id, name FROM wards ORDER BY name'
)->fetchAll(PDO::FETCH_ASSOC);
$errors = [];
$csrfToken = 'test-token';
$old = ['county_id' => 9, 'constituency_id' => 90, 'ward_id' => 900];
ob_start();
require dirname(__DIR__) . '/app/Views/auth/register.php';
$registrationHtml = ob_get_clean();
$assert(
    str_contains($registrationHtml, 'id="county_id"') &&
    str_contains($registrationHtml, 'data-county-id="9"') &&
    str_contains($registrationHtml, 'data-constituency-id="90"'),
    'Student registration did not render dependent geographical options.'
);

$user = ['full_name' => 'Test Administrator', 'role' => 'administrator'];
ob_start();
require dirname(__DIR__) . '/app/Views/profile/edit.php';
$profileHtml = ob_get_clean();
$assert(
    str_contains($profileHtml, 'Electoral constituency') &&
    str_contains($profileHtml, 'County Assembly ward') &&
    str_contains($profileHtml, 'data-county-id="9"') &&
    str_contains($profileHtml, 'data-constituency-id="90"'),
    'Student profile did not render dependent electoral geography options.'
);

require dirname(__DIR__) . '/app/Controllers/AuthController.php';
unset($_SESSION['user_id']);
$authController = new App\Controllers\AuthController($db);
$validLocationSelection = new ReflectionMethod(
    App\Controllers\AuthController::class,
    'validLocationSelection'
);
$validLocationSelection->setAccessible(true);
$assert(
    $validLocationSelection->invoke($authController, 9, 90, 900) === true &&
    $validLocationSelection->invoke($authController, 10, 90, 900) === false,
    'Registration location validation did not enforce geographic ancestry.'
);

require dirname(__DIR__) . '/app/Controllers/StudentApplicationController.php';
$applicationController = new App\Controllers\StudentApplicationController($db);
$saveResidence = new ReflectionMethod(
    App\Controllers\StudentApplicationController::class,
    'saveResidence'
);
$saveResidence->setAccessible(true);
$invalidResidenceRejected = false;
$rejectionMessage = '';
try {
    $saveResidence->invoke($applicationController, 700, [
        'county_id' => '10',
        'constituency_id' => '90',
        'ward_id' => '900',
        'location_name' => 'Test location',
    ]);
} catch (ReflectionException $exception) {
    throw $exception;
} catch (Throwable $exception) {
    $rejectionMessage = $exception->getMessage();
    $invalidResidenceRejected = str_contains(
        $rejectionMessage,
        'constituency within the chosen county'
    );
}
$assert(
    $invalidResidenceRejected &&
    (int) $db->query(
        'SELECT county_id FROM application_residences WHERE application_id = 700'
    )->fetchColumn() === 9,
    'The application draft accepted a constituency outside its selected county. ' . $rejectionMessage
);

$validateSubmission = new ReflectionMethod(
    App\Controllers\StudentApplicationController::class,
    'validateSubmissionData'
);
$validateSubmission->setAccessible(true);
$submissionData = [
    'date_of_birth' => '2000-01-01',
    'gender' => 'female',
    'county_id' => '9',
    'constituency_id' => '90',
    'ward_id' => '900',
    'location_name' => 'Nairobi',
    'guardian_name' => 'Test Guardian',
    'guardian_relationship' => 'guardian',
    'guardian_phone' => '+254700000000',
    'emergency_contact' => '+254711111111',
    'guardian_residence' => 'Nairobi',
    'institution_name' => 'Test institution',
    'financial_challenges' => 'Test household circumstances.',
    'education_level' => 'undergraduate',
    'household_size' => '3',
];
$_POST['requested_amount'] = '1000';
$assert(
    $validateSubmission->invoke($applicationController, $submissionData, 1) === [],
    'A valid application geography was rejected.'
);
$submissionData['county_id'] = '10';
$submissionErrors = $validateSubmission->invoke(
    $applicationController,
    $submissionData,
    1
);
$assert(
    in_array(
        'The selected ward does not belong to that constituency and county.',
        $submissionErrors,
        true
    ),
    'Application submission validation accepted a ward from a different county.'
);

$dbWithUnmatchedRow = $createDatabase();
$dbWithUnmatchedRow->exec(
    "INSERT INTO countries (id, name, country_code) VALUES (1, 'Kenya', 'KE');
     INSERT INTO counties (id, country_id, name, county_code)
     VALUES (99, 1, 'Unmatched pre-existing county', '999')"
);
$failed = false;
try {
    (new KenyanGeographyImporter($dbWithUnmatchedRow, $dataDirectory))->import();
} catch (RuntimeException $exception) {
    $failed = str_contains($exception->getMessage(), 'Existing unmatched rows were retained');
}
$assert($failed, 'The importer did not reject unmatched existing geography.');
$assert(
    (int) $dbWithUnmatchedRow->query('SELECT COUNT(*) FROM counties')->fetchColumn() === 1 &&
    $dbWithUnmatchedRow->query('SELECT official_code FROM counties WHERE id = 99')->fetchColumn() === null,
    'A failed exact-count import did not roll back its updates.'
);

echo "Kenyan geography tests passed (47/290/1450, ancestry, preservation, idempotency, rollback, 27 conflicts, student registration/profile, application draft/submission, administrator application/report filters).\n";
