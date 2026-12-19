<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use PDOException;
use RuntimeException;
use Throwable;
use App\Support\Notifications;

final class AdministratorController
{
    public function __construct(private PDO $db)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('Session is not initialized.');
        }
    }

    public function programmes(): void
    {
        $user = $this->requireAdministrator();
        $counties = $this->db->query(
            'SELECT id, name FROM counties ORDER BY name'
        )->fetchAll(PDO::FETCH_ASSOC);
        $constituencies = $this->db->query(
            'SELECT co.id, co.name, co.county_id, c.name AS county_name
             FROM constituencies co
             INNER JOIN counties c ON c.id = co.county_id
             ORDER BY c.name, co.name'
        )->fetchAll(PDO::FETCH_ASSOC);
        $programmes = $this->db->query(
            'SELECT bp.id, bp.name, bp.programme_type, bp.description,
                    bp.eligibility_criteria, bp.budget_amount, bp.is_active,
                    c.name AS county_name, co.name AS constituency_name
             FROM bursary_programmes bp
             LEFT JOIN counties c ON c.id = bp.county_id
             LEFT JOIN constituencies co ON co.id = bp.constituency_id
             ORDER BY bp.name'
        )->fetchAll(PDO::FETCH_ASSOC);
        $periods = $this->db->query(
            'SELECT ap.id, ap.programme_id, ap.period_name,
                    ap.opening_date, ap.closing_date, ap.period_budget,
                    bp.name AS programme_name
             FROM application_periods ap
             INNER JOIN bursary_programmes bp ON bp.id = ap.programme_id
             ORDER BY ap.opening_date DESC, ap.period_name'
        )->fetchAll(PDO::FETCH_ASSOC);
        $requirements = $this->db->query(
            'SELECT prd.id, prd.programme_id, prd.document_name,
                    prd.description, prd.is_mandatory,
                    prd.allowed_formats, prd.max_size_mb,
                    bp.name AS programme_name
             FROM programme_required_documents prd
             INNER JOIN bursary_programmes bp ON bp.id = prd.programme_id
             ORDER BY bp.name, prd.document_name'
        )->fetchAll(PDO::FETCH_ASSOC);
        $csrfToken = $this->csrfToken();

        require dirname(__DIR__) . '/Views/administrator/programmes.php';
    }

    public function saveProgramme(): void
    {
        $user = $this->requireAdministrator();
        if (!$this->isPost() || !$this->verifyCsrf()) {
            http_response_code(419);
            exit('Your session expired. Reload the page and try again.');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $type = $_POST['programme_type'] ?? '';
        $countyId = filter_var($_POST['county_id'] ?? null, FILTER_VALIDATE_INT);
        $constituencyId = filter_var($_POST['constituency_id'] ?? null, FILTER_VALIDATE_INT);
        $description = trim((string) ($_POST['description'] ?? ''));
        $eligibility = trim((string) ($_POST['eligibility_criteria'] ?? ''));
        $budget = trim((string) ($_POST['budget_amount'] ?? ''));
        $activeInput = $_POST['is_active'] ?? '';

        if (
            $name === '' ||
            strlen($name) > 200 ||
            !in_array($type, ['county', 'ng_cdf'], true) ||
            !in_array($activeInput, ['0', '1'], true) ||
            strlen($description) > 5000 ||
            strlen($eligibility) > 5000 ||
            ($budget !== '' && (
                !preg_match('/^\d{1,12}(?:\.\d{1,2})?$/', $budget) ||
                (float) $budget <= 0
            ))
        ) {
            http_response_code(422);
            exit('Enter valid programme details.');
        }

        $scopeId = null;
        if ($type === 'county') {
            $scopeId = $countyId ?: null;
        } else {
            $scopeId = $constituencyId ?: null;
        }
        if (!$scopeId || $scopeId < 1) {
            http_response_code(422);
            exit('Select the geographic jurisdiction for this programme.');
        }

        if ($type === 'county') {
            $check = $this->db->prepare('SELECT id FROM counties WHERE id = :id');
            $check->execute(['id' => $scopeId]);
        } else {
            $check = $this->db->prepare('SELECT id FROM constituencies WHERE id = :id');
            $check->execute(['id' => $scopeId]);
        }
        if (!$check->fetchColumn()) {
            http_response_code(422);
            exit('The selected jurisdiction is unavailable.');
        }

        $rawProgrammeId = $_POST['programme_id'] ?? '';
        $programmeId = is_string($rawProgrammeId) && $rawProgrammeId !== ''
            ? filter_var($rawProgrammeId, FILTER_VALIDATE_INT)
            : null;
        $isUpdate = $programmeId !== null;
        if (
            !is_string($rawProgrammeId) ||
            ($isUpdate && ($programmeId === false || $programmeId < 1))
        ) {
            http_response_code(422);
            exit('Choose a valid programme to update.');
        }

        try {
            $this->db->beginTransaction();
            $parameters = [
                'name' => $name,
                'type' => $type,
                'description' => $description !== '' ? $description : null,
                'county_id' => $type === 'county' ? $scopeId : null,
                'constituency_id' => $type === 'ng_cdf' ? $scopeId : null,
                'eligibility' => $eligibility !== '' ? $eligibility : null,
                'budget' => $budget !== '' ? $budget : null,
                'active' => (int) $activeInput,
            ];
            if ($programmeId) {
                $existing = $this->db->prepare(
                    'SELECT programme_type, county_id, constituency_id
                     FROM bursary_programmes WHERE id = :id FOR UPDATE'
                );
                $existing->execute(['id' => $programmeId]);
                $current = $existing->fetch(PDO::FETCH_ASSOC);
                if (!$current) {
                    $this->db->rollBack();
                    http_response_code(404);
                    exit('Bursary programme not found.');
                }
                $applications = $this->db->prepare(
                    'SELECT COUNT(*) FROM applications a
                     INNER JOIN application_periods ap ON ap.id = a.period_id
                     WHERE ap.programme_id = :programme_id'
                );
                $applications->execute(['programme_id' => $programmeId]);
                $hasApplications = (int) $applications->fetchColumn() > 0;
                if (
                    $hasApplications &&
                    (
                        $current['programme_type'] !== $type ||
                        (int) ($current['county_id'] ?? 0) !==
                            (int) ($type === 'county' ? $scopeId : 0) ||
                        (int) ($current['constituency_id'] ?? 0) !==
                            (int) ($type === 'ng_cdf' ? $scopeId : 0)
                    )
                ) {
                    $this->db->rollBack();
                    http_response_code(409);
                    exit('A programme with applications cannot change its type or geographic scope.');
                }
                $parameters['id'] = $programmeId;
                $update = $this->db->prepare(
                    'UPDATE bursary_programmes
                     SET name = :name, programme_type = :type,
                         description = :description, county_id = :county_id,
                         constituency_id = :constituency_id,
                         eligibility_criteria = :eligibility,
                         budget_amount = :budget, is_active = :active
                     WHERE id = :id'
                );
                $update->execute($parameters);
                $this->recordAudit(
                    (int) $user['id'],
                    'bursary_programme_updated',
                    $programmeId
                );
            } else {
                $parameters['created_by'] = $user['id'];
                $insert = $this->db->prepare(
                    'INSERT INTO bursary_programmes
                        (name, programme_type, description, county_id, constituency_id,
                         eligibility_criteria, budget_amount, is_active, created_by)
                     VALUES
                        (:name, :type, :description, :county_id, :constituency_id,
                         :eligibility, :budget, :active, :created_by)'
                );
                $insert->execute($parameters);
                $programmeId = (int) $this->db->lastInsertId();
                $this->recordAudit(
                    (int) $user['id'],
                    'bursary_programme_created',
                    $programmeId
                );
            }
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($exception instanceof PDOException && $exception->getCode() === '23000') {
                http_response_code(409);
                exit('A programme with that name and type already exists.');
            }
            error_log('EBursary programme creation error: ' . $exception->getMessage());
            http_response_code(500);
            exit('The bursary programme could not be created.');
        }

        header(
            'Location: /admin/programmes?' .
                ($isUpdate ? 'updated=1' : 'created=1'),
            true,
            303
        );
        exit;
    }

    public function savePeriod(): void
    {
        $user = $this->requireAdministrator();
        if (!$this->isPost() || !$this->verifyCsrf()) {
            http_response_code(419);
            exit('Your session expired. Reload the page and try again.');
        }

        $programmeId = filter_var($_POST['programme_id'] ?? null, FILTER_VALIDATE_INT);
        $periodName = trim((string) ($_POST['period_name'] ?? ''));
        $opening = trim((string) ($_POST['opening_date'] ?? ''));
        $closing = trim((string) ($_POST['closing_date'] ?? ''));
        $budget = trim((string) ($_POST['period_budget'] ?? ''));
        $rawPeriodId = $_POST['period_id'] ?? '';
        $periodId = is_string($rawPeriodId) && $rawPeriodId !== ''
            ? filter_var($rawPeriodId, FILTER_VALIDATE_INT)
            : null;
        $isUpdate = $periodId !== null;

        if (
            !$programmeId ||
            $programmeId < 1 ||
            !is_string($rawPeriodId) ||
            ($isUpdate && ($periodId === false || $periodId < 1)) ||
            $periodName === '' ||
            strlen($periodName) > 150 ||
            !$this->isValidDate($opening) ||
            !$this->isValidDate($closing) ||
            $closing < $opening ||
            ($budget !== '' && (
                !preg_match('/^\d{1,12}(?:\.\d{1,2})?$/', $budget) ||
                (float) $budget <= 0
            ))
        ) {
            http_response_code(422);
            exit('Enter valid period dates and values.');
        }

        $programme = $this->db->prepare(
            'SELECT id, is_active FROM bursary_programmes WHERE id = :id'
        );
        $programme->execute(['id' => $programmeId]);
        $selectedProgramme = $programme->fetch(PDO::FETCH_ASSOC);
        if (
            !$selectedProgramme ||
            (!$isUpdate && !(bool) $selectedProgramme['is_active'])
        ) {
            http_response_code(422);
            exit('The selected programme is unavailable.');
        }

        try {
            $this->db->beginTransaction();
            $parameters = [
                'programme_id' => $programmeId,
                'period_name' => $periodName,
                'opening_date' => $opening,
                'closing_date' => $closing,
                'period_budget' => $budget !== '' ? $budget : null,
            ];
            if ($isUpdate) {
                $existing = $this->db->prepare(
                    'SELECT programme_id FROM application_periods
                     WHERE id = :id FOR UPDATE'
                );
                $existing->execute(['id' => $periodId]);
                $currentProgrammeId = $existing->fetchColumn();
                if ($currentProgrammeId === false) {
                    $this->db->rollBack();
                    http_response_code(404);
                    exit('Application period not found.');
                }
                if (
                    !(bool) $selectedProgramme['is_active'] &&
                    (int) $currentProgrammeId !== $programmeId
                ) {
                    $this->db->rollBack();
                    http_response_code(422);
                    exit('A new period must use an active programme.');
                }
                $applications = $this->db->prepare(
                    'SELECT COUNT(*) FROM applications WHERE period_id = :period_id'
                );
                $applications->execute(['period_id' => $periodId]);
                if (
                    (int) $applications->fetchColumn() > 0 &&
                    (int) $currentProgrammeId !== $programmeId
                ) {
                    $this->db->rollBack();
                    http_response_code(409);
                    exit('An application period with applications cannot change programmes.');
                }
                $parameters['id'] = $periodId;
                $update = $this->db->prepare(
                    'UPDATE application_periods
                     SET programme_id = :programme_id, period_name = :period_name,
                         opening_date = :opening_date, closing_date = :closing_date,
                         period_budget = :period_budget
                     WHERE id = :id'
                );
                $update->execute($parameters);
                $savedPeriodId = $periodId;
                $auditAction = 'application_period_updated';
            } else {
                $insert = $this->db->prepare(
                    'INSERT INTO application_periods
                        (programme_id, period_name, opening_date, closing_date, period_budget)
                     VALUES
                        (:programme_id, :period_name, :opening_date, :closing_date, :period_budget)'
                );
                $insert->execute($parameters);
                $savedPeriodId = (int) $this->db->lastInsertId();
                $auditAction = 'application_period_created';
            }
            $this->recordAudit(
                (int) $user['id'],
                $auditAction,
                $savedPeriodId,
                'application_period'
            );
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($exception instanceof PDOException && $exception->getCode() === '23000') {
                http_response_code(409);
                exit('That period name already exists for the selected programme.');
            }
            error_log('EBursary period creation error: ' . $exception->getMessage());
            http_response_code(500);
            exit('The application period could not be created.');
        }

        header(
            'Location: /admin/programmes?' .
                ($isUpdate ? 'period_updated=1' : 'period_created=1'),
            true,
            303
        );
        exit;
    }

    public function saveDocumentRequirement(): void
    {
        $user = $this->requireAdministrator();
        if (!$this->isPost() || !$this->verifyCsrf()) {
            http_response_code(419);
            exit('Your session expired. Reload the page and try again.');
        }

        $programmeId = filter_var($_POST['programme_id'] ?? null, FILTER_VALIDATE_INT);
        $rawRequirementId = $_POST['requirement_id'] ?? '';
        $requirementId = is_string($rawRequirementId) && $rawRequirementId !== ''
            ? filter_var($rawRequirementId, FILTER_VALIDATE_INT)
            : null;
        $isUpdate = $requirementId !== null;
        $name = trim((string) ($_POST['document_name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $formats = strtolower(trim((string) ($_POST['allowed_formats'] ?? '')));
        $mandatoryInput = $_POST['is_mandatory'] ?? '';
        $maxSize = filter_var($_POST['max_size_mb'] ?? null, FILTER_VALIDATE_INT);
        $allowedFormats = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'txt'];
        $formatsList = array_values(array_unique(array_filter(
            array_map('trim', explode(',', $formats)),
            static fn (string $format): bool => $format !== ''
        )));

        if (
            !$programmeId ||
            $programmeId < 1 ||
            !is_string($rawRequirementId) ||
            ($isUpdate && ($requirementId === false || $requirementId < 1)) ||
            $name === '' ||
            strlen($name) > 150 ||
            strlen($description) > 5000 ||
            !in_array($mandatoryInput, ['0', '1'], true) ||
            $maxSize === false ||
            $maxSize < 1 ||
            $maxSize > 50 ||
            $formatsList === [] ||
            array_diff($formatsList, $allowedFormats) !== []
        ) {
            http_response_code(422);
            exit('Enter valid document requirement details.');
        }

        $programme = $this->db->prepare(
            'SELECT id FROM bursary_programmes WHERE id = :id'
        );
        $programme->execute(['id' => $programmeId]);
        if (!$programme->fetchColumn()) {
            http_response_code(422);
            exit('The selected programme is unavailable.');
        }

        try {
            $this->db->beginTransaction();
            if ($isUpdate) {
                $existing = $this->db->prepare(
                    'SELECT id FROM programme_required_documents
                     WHERE id = :id AND programme_id = :programme_id FOR UPDATE'
                );
                $existing->execute([
                    'id' => $requirementId,
                    'programme_id' => $programmeId,
                ]);
                if (!$existing->fetchColumn()) {
                    $this->db->rollBack();
                    http_response_code(404);
                    exit('Document requirement not found for this programme.');
                }
                $statement = $this->db->prepare(
                    'UPDATE programme_required_documents
                     SET document_name = :document_name,
                         description = :description,
                         is_mandatory = :is_mandatory,
                         allowed_formats = :allowed_formats,
                         max_size_mb = :max_size_mb
                     WHERE id = :id AND programme_id = :programme_id'
                );
                $statement->execute([
                    'document_name' => $name,
                    'description' => $description !== '' ? $description : null,
                    'is_mandatory' => (int) $mandatoryInput,
                    'allowed_formats' => implode(',', $formatsList),
                    'max_size_mb' => $maxSize,
                    'id' => $requirementId,
                    'programme_id' => $programmeId,
                ]);
                $savedId = $requirementId;
                $action = 'document_requirement_updated';
            } else {
                $statement = $this->db->prepare(
                    'INSERT INTO programme_required_documents
                        (programme_id, document_name, description, is_mandatory,
                         allowed_formats, max_size_mb)
                     VALUES
                        (:programme_id, :document_name, :description, :is_mandatory,
                         :allowed_formats, :max_size_mb)'
                );
                $statement->execute([
                    'programme_id' => $programmeId,
                    'document_name' => $name,
                    'description' => $description !== '' ? $description : null,
                    'is_mandatory' => (int) $mandatoryInput,
                    'allowed_formats' => implode(',', $formatsList),
                    'max_size_mb' => $maxSize,
                ]);
                $savedId = (int) $this->db->lastInsertId();
                $action = 'document_requirement_created';
            }
            $this->recordAudit(
                (int) $user['id'],
                $action,
                $savedId,
                'document_requirement'
            );
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($exception instanceof PDOException && $exception->getCode() === '23000') {
                http_response_code(409);
                exit('That document name is already configured for this programme.');
            }
            error_log('EBursary document requirement error: ' . $exception->getMessage());
            http_response_code(500);
            exit('The document requirement could not be saved.');
        }

        header(
            'Location: /admin/programmes?requirements_updated=1',
            true,
            303
        );
        exit;
    }

    public function applications(): void
    {
        $user = $this->requireAdministrator();
        [$filters, $where, $parameters] = $this->applicationGeographyFilter();
        [$counties, $constituencies, $wards] = $this->geographyOptions();
        $statement = $this->db->prepare(
            'SELECT a.id, a.application_number, a.requested_amount, a.status,
                    a.submission_date, ap.period_name, bp.name AS programme_name,
                    u.full_name AS student_name,
                    c.name AS residence_county,
                    co.name AS residence_constituency,
                    w.name AS residence_ward
             FROM applications a
             INNER JOIN application_periods ap ON ap.id = a.period_id
             INNER JOIN bursary_programmes bp ON bp.id = ap.programme_id
             INNER JOIN users u ON u.id = a.student_id
             LEFT JOIN application_residences res ON res.application_id = a.id
             LEFT JOIN counties c ON c.id = res.county_id
             LEFT JOIN constituencies co ON co.id = res.constituency_id
             LEFT JOIN wards w ON w.id = res.ward_id
             ' . $where . '
             ORDER BY a.created_at DESC'
        );
        $statement->execute($parameters);
        $applications = $statement->fetchAll(PDO::FETCH_ASSOC);
        $csrfToken = $this->csrfToken();

        require dirname(__DIR__) . '/Views/administrator/applications.php';
    }

    public function decideApplication(): void
    {
        $user = $this->requireAdministrator();
        if (!$this->isPost() || !$this->verifyCsrf()) {
            http_response_code(419);
            exit('Your session expired. Reload the page and try again.');
        }
        $applicationId = filter_var($_POST['application_id'] ?? null, FILTER_VALIDATE_INT);
        $decision = $_POST['decision'] ?? '';
        if (
            !$applicationId ||
            $applicationId < 1 ||
            !is_string($decision) ||
            !in_array($decision, ['approved', 'rejected'], true)
        ) {
            http_response_code(422);
            exit('Choose a valid application decision.');
        }

        try {
            $this->db->beginTransaction();
            $applicationQuery = $this->db->prepare(
                'SELECT status, student_id FROM applications WHERE id = :id FOR UPDATE'
            );
            $applicationQuery->execute(['id' => $applicationId]);
            $application = $applicationQuery->fetch(PDO::FETCH_ASSOC);
            $previousStatus = $application['status'] ?? null;
            if (!in_array($previousStatus, ['verified', 'recommended'], true)) {
                $this->db->rollBack();
                http_response_code(409);
                exit('Only verified or recommended applications can receive an administrative decision.');
            }

            $update = $this->db->prepare(
                'UPDATE applications SET status = :status WHERE id = :id'
            );
            $update->execute(['status' => $decision, 'id' => $applicationId]);
            $this->recordStatus($applicationId, (string) $previousStatus, $decision, (int) $user['id']);
            $this->recordAudit((int) $user['id'], 'application_' . $decision, $applicationId);
            Notifications::create(
                $this->db,
                (int) $application['student_id'],
                'Application decision recorded',
                'Your application has been ' . $decision . '. Sign in to view its status history.'
            );
            $this->db->commit();
            header('Location: /admin/applications', true, 303);
            exit;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('EBursary administrator decision error: ' . $exception->getMessage());
            http_response_code(500);
            exit('The application decision could not be saved.');
        }
    }

    public function reviewers(): void
    {
        $user = $this->requireAdministrator();
        $stages = $this->db->query(
            'SELECT ws.id, ws.stage_name, ws.stage_order, bp.name AS programme_name
             FROM programme_workflow_stages ws
             INNER JOIN bursary_programmes bp ON bp.id = ws.programme_id
             WHERE ws.assigned_role = "reviewer"
             ORDER BY bp.name, ws.stage_order'
        )->fetchAll(PDO::FETCH_ASSOC);
        $reviewers = $this->db->query(
            "SELECT id, full_name, email FROM users
             WHERE role = 'reviewer' AND is_active = 1 ORDER BY full_name"
        )->fetchAll(PDO::FETCH_ASSOC);
        $assignments = $this->db->query(
            "SELECT wsa.workflow_stage_id, wsa.reviewer_id, wsa.is_active,
                    wsa.assigned_at, ws.stage_name, bp.name AS programme_name,
                    u.full_name AS reviewer_name
             FROM workflow_stage_assignments wsa
             INNER JOIN programme_workflow_stages ws ON ws.id = wsa.workflow_stage_id
             INNER JOIN bursary_programmes bp ON bp.id = ws.programme_id
             INNER JOIN users u ON u.id = wsa.reviewer_id
             WHERE ws.assigned_role = 'reviewer'
             ORDER BY bp.name, ws.stage_order, u.full_name"
        )->fetchAll(PDO::FETCH_ASSOC);
        $csrfToken = $this->csrfToken();

        require dirname(__DIR__) . '/Views/administrator/reviewers.php';
    }

    public function saveReviewerAssignment(): void
    {
        $user = $this->requireAdministrator();
        if (!$this->isPost() || !$this->verifyCsrf()) {
            http_response_code(419);
            exit('Your session expired. Reload the page and try again.');
        }
        $stageId = filter_var($_POST['stage_id'] ?? null, FILTER_VALIDATE_INT);
        $reviewerId = filter_var($_POST['reviewer_id'] ?? null, FILTER_VALIDATE_INT);
        $active = ($_POST['active'] ?? '') === '1' ? 1 : 0;
        if (!$stageId || !$reviewerId || $stageId < 1 || $reviewerId < 1) {
            http_response_code(422);
            exit('Choose a valid workflow stage and reviewer.');
        }

        $validation = $this->db->prepare(
            "SELECT ws.id
             FROM programme_workflow_stages ws
             INNER JOIN users u ON u.id = :reviewer_id
             WHERE ws.id = :stage_id
                AND ws.assigned_role = 'reviewer'
                AND u.role = 'reviewer'
                AND u.is_active = 1
             LIMIT 1"
        );
        $validation->execute([
            'stage_id' => $stageId,
            'reviewer_id' => $reviewerId,
        ]);
        if (!$validation->fetchColumn()) {
            http_response_code(422);
            exit('The selected reviewer or workflow stage is unavailable.');
        }
        if ($active === 1) {
            $assignedElsewhere = $this->db->prepare(
                'SELECT COUNT(*) FROM workflow_stage_assignments
                 WHERE workflow_stage_id = :stage_id
                    AND is_active = 1
                    AND reviewer_id <> :reviewer_id'
            );
            $assignedElsewhere->execute([
                'stage_id' => $stageId,
                'reviewer_id' => $reviewerId,
            ]);
            if ((int) $assignedElsewhere->fetchColumn() > 0) {
                http_response_code(409);
                exit('Deactivate the current reviewer before assigning another reviewer to this stage.');
            }
        }

        $this->db->beginTransaction();
        try {
            $assignment = $this->db->prepare(
                'INSERT INTO workflow_stage_assignments
                    (workflow_stage_id, reviewer_id, assigned_by, is_active)
                 VALUES (:stage_id, :reviewer_id, :assigned_by, :is_active)
                 ON DUPLICATE KEY UPDATE
                    assigned_by = VALUES(assigned_by),
                    is_active = VALUES(is_active),
                    assigned_at = CURRENT_TIMESTAMP'
            );
            $assignment->execute([
                'stage_id' => $stageId,
                'reviewer_id' => $reviewerId,
                'assigned_by' => $user['id'],
                'is_active' => $active,
            ]);
            $this->recordAudit(
                (int) $user['id'],
                $active ? 'reviewer_assigned' : 'reviewer_assignment_disabled',
                $stageId,
                'workflow_stage'
            );
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        header('Location: /admin/reviewers', true, 303);
        exit;
    }

    public function allocations(): void
    {
        $user = $this->requireAdministrator();
        $applications = $this->db->query(
            "SELECT a.id, a.application_number, a.requested_amount,
                    a.allocated_amount, a.status, ap.period_name,
                    bp.name AS programme_name, u.full_name AS student_name
             FROM applications a
             INNER JOIN application_periods ap ON ap.id = a.period_id
             INNER JOIN bursary_programmes bp ON bp.id = ap.programme_id
             INNER JOIN users u ON u.id = a.student_id
             WHERE a.status IN ('approved', 'allocated')
             ORDER BY a.updated_at DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
        $csrfToken = $this->csrfToken();

        require dirname(__DIR__) . '/Views/administrator/allocations.php';
    }

    public function recordAllocation(): void
    {
        $user = $this->requireAdministrator();
        if (!$this->isPost() || !$this->verifyCsrf()) {
            http_response_code(419);
            exit('Your session expired. Reload the page and try again.');
        }
        $applicationId = filter_var($_POST['application_id'] ?? null, FILTER_VALIDATE_INT);
        $amount = $_POST['allocated_amount'] ?? '';
        if (
            !$applicationId ||
            $applicationId < 1 ||
            !is_string($amount) ||
            !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $amount) ||
            (float) $amount <= 0
        ) {
            http_response_code(422);
            exit('Enter a valid allocation amount.');
        }

        try {
            $this->db->beginTransaction();
            $query = $this->db->prepare(
                'SELECT status, requested_amount, student_id
                 FROM applications WHERE id = :id FOR UPDATE'
            );
            $query->execute(['id' => $applicationId]);
            $application = $query->fetch(PDO::FETCH_ASSOC);
            if (
                !$application ||
                $application['status'] !== 'approved' ||
                $this->decimalToMinorUnits($amount) >
                    $this->decimalToMinorUnits((string) $application['requested_amount'])
            ) {
                $this->db->rollBack();
                http_response_code(409);
                exit('Only approved applications can be allocated, and the allocation cannot exceed the requested amount.');
            }

            $update = $this->db->prepare(
                "UPDATE applications
                 SET allocated_amount = :amount, status = 'allocated'
                 WHERE id = :id"
            );
            $update->execute(['amount' => $amount, 'id' => $applicationId]);
            $this->recordStatus($applicationId, 'approved', 'allocated', (int) $user['id']);
            $this->recordAudit((int) $user['id'], 'application_allocated', $applicationId);
            Notifications::create(
                $this->db,
                (int) $application['student_id'],
                'Allocation record updated',
                'An administrative allocation record has been added to your application. This record does not represent a payment.'
            );
            $this->db->commit();
            header('Location: /admin/allocations', true, 303);
            exit;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('EBursary allocation record error: ' . $exception->getMessage());
            http_response_code(500);
            exit('The allocation record could not be saved.');
        }
    }

    public function reports(): void
    {
        $user = $this->requireAdministrator();
        [$filters, $where, $parameters] = $this->applicationGeographyFilter();
        [$counties, $constituencies, $wards] = $this->geographyOptions();
        $summaryQuery = $this->db->prepare(
            'SELECT status, COUNT(*) AS application_count
             FROM applications a
             LEFT JOIN application_residences res ON res.application_id = a.id
             ' . $where . '
             GROUP BY status ORDER BY status'
        );
        $summaryQuery->execute($parameters);
        $summary = $summaryQuery->fetchAll(PDO::FETCH_ASSOC);
        $byProgrammeQuery = $this->db->prepare(
            "SELECT bp.name AS programme_name, COUNT(a.id) AS application_count,
                    SUM(CASE WHEN a.status IN ('approved', 'allocated', 'disbursed')
                        THEN 1 ELSE 0 END) AS successful_count
             FROM bursary_programmes bp
             LEFT JOIN application_periods ap ON ap.programme_id = bp.id
             LEFT JOIN applications a ON a.period_id = ap.id
             LEFT JOIN application_residences res ON res.application_id = a.id
             " . $where . "
             GROUP BY bp.id, bp.name
             ORDER BY bp.name"
        );
        $byProgrammeQuery->execute($parameters);
        $byProgramme = $byProgrammeQuery->fetchAll(PDO::FETCH_ASSOC);
        $byGeographyQuery = $this->db->prepare(
            "SELECT c.name AS county_name, co.name AS constituency_name,
                    w.name AS ward_name, COUNT(a.id) AS application_count
             FROM applications a
             LEFT JOIN application_residences res ON res.application_id = a.id
             LEFT JOIN counties c ON c.id = res.county_id
             LEFT JOIN constituencies co ON co.id = res.constituency_id
             LEFT JOIN wards w ON w.id = res.ward_id
             " . $where . "
             GROUP BY c.id, c.name, co.id, co.name, w.id, w.name
             ORDER BY c.name, co.name, w.name"
        );
        $byGeographyQuery->execute($parameters);
        $byGeography = $byGeographyQuery->fetchAll(PDO::FETCH_ASSOC);

        require dirname(__DIR__) . '/Views/administrator/reports.php';
    }

    /**
     * Validate requested parent-child filter IDs before building SQL predicates.
     *
     * @return array{0:array{county_id:?int,constituency_id:?int,ward_id:?int},1:string,2:array<string,int>}
     */
    private function applicationGeographyFilter(): array
    {
        $filters = [];
        foreach (['county_id', 'constituency_id', 'ward_id'] as $field) {
            $value = $_GET[$field] ?? '';
            if ($value === '') {
                $filters[$field] = null;
                continue;
            }
            if (!is_string($value) && !is_int($value)) {
                http_response_code(422);
                exit('Choose valid geographic filters.');
            }
            $id = filter_var($value, FILTER_VALIDATE_INT);
            if ($id === false || $id < 1) {
                http_response_code(422);
                exit('Choose valid geographic filters.');
            }
            $filters[$field] = $id;
        }

        if ($filters['county_id'] !== null) {
            $statement = $this->db->prepare('SELECT id FROM counties WHERE id = :id');
            $statement->execute(['id' => $filters['county_id']]);
            if (!$statement->fetchColumn()) {
                http_response_code(422);
                exit('The selected county does not exist.');
            }
        }

        if ($filters['constituency_id'] !== null) {
            $statement = $this->db->prepare(
                'SELECT county_id FROM constituencies WHERE id = :id'
            );
            $statement->execute(['id' => $filters['constituency_id']]);
            $parentCounty = $statement->fetchColumn();
            if (
                $parentCounty === false ||
                $filters['county_id'] === null ||
                (int) $parentCounty !== $filters['county_id']
            ) {
                http_response_code(422);
                exit('The selected constituency does not belong to the selected county.');
            }
        }

        if ($filters['ward_id'] !== null) {
            $statement = $this->db->prepare(
                'SELECT co.county_id, w.constituency_id
                 FROM wards w
                 INNER JOIN constituencies co ON co.id = w.constituency_id
                 WHERE w.id = :id'
            );
            $statement->execute(['id' => $filters['ward_id']]);
            $parent = $statement->fetch(PDO::FETCH_ASSOC);
            if (
                !$parent ||
                $filters['county_id'] === null ||
                $filters['constituency_id'] === null ||
                (int) $parent['county_id'] !== $filters['county_id'] ||
                (int) $parent['constituency_id'] !== $filters['constituency_id']
            ) {
                http_response_code(422);
                exit('The selected ward does not belong to the selected constituency and county.');
            }
        }

        $predicates = [];
        $parameters = [];
        foreach ($filters as $field => $id) {
            if ($id !== null) {
                $predicates[] = 'res.' . $field . ' = :' . $field;
                $parameters[$field] = $id;
            }
        }

        return [
            $filters,
            $predicates === [] ? '' : 'WHERE ' . implode(' AND ', $predicates),
            $parameters,
        ];
    }

    private function geographyOptions(): array
    {
        return [
            $this->db->query('SELECT id, name FROM counties ORDER BY name')
                ->fetchAll(PDO::FETCH_ASSOC),
            $this->db->query(
                'SELECT id, county_id, name FROM constituencies ORDER BY name'
            )->fetchAll(PDO::FETCH_ASSOC),
            $this->db->query(
                'SELECT id, constituency_id, name FROM wards ORDER BY name'
            )->fetchAll(PDO::FETCH_ASSOC),
        ];
    }

    private function requireAdministrator(): array
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId < 1) {
            header('Location: /login', true, 303);
            exit;
        }
        $statement = $this->db->prepare(
            "SELECT id, full_name, role FROM users
             WHERE id = :id
               AND role IN ('administrator', 'system_admin')
               AND is_active = 1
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

    private function recordStatus(
        int $applicationId,
        string $previous,
        string $new,
        int $userId
    ): void {
        $statement = $this->db->prepare(
            'INSERT INTO application_status_history
                (application_id, previous_status, new_status, changed_by)
             VALUES (:application_id, :previous_status, :new_status, :changed_by)'
        );
        $statement->execute([
            'application_id' => $applicationId,
            'previous_status' => $previous,
            'new_status' => $new,
            'changed_by' => $userId,
        ]);
    }

    private function recordAudit(
        int $userId,
        string $action,
        int $entityId,
        string $entityType = 'application'
    ): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, ip_address)
             VALUES (:user_id, :action, :entity_type, :entity_id, :ip_address)'
        );
        $statement->execute([
            'user_id' => $userId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'ip_address' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
        ]);
    }

    private function decimalToMinorUnits(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    private function isValidDate(string $date): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = \DateTimeImmutable::getLastErrors();

        return $parsed !== false &&
            $parsed->format('Y-m-d') === $date &&
            ($errors === false ||
                ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
    }

    private function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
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
