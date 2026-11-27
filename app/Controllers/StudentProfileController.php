<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use RuntimeException;

final class StudentProfileController
{
    public function __construct(private PDO $db)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('Session is not initialized.');
        }
    }

    public function edit(): void
    {
        $user = $this->requireStudent();
        $errors = [];
        $old = $this->loadProfile((int) $user['id']);
        $this->loadLocations($counties, $constituencies, $wards);
        $csrfToken = $this->csrfToken();

        require dirname(__DIR__) . '/Views/profile/edit.php';
    }

    public function update(): void
    {
        $user = $this->requireStudent();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            return;
        }
        if (!$this->verifyCsrf()) {
            http_response_code(419);
            exit('Your session expired. Reload the form and try again.');
        }

        $errors = [];
        foreach ([
            'institution_name',
            'course',
            'study_level',
            'year_of_study',
            'phone',
        ] as $field) {
            if (isset($_POST[$field]) && !is_string($_POST[$field])) {
                $errors[] = 'One or more profile fields have an invalid format.';
                break;
            }
        }

        $old = [
            'institution_name' => $this->postText('institution_name'),
            'course' => $this->postText('course'),
            'study_level' => $this->postText('study_level'),
            'year_of_study' => $this->postText('year_of_study'),
            'phone' => $this->postText('phone'),
            'county_id' => $this->parseLocationId($_POST['county_id'] ?? null),
            'constituency_id' => $this->parseLocationId($_POST['constituency_id'] ?? null),
            'ward_id' => $this->parseLocationId($_POST['ward_id'] ?? null),
        ];

        if ($old['institution_name'] === '' || strlen($old['institution_name']) > 200) {
            $errors[] = 'Enter an institution name up to 200 characters.';
        }
        if (strlen($old['course']) > 150) {
            $errors[] = 'Course must be 150 characters or fewer.';
        }
        if (strlen($old['study_level']) > 100) {
            $errors[] = 'Study level must be 100 characters or fewer.';
        }
        if (strlen($old['phone']) > 30) {
            $errors[] = 'Phone number must be 30 characters or fewer.';
        }
        if (
            $old['year_of_study'] !== '' &&
            (!ctype_digit($old['year_of_study']) ||
                (int) $old['year_of_study'] < 1 ||
                (int) $old['year_of_study'] > 255)
        ) {
            $errors[] = 'Enter a valid year of study.';
        }
        if (
            $old['county_id'] === null ||
            !$this->countyExists((int) $old['county_id'])
        ) {
            $errors[] = 'Select your county to find matching bursary programmes.';
        }
        foreach (['county_id', 'constituency_id', 'ward_id'] as $locationField) {
            $value = $_POST[$locationField] ?? '';
            if (
                $value !== '' &&
                $value !== null &&
                $this->parseLocationId($value) === null
            ) {
                $errors[] = 'Select valid location values from the lists.';
                break;
            }
        }
        if (
            $old['constituency_id'] !== null &&
            !$this->locationExists(
                'constituencies',
                (int) $old['constituency_id'],
                'county_id',
                $old['county_id']
            )
        ) {
            $errors[] = 'Select a constituency within your chosen county.';
        }
        if (
            $old['ward_id'] !== null &&
            (
                $old['constituency_id'] === null ||
                !$this->locationExists(
                    'wards',
                    (int) $old['ward_id'],
                    'constituency_id',
                    $old['constituency_id']
                )
            )
        ) {
            $errors[] = 'Select a ward within your chosen constituency.';
        }

        if ($errors === []) {
            $statement = $this->db->prepare(
                'UPDATE student_profiles
                 SET institution_name = :institution_name,
                     course = :course,
                     study_level = :study_level,
                     year_of_study = :year_of_study,
                     phone = :phone,
                     county_id = :county_id,
                     constituency_id = :constituency_id,
                     ward_id = :ward_id
                 WHERE user_id = :user_id'
            );
            $statement->execute([
                'institution_name' => $old['institution_name'],
                'course' => $old['course'] !== '' ? $old['course'] : null,
                'study_level' => $old['study_level'] !== '' ? $old['study_level'] : null,
                'year_of_study' => $old['year_of_study'] !== ''
                    ? (int) $old['year_of_study']
                    : null,
                'phone' => $old['phone'] !== '' ? $old['phone'] : null,
                'county_id' => $old['county_id'],
                'constituency_id' => $old['constituency_id'],
                'ward_id' => $old['ward_id'],
                'user_id' => $user['id'],
            ]);

            $audit = $this->db->prepare(
                "INSERT INTO audit_logs (user_id, action, entity_type, entity_id)
                 VALUES (:user_id, 'student_profile_updated', 'student_profile', :entity_id)"
            );
            $audit->execute([
                'user_id' => $user['id'],
                'entity_id' => $user['id'],
            ]);

            header('Location: /profile?updated=1', true, 303);
            exit;
        }

        http_response_code(422);
        $this->loadLocations($counties, $constituencies, $wards);
        $csrfToken = $this->csrfToken();
        require dirname(__DIR__) . '/Views/profile/edit.php';
    }

    private function requireStudent(): array
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId < 1) {
            header('Location: /login', true, 303);
            exit;
        }
        $statement = $this->db->prepare(
            "SELECT id, full_name
             FROM users
             WHERE id = :id AND role = 'student' AND is_active = 1
             LIMIT 1"
        );
        $statement->execute(['id' => $userId]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            http_response_code(403);
            exit('Access denied.');
        }

        return $user;
    }

    private function loadProfile(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT institution_name, course, study_level, year_of_study,
                    phone, county_id, constituency_id, ward_id
             FROM student_profiles
             WHERE user_id = :user_id
             LIMIT 1'
        );
        $statement->execute(['user_id' => $userId]);
        $profile = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$profile) {
            throw new RuntimeException('Student profile record is missing.');
        }

        return $profile;
    }

    private function loadLocations(
        array &$counties,
        array &$constituencies,
        array &$wards
    ): void {
        $counties = $this->db->query(
            'SELECT id, name FROM counties ORDER BY name'
        )->fetchAll(PDO::FETCH_ASSOC);
        $constituencies = $this->db->query(
            'SELECT id, county_id, name FROM constituencies ORDER BY name'
        )->fetchAll(PDO::FETCH_ASSOC);
        $wards = $this->db->query(
            'SELECT id, constituency_id, name FROM wards ORDER BY name'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    private function locationExists(
        string $table,
        int $locationId,
        string $parentColumn,
        ?int $parentId
    ): bool {
        $parentColumns = [
            'constituencies' => 'county_id',
            'wards' => 'constituency_id',
        ];
        if (
            !isset($parentColumns[$table]) ||
            $parentColumns[$table] !== $parentColumn
        ) {
            throw new RuntimeException('Invalid location table.');
        }
        $statement = $this->db->prepare(
            "SELECT id FROM {$table}
             WHERE id = :id AND {$parentColumn} = :parent_id
             LIMIT 1"
        );
        $statement->execute([
            'id' => $locationId,
            'parent_id' => $parentId,
        ]);

        return (bool) $statement->fetchColumn();
    }

    private function parseLocationId(mixed $value): ?int
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }
        if ($value === '' || $value === 0 || $value === '0') {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT);

        return $id !== false && $id > 0 ? $id : null;
    }

    private function countyExists(int $countyId): bool
    {
        $statement = $this->db->prepare(
            'SELECT id FROM counties WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $countyId]);

        return (bool) $statement->fetchColumn();
    }

    private function postText(string $field): string
    {
        $value = $_POST[$field] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    private function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION['csrf_token'];
    }

    private function verifyCsrf(): bool
    {
        $token = $_POST['csrf_token'] ?? '';

        return is_string($token) &&
            isset($_SESSION['csrf_token']) &&
            hash_equals((string) $_SESSION['csrf_token'], $token);
    }
}
