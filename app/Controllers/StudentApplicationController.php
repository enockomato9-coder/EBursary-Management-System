<?php
declare(strict_types=1);

namespace App\Controllers;

use PDO;
use RuntimeException;
use Throwable;

final class StudentApplicationController
{
    public function __construct(private PDO $db)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('Session is not initialized.');
        }
    }

    public function newForm(): void
    {
        $user = $this->requireStudent();

        $periodId = filter_var($_GET['period_id'] ?? null, FILTER_VALIDATE_INT);

        if (!$periodId || $periodId < 1) {
            http_response_code(400);
            exit('A valid application period is required.');
        }

        $period = $this->findOpenPeriod((int) $periodId, (int) $user['id']);

        if (!$period) {
            http_response_code(404);
            exit('This application period is not open or does not match your location.');
        }

        $existing = $this->findExistingApplication(
            (int) $user['id'],
            (int) $periodId
        );

        if ($existing) {
            if ($existing['status'] !== 'draft') {
                http_response_code(409);
                exit('You already submitted an application for this period.');
            }

            $this->ensureProgressRecord((int) $existing['id']);
            $this->redirectToDraft((int) $existing['id']);
        }

        $applicationId = $this->createDraft(
            (int) $user['id'],
            (int) $periodId
        );

        $this->redirectToDraft($applicationId);
    }

    public function editDraft(): void
    {
        $user = $this->requireStudent();

        $applicationId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$applicationId || $applicationId < 1) {
            http_response_code(400);
            exit('A valid draft application is required.');
        }

        $application = $this->findStudentApplication(
            (int) $applicationId,
            (int) $user['id']
        );

        if (!$application) {
            http_response_code(404);
            exit('Application not found.');
        }

        if ($application['status'] !== 'draft') {
            http_response_code(409);
            exit('This application can no longer be edited.');
        }

        $progressQuery = $this->db->prepare(
            'SELECT current_step, completed_steps, draft_data
             FROM application_progress
             WHERE application_id = :application_id
             LIMIT 1'
        );

        $progressQuery->execute([
            'application_id' => $applicationId,
        ]);

        $progress = $progressQuery->fetch(PDO::FETCH_ASSOC);

        if (!$progress) {
            $this->ensureProgressRecord((int) $applicationId);

            $progress = [
                'current_step' => 1,
                'completed_steps' => null,
                'draft_data' => null,
            ];
        }

        $period = [
            'period_id' => $application['period_id'],
            'period_name' => $application['period_name'],
            'programme_id' => $application['programme_id'],
            'programme_name' => $application['programme_name'],
            'programme_type' => $application['programme_type'],
            'eligibility_criteria' => $application['eligibility_criteria'],
        ];

        $requirements = $this->findRequirements(
            (int) $application['programme_id']
        );

        $old = $this->loadDraftData(
            (int) $applicationId,
            $progress['draft_data'] ?? null
        );

        $old['requested_amount'] = $application['requested_amount'] ?? '';

        $errors = [];
        $csrfToken = $this->csrfToken();

        require dirname(__DIR__) . '/Views/applications/new.php';
    }

    public function saveDraft(): void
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

        $applicationId = filter_var(
            $_POST['application_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$applicationId || $applicationId < 1) {
            http_response_code(400);
            exit('A valid draft application is required.');
        }

        $application = $this->findStudentApplication(
            (int) $applicationId,
            (int) $user['id']
        );

        if (!$application || $application['status'] !== 'draft') {
            http_response_code(403);
            exit('This draft cannot be edited.');
        }

        $amount = $this->postString('requested_amount');

        if (
            $amount !== '' &&
            (
                !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $amount) ||
                (float) $amount <= 0
            )
        ) {
            http_response_code(422);
            exit('Enter a valid requested amount or leave it blank.');
        }

        $currentStep = filter_var(
            $_POST['current_step'] ?? 1,
            FILTER_VALIDATE_INT
        );

        if (!$currentStep || $currentStep < 1 || $currentStep > 8) {
            $currentStep = 1;
        }

        $data = $this->collectDraftData();

        try {
            $this->db->beginTransaction();

            $updateApplication = $this->db->prepare(
                "UPDATE applications
                 SET requested_amount = :requested_amount
                 WHERE id = :application_id
                   AND student_id = :student_id
                   AND status = 'draft'"
            );

            $updateApplication->execute([
                'requested_amount' => $amount === '' ? null : $amount,
                'application_id' => $applicationId,
                'student_id' => $user['id'],
            ]);

            $saveProgress = $this->db->prepare(
                'INSERT INTO application_progress
                    (application_id, current_step, draft_data)
                 VALUES
                    (:application_id, :current_step, :draft_data)
                 ON DUPLICATE KEY UPDATE
                    current_step = VALUES(current_step),
                    draft_data = VALUES(draft_data),
                    last_saved_at = CURRENT_TIMESTAMP'
            );

            $saveProgress->execute([
                'application_id' => $applicationId,
                'current_step' => $currentStep,
                'draft_data' => json_encode(
                    $data,
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                ),
            ]);

            $this->savePersonalDetails((int) $applicationId, $data);
            $this->saveResidence((int) $applicationId, $data);
            $this->saveFinancialDetails((int) $applicationId, $data);
            $this->saveGuardianIfComplete((int) $applicationId, $data);
            $this->saveEducationIfComplete((int) $applicationId, $data);

            $this->db->commit();

            header(
                'Location: /applications/draft?id=' . $applicationId . '&saved=1',
                true,
                303
            );
            exit;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('EPay draft saving error: ' . $exception->getMessage());

            http_response_code(500);
            exit('The draft could not be saved. Please try again.');
        }
    }

    /**
     * Save personal details. All fields in this table are nullable.
     */
    private function savePersonalDetails(int $applicationId, array $data): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO application_personal_details
                (application_id, date_of_birth, gender, national_id,
                 disability_status, disability_details)
             VALUES
                (:application_id, :date_of_birth, :gender, :national_id,
                 :disability_status, :disability_details)
             ON DUPLICATE KEY UPDATE
                date_of_birth = VALUES(date_of_birth),
                gender = VALUES(gender),
                national_id = VALUES(national_id),
                disability_status = VALUES(disability_status),
                disability_details = VALUES(disability_details)'
        );

        $date = $data['date_of_birth'] ?? '';

        if ($date !== '' && !$this->validDate($date)) {
            throw new RuntimeException('Enter a valid date of birth.');
        }

        $statement->execute([
            'application_id' => $applicationId,
            'date_of_birth' => $date === '' ? null : $date,
            'gender' => $this->nullable($data['gender'] ?? ''),
            'national_id' => $this->nullable($data['national_id'] ?? ''),
            'disability_status' => $this->nullable($data['disability_status'] ?? ''),
            'disability_details' => $this->nullable($data['disability_details'] ?? ''),
        ]);
    }

    /**
     * Save residential details.
     */
    private function saveResidence(int $applicationId, array $data): void
    {
        $countyId = $this->optionalLookupId('counties', $data['county_id'] ?? '');
        $constituencyId = $this->optionalLookupId(
            'constituencies',
            $data['constituency_id'] ?? ''
        );
        $wardId = $this->optionalLookupId('wards', $data['ward_id'] ?? '');

        $statement = $this->db->prepare(
            'INSERT INTO application_residences
                (application_id, county_id, constituency_id, ward_id,
                 location_name, sub_location_name, village_or_estate,
                 physical_address)
             VALUES
                (:application_id, :county_id, :constituency_id, :ward_id,
                 :location_name, :sub_location_name, :village_or_estate,
                 :physical_address)
             ON DUPLICATE KEY UPDATE
                county_id = VALUES(county_id),
                constituency_id = VALUES(constituency_id),
                ward_id = VALUES(ward_id),
                location_name = VALUES(location_name),
                sub_location_name = VALUES(sub_location_name),
                village_or_estate = VALUES(village_or_estate),
                physical_address = VALUES(physical_address)'
        );

        $statement->execute([
            'application_id' => $applicationId,
            'county_id' => $countyId,
            'constituency_id' => $constituencyId,
            'ward_id' => $wardId,
            'location_name' => $this->nullable($data['location_name'] ?? ''),
            'sub_location_name' => $this->nullable($data['sub_location_name'] ?? ''),
            'village_or_estate' => $this->nullable($data['village_or_estate'] ?? ''),
            'physical_address' => $this->nullable($data['physical_address'] ?? ''),
        ]);
    }

    /**
     * Save financial information.
     */
    private function saveFinancialDetails(int $applicationId, array $data): void
    {
        $householdSize = $this->optionalInteger($data['household_size'] ?? '');
        $dependants = $this->optionalInteger($data['dependants_count'] ?? '');
        $income = $this->optionalMoney($data['household_income'] ?? '');

        $statement = $this->db->prepare(
            'INSERT INTO application_financial_details
                (application_id, household_size, dependants_count,
                 primary_income_source, parent_or_guardian_occupation,
                 estimated_monthly_household_income,
                 other_financial_assistance, financial_challenges)
             VALUES
                (:application_id, :household_size, :dependants_count,
                 :primary_income_source, :parent_occupation,
                 :household_income, :other_assistance, :financial_challenges)
             ON DUPLICATE KEY UPDATE
                household_size = VALUES(household_size),
                dependants_count = VALUES(dependants_count),
                primary_income_source = VALUES(primary_income_source),
                parent_or_guardian_occupation = VALUES(parent_or_guardian_occupation),
                estimated_monthly_household_income = VALUES(estimated_monthly_household_income),
                other_financial_assistance = VALUES(other_financial_assistance),
                financial_challenges = VALUES(financial_challenges)'
        );

        $statement->execute([
            'application_id' => $applicationId,
            'household_size' => $householdSize,
            'dependants_count' => $dependants,
            'primary_income_source' => $this->nullable($data['primary_income_source'] ?? ''),
            'parent_occupation' => $this->nullable($data['parent_occupation'] ?? ''),
            'household_income' => $income,
            'other_assistance' => $this->nullable($data['other_assistance'] ?? ''),
            'financial_challenges' => $this->nullable($data['financial_challenges'] ?? ''),
        ]);
    }

    /**
     * The guardian table has mandatory fields.
     * Do not insert until all mandatory fields are supplied.
     */
    private function saveGuardianIfComplete(int $applicationId, array $data): void
    {
        $name = trim($data['guardian_name'] ?? '');
        $relationship = trim($data['guardian_relationship'] ?? '');
        $phone = trim($data['guardian_phone'] ?? '');
        $emergency = trim($data['emergency_contact'] ?? '');

        if (
            $name === '' ||
            $relationship === '' ||
            $phone === '' ||
            $emergency === ''
        ) {
            return;
        }

        $find = $this->db->prepare(
            'SELECT id
             FROM application_guardians
             WHERE application_id = :application_id
             ORDER BY id
             LIMIT 1'
        );

        $find->execute(['application_id' => $applicationId]);
        $guardianId = $find->fetchColumn();

        $values = [
            'full_name' => mb_substr($name, 0, 150),
            'relationship' => mb_substr($relationship, 0, 80),
            'phone' => mb_substr($phone, 0, 30),
            'alternative_phone' => $this->limitedNullable(
                $data['guardian_alternative_phone'] ?? '',
                30
            ),
            'emergency_contact' => mb_substr($emergency, 0, 30),
            'occupation' => $this->limitedNullable(
                $data['guardian_occupation'] ?? '',
                150
            ),
            'residential_location' => $this->limitedNullable(
                $data['guardian_residence'] ?? '',
                255
            ),
        ];

        if ($guardianId) {
            $statement = $this->db->prepare(
                'UPDATE application_guardians
                 SET full_name = :full_name,
                     relationship_to_student = :relationship,
                     phone = :phone,
                     alternative_phone = :alternative_phone,
                     emergency_contact = :emergency_contact,
                     occupation = :occupation,
                     residential_location = :residential_location
                 WHERE id = :guardian_id
                   AND application_id = :application_id'
            );

            $values['guardian_id'] = $guardianId;
            $values['application_id'] = $applicationId;
            $statement->execute($values);
        } else {
            $statement = $this->db->prepare(
                "INSERT INTO application_guardians
                    (application_id, guardian_type, full_name,
                     relationship_to_student, phone, alternative_phone,
                     emergency_contact, occupation, residential_location)
                 VALUES
                    (:application_id, 'parent_guardian', :full_name,
                     :relationship, :phone, :alternative_phone,
                     :emergency_contact, :occupation, :residential_location)"
            );

            $values['application_id'] = $applicationId;
            $statement->execute($values);
        }
    }

    /**
     * The education table has mandatory fields.
     * Do not insert until education level and institution are supplied.
     */
    private function saveEducationIfComplete(int $applicationId, array $data): void
    {
        $level = trim($data['education_level'] ?? '');
        $institution = trim($data['institution_name'] ?? '');

        if ($level === '' || $institution === '') {
            return;
        }

        $statement = $this->db->prepare(
            'INSERT INTO application_education
                (application_id, education_level, institution_name,
                 class_or_grade, education_pathway, admission_number,
                 course, faculty, year_of_study, kcse_index_number,
                 examination_year, expected_completion_year)
             VALUES
                (:application_id, :education_level, :institution_name,
                 :class_or_grade, :education_pathway, :admission_number,
                 :course, :faculty, :year_of_study, :kcse_index_number,
                 :examination_year, :expected_completion_year)
             ON DUPLICATE KEY UPDATE
                education_level = VALUES(education_level),
                institution_name = VALUES(institution_name),
                class_or_grade = VALUES(class_or_grade),
                education_pathway = VALUES(education_pathway),
                admission_number = VALUES(admission_number),
                course = VALUES(course),
                faculty = VALUES(faculty),
                year_of_study = VALUES(year_of_study),
                kcse_index_number = VALUES(kcse_index_number),
                examination_year = VALUES(examination_year),
                expected_completion_year = VALUES(expected_completion_year)'
        );

        $statement->execute([
            'application_id' => $applicationId,
            'education_level' => mb_substr($level, 0, 50),
            'institution_name' => mb_substr($institution, 0, 200),
            'class_or_grade' => $this->limitedNullable(
                $data['class_or_grade'] ?? '',
                80
            ),
            'education_pathway' => $this->limitedNullable(
                $data['education_pathway'] ?? '',
                150
            ),
            'admission_number' => $this->limitedNullable(
                $data['admission_number'] ?? '',
                100
            ),
            'course' => $this->limitedNullable($data['course'] ?? '', 150),
            'faculty' => $this->limitedNullable($data['faculty'] ?? '', 150),
            'year_of_study' => $this->optionalInteger(
                $data['year_of_study'] ?? ''
            ),
            'kcse_index_number' => $this->limitedNullable(
                $data['kcse_index_number'] ?? '',
                80
            ),
            'examination_year' => $this->optionalYear(
                $data['examination_year'] ?? ''
            ),
            'expected_completion_year' => $this->optionalYear(
                $data['expected_completion_year'] ?? ''
            ),
        ]);
    }

    /**
     * Collect only known form fields.
     * These values are kept in application_progress.draft_data
     * so incomplete sections can also be resumed.
     */
    private function collectDraftData(): array
    {
        $fields = [
            'date_of_birth',
            'gender',
            'national_id',
            'disability_status',
            'disability_details',

            'county_id',
            'constituency_id',
            'ward_id',
            'location_name',
            'sub_location_name',
            'village_or_estate',
            'physical_address',

            'guardian_name',
            'guardian_relationship',
            'guardian_phone',
            'guardian_alternative_phone',
            'emergency_contact',
            'guardian_occupation',
            'guardian_residence',

            'education_level',
            'previous_institution',
            'previous_class',
            'education_pathway',
            'kcse_index_number',
            'examination_year',

            'institution_name',
            'admission_number',
            'course',
            'faculty',
            'class_or_grade',
            'year_of_study',
            'expected_completion_year',

            'household_size',
            'dependants_count',
            'primary_income_source',
            'parent_occupation',
            'household_income',
            'other_assistance',
            'financial_challenges',

            'declaration',
        ];

        $data = [];

        foreach ($fields as $field) {
            $value = $_POST[$field] ?? '';

            if (!is_scalar($value)) {
                $data[$field] = '';
                continue;
            }

            $data[$field] = trim((string) $value);
        }

        return $data;
    }

    /**
     * Restore saved values from draft_data and database tables.
     */
    private function loadDraftData(int $applicationId, mixed $json): array
    {
        $data = [];

        if (is_string($json) && $json !== '') {
            $decoded = json_decode($json, true);

            if (is_array($decoded)) {
                $data = $decoded;
            }
        }

        $queries = [
            'application_personal_details' => [
                'date_of_birth',
                'gender',
                'national_id',
                'disability_status',
                'disability_details',
            ],
            'application_residences' => [
                'county_id',
                'constituency_id',
                'ward_id',
                'location_name',
                'sub_location_name',
                'village_or_estate',
                'physical_address',
            ],
            'application_financial_details' => [
                'household_size',
                'dependants_count',
                'primary_income_source',
                'parent_or_guardian_occupation',
                'estimated_monthly_household_income',
                'other_financial_assistance',
                'financial_challenges',
            ],
            'application_education' => [
                'education_level',
                'institution_name',
                'class_or_grade',
                'education_pathway',
                'admission_number',
                'course',
                'faculty',
                'year_of_study',
                'kcse_index_number',
                'examination_year',
                'expected_completion_year',
            ],
        ];

        foreach ($queries as $table => $columns) {
            $columnList = implode(', ', $columns);

            $statement = $this->db->prepare(
                "SELECT {$columnList}
                 FROM {$table}
                 WHERE application_id = :application_id
                 LIMIT 1"
            );

            $statement->execute(['application_id' => $applicationId]);
            $record = $statement->fetch(PDO::FETCH_ASSOC);

            if (!$record) {
                continue;
            }

            foreach ($record as $column => $value) {
                $key = $this->databaseFieldToFormField($column);

                if (
                    !array_key_exists($key, $data) ||
                    $data[$key] === ''
                ) {
                    $data[$key] = $value ?? '';
                }
            }
        }

        $guardian = $this->db->prepare(
            'SELECT full_name, relationship_to_student, phone,
                    alternative_phone, emergency_contact,
                    occupation, residential_location
             FROM application_guardians
             WHERE application_id = :application_id
             ORDER BY id
             LIMIT 1'
        );

        $guardian->execute(['application_id' => $applicationId]);
        $guardianRecord = $guardian->fetch(PDO::FETCH_ASSOC);

        if ($guardianRecord) {
            $guardianMap = [
                'full_name' => 'guardian_name',
                'relationship_to_student' => 'guardian_relationship',
                'phone' => 'guardian_phone',
                'alternative_phone' => 'guardian_alternative_phone',
                'emergency_contact' => 'emergency_contact',
                'occupation' => 'guardian_occupation',
                'residential_location' => 'guardian_residence',
            ];

            foreach ($guardianMap as $column => $field) {
                if (!isset($data[$field]) || $data[$field] === '') {
                    $data[$field] = $guardianRecord[$column] ?? '';
                }
            }
        }

        $map = [
            'parent_or_guardian_occupation' => 'parent_occupation',
            'estimated_monthly_household_income' => 'household_income',
            'other_financial_assistance' => 'other_assistance',
        ];

        foreach ($map as $source => $target) {
            if (!isset($data[$target]) || $data[$target] === '') {
                $data[$target] = $data[$source] ?? '';
            }

            unset($data[$source]);
        }

        return $data;
    }

    private function databaseFieldToFormField(string $column): string
    {
        $map = [
            'parent_or_guardian_occupation' => 'parent_occupation',
            'estimated_monthly_household_income' => 'household_income',
            'other_financial_assistance' => 'other_assistance',
        ];

        return $map[$column] ?? $column;
    }

    private function optionalLookupId(string $table, mixed $value): ?int
    {
        $id = $this->optionalInteger($value);

        if ($id === null) {
            return null;
        }

        $allowed = ['counties', 'constituencies', 'wards'];

        if (!in_array($table, $allowed, true)) {
            throw new RuntimeException('Invalid location reference.');
        }

        $statement = $this->db->prepare(
            "SELECT id FROM {$table} WHERE id = :id LIMIT 1"
        );

        $statement->execute(['id' => $id]);

        if (!$statement->fetchColumn()) {
            throw new RuntimeException('A selected location is not valid.');
        }

        return $id;
    }

    private function optionalInteger(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $number = filter_var($value, FILTER_VALIDATE_INT);

        if ($number === false || $number < 0 || $number > 255) {
            throw new RuntimeException('Enter a valid number.');
        }

        return $number;
    }

    private function optionalMoney(mixed $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (
            !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $value) ||
            (float) $value < 0
        ) {
            throw new RuntimeException('Enter a valid household income.');
        }

        return $value;
    }

    private function optionalYear(mixed $value): ?int
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (!preg_match('/^\d{4}$/', $value)) {
            throw new RuntimeException('Enter a valid year.');
        }

        $year = (int) $value;

        if ($year < 1901 || $year > 2155) {
            throw new RuntimeException('The entered year is outside the supported range.');
        }

        return $year;
    }

    private function validDate(string $value): bool
    {
        $date = \DateTime::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function limitedNullable(mixed $value, int $limit): ?string
    {
        $value = $this->nullable($value);

        return $value === null ? null : mb_substr($value, 0, $limit);
    }

    private function postString(string $field): string
    {
        $value = $_POST[$field] ?? '';

        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function createDraft(int $studentId, int $periodId): int
    {
        try {
            $this->db->beginTransaction();

            $applicationNumber = 'EPAY-' . date('Ymd') . '-' .
                strtoupper(bin2hex(random_bytes(5)));

            $insert = $this->db->prepare(
                "INSERT INTO applications
                    (student_id, period_id, application_number, status)
                 VALUES
                    (:student_id, :period_id, :application_number, 'draft')"
            );

            $insert->execute([
                'student_id' => $studentId,
                'period_id' => $periodId,
                'application_number' => $applicationNumber,
            ]);

            $applicationId = (int) $this->db->lastInsertId();

            $this->ensureProgressRecord($applicationId);

            $audit = $this->db->prepare(
                "INSERT INTO audit_logs
                    (user_id, action, entity_type, entity_id, ip_address)
                 VALUES
                    (:user_id, 'application_draft_created',
                     'application', :entity_id, :ip_address)"
            );

            $audit->execute([
                'user_id' => $studentId,
                'entity_id' => $applicationId,
                'ip_address' => substr(
                    (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                    0,
                    45
                ),
            ]);

            $this->db->commit();

            return $applicationId;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('EPay draft creation error: ' . $exception->getMessage());

            throw new RuntimeException(
                'The application draft could not be created.',
                0,
                $exception
            );
        }
    }

    private function findExistingApplication(int $studentId, int $periodId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, status
             FROM applications
             WHERE student_id = :student_id
               AND period_id = :period_id
             LIMIT 1'
        );

        $statement->execute([
            'student_id' => $studentId,
            'period_id' => $periodId,
        ]);

        $application = $statement->fetch(PDO::FETCH_ASSOC);

        return $application ?: null;
    }

    private function findStudentApplication(int $applicationId, int $studentId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT
                a.*,
                ap.period_name,
                bp.id AS programme_id,
                bp.name AS programme_name,
                bp.programme_type,
                bp.eligibility_criteria
             FROM applications a
             INNER JOIN application_periods ap
                ON ap.id = a.period_id
             INNER JOIN bursary_programmes bp
                ON bp.id = ap.programme_id
             WHERE a.id = :application_id
               AND a.student_id = :student_id
             LIMIT 1'
        );

        $statement->execute([
            'application_id' => $applicationId,
            'student_id' => $studentId,
        ]);

        $application = $statement->fetch(PDO::FETCH_ASSOC);

        return $application ?: null;
    }

    private function ensureProgressRecord(int $applicationId): void
    {
        $statement = $this->db->prepare(
            'INSERT IGNORE INTO application_progress
                (application_id, current_step)
             VALUES
                (:application_id, 1)'
        );

        $statement->execute([
            'application_id' => $applicationId,
        ]);
    }

    private function redirectToDraft(int $applicationId): void
    {
        header(
            'Location: /applications/draft?id=' . $applicationId,
            true,
            303
        );
        exit;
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
             WHERE id = :id
               AND role = 'student'
               AND is_active = 1
               AND deleted_at IS NULL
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

    private function findOpenPeriod(int $periodId, int $studentId): ?array
    {
        $statement = $this->db->prepare(
            "SELECT
                ap.id AS period_id,
                ap.period_name,
                ap.opening_date,
                ap.closing_date,
                bp.id AS programme_id,
                bp.name AS programme_name,
                bp.programme_type,
                bp.eligibility_criteria
             FROM application_periods ap
             INNER JOIN bursary_programmes bp
                ON bp.id = ap.programme_id
             INNER JOIN student_profiles sp
                ON sp.user_id = :student_id
             WHERE ap.id = :period_id
               AND bp.is_active = 1
               AND ap.opening_date <= CURRENT_DATE
               AND ap.closing_date >= CURRENT_DATE
               AND (
                    (bp.programme_type = 'county'
                        AND bp.county_id = sp.county_id)
                    OR
                    (bp.programme_type = 'ng_cdf'
                        AND bp.constituency_id = sp.constituency_id)
               )
             LIMIT 1"
        );

        $statement->execute([
            'student_id' => $studentId,
            'period_id' => $periodId,
        ]);

        $period = $statement->fetch(PDO::FETCH_ASSOC);

        return $period ?: null;
    }

    private function findRequirements(int $programmeId): array
    {
        $statement = $this->db->prepare(
            'SELECT
                id,
                document_name,
                description,
                is_mandatory,
                allowed_formats,
                max_size_mb
             FROM programme_required_documents
             WHERE programme_id = :programme_id
             ORDER BY is_mandatory DESC, document_name'
        );

        $statement->execute(['programme_id' => $programmeId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function submit(): void
    {
        $this->requireStudent();

        http_response_code(501);
        exit('Final submission is not enabled yet. Your draft has not been submitted.');
    }

    public function show(): void
    {
        $user = $this->requireStudent();

        $applicationId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$applicationId || $applicationId < 1) {
            http_response_code(400);
            exit('A valid application is required.');
        }

        $applicationQuery = $this->db->prepare(
            'SELECT
                a.id,
                a.application_number,
                a.requested_amount,
                a.status,
                a.submission_date,
                ap.period_name,
                bp.name AS programme_name
             FROM applications a
             INNER JOIN application_periods ap
                ON ap.id = a.period_id
             INNER JOIN bursary_programmes bp
                ON bp.id = ap.programme_id
             WHERE a.id = :application_id
               AND a.student_id = :student_id
             LIMIT 1'
        );

        $applicationQuery->execute([
            'application_id' => $applicationId,
            'student_id' => $user['id'],
        ]);

        $application = $applicationQuery->fetch(PDO::FETCH_ASSOC);

        if (!$application) {
            http_response_code(404);
            exit('Application not found.');
        }

        if ($application['status'] === 'draft') {
            $this->redirectToDraft((int) $applicationId);
        }

        $historyQuery = $this->db->prepare(
            'SELECT previous_status, new_status, remarks, changed_at
             FROM application_status_history
             WHERE application_id = :application_id
             ORDER BY changed_at DESC, id DESC'
        );

        $historyQuery->execute(['application_id' => $applicationId]);
        $history = $historyQuery->fetchAll(PDO::FETCH_ASSOC);

        $documentsQuery = $this->db->prepare(
            'SELECT id, document_type, original_filename, file_size, uploaded_at
             FROM application_documents
             WHERE application_id = :application_id
             ORDER BY uploaded_at, id'
        );

        $documentsQuery->execute(['application_id' => $applicationId]);
        $documents = $documentsQuery->fetchAll(PDO::FETCH_ASSOC);

        $user = ['full_name' => $_SESSION['user_name'] ?? 'Student'];

        require dirname(__DIR__) . '/Views/applications/show.php';
    }

    public function downloadDocument(): void
    {
        $user = $this->requireStudent();

        $documentId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$documentId || $documentId < 1) {
            http_response_code(400);
            exit('A valid document is required.');
        }

        $statement = $this->db->prepare(
            'SELECT
                d.original_filename,
                d.storage_path,
                d.mime_type,
                d.file_size
             FROM application_documents d
             INNER JOIN applications a
                ON a.id = d.application_id
             WHERE d.id = :document_id
               AND a.student_id = :student_id
             LIMIT 1'
        );

        $statement->execute([
            'document_id' => $documentId,
            'student_id' => $user['id'],
        ]);

        $document = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$document) {
            http_response_code(404);
            exit('Document not found.');
        }

        $relativePath = (string) $document['storage_path'];

        if (!preg_match(
            '#\Auploads/[a-f0-9]{64}\.(pdf|jpg|jpeg|png|doc|docx|txt)\z#i',
            $relativePath
        )) {
            http_response_code(404);
            exit('Document not found.');
        }

        $privateRoot = realpath(APP_ROOT . '/storage/private');

        $filePath = $privateRoot === false
            ? false
            : realpath(
                $privateRoot . DIRECTORY_SEPARATOR .
                str_replace('/', DIRECTORY_SEPARATOR, $relativePath)
            );

        if (
            $privateRoot === false ||
            $filePath === false ||
            !str_starts_with($filePath, $privateRoot . DIRECTORY_SEPARATOR) ||
            !is_file($filePath)
        ) {
            http_response_code(404);
            exit('Document not found.');
        }

        $downloadName = preg_replace(
            '/[\x00-\x1F\x7F]/',
            '',
            basename(str_replace('\\', '/', (string) $document['original_filename']))
        ) ?: 'application-document';

        $fallbackName = preg_replace('/[^A-Za-z0-9._-]/', '_', $downloadName)
            ?: 'application-document';

        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Type: ' . $document['mime_type']);
        header(
            'Content-Disposition: attachment; filename="' .
            $fallbackName . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName)
        );
        header('Content-Length: ' . (string) filesize($filePath));

        readfile($filePath);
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
