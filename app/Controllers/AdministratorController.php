<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use RuntimeException;
use Throwable;

final class AdministratorController
{
    public function __construct(private PDO $db)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('Session is not initialized.');
        }
    }

    public function applications(): void
    {
        $user = $this->requireAdministrator();
        $statement = $this->db->query(
            'SELECT a.id, a.application_number, a.requested_amount, a.status,
                    a.submission_date, ap.period_name, bp.name AS programme_name,
                    u.full_name AS student_name
             FROM applications a
             INNER JOIN application_periods ap ON ap.id = a.period_id
             INNER JOIN bursary_programmes bp ON bp.id = ap.programme_id
             INNER JOIN users u ON u.id = a.student_id
             ORDER BY a.created_at DESC'
        );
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
                'SELECT status FROM applications WHERE id = :id FOR UPDATE'
            );
            $applicationQuery->execute(['id' => $applicationId]);
            $previousStatus = $applicationQuery->fetchColumn();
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
            $this->db->commit();
            header('Location: /admin/applications', true, 303);
            exit;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('EPay administrator decision error: ' . $exception->getMessage());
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
                'SELECT status, requested_amount FROM applications WHERE id = :id FOR UPDATE'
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
            $this->db->commit();
            header('Location: /admin/allocations', true, 303);
            exit;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('EPay allocation record error: ' . $exception->getMessage());
            http_response_code(500);
            exit('The allocation record could not be saved.');
        }
    }

    public function reports(): void
    {
        $user = $this->requireAdministrator();
        $summary = $this->db->query(
            'SELECT status, COUNT(*) AS application_count
             FROM applications GROUP BY status ORDER BY status'
        )->fetchAll(PDO::FETCH_ASSOC);
        $byProgramme = $this->db->query(
            "SELECT bp.name AS programme_name, COUNT(a.id) AS application_count,
                    SUM(CASE WHEN a.status IN ('approved', 'allocated', 'disbursed')
                        THEN 1 ELSE 0 END) AS successful_count
             FROM bursary_programmes bp
             LEFT JOIN application_periods ap ON ap.programme_id = bp.id
             LEFT JOIN applications a ON a.period_id = ap.id
             GROUP BY bp.id, bp.name
             ORDER BY bp.name"
        )->fetchAll(PDO::FETCH_ASSOC);

        require dirname(__DIR__) . '/Views/administrator/reports.php';
    }

    private function requireAdministrator(): array
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId < 1) {
            header('Location: /login', true, 303);
            exit;
        }
        $statement = $this->db->prepare(
            "SELECT id, full_name FROM users
             WHERE id = :id AND role = 'administrator' AND is_active = 1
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
