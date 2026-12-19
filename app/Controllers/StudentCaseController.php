<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\Notifications;
use PDO;
use RuntimeException;
use Throwable;

final class StudentCaseController
{
    public function __construct(private PDO $db)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('Session is not initialized.');
        }
    }

    public function index(): void
    {
        $user = $this->requireActiveUser();
        if ($user['role'] !== 'student') {
            $this->requireStaff($user);
            header('Location: /admin/cases', true, 303);
            exit;
        }

        $query = $this->db->prepare(
            'SELECT c.id, c.case_type, c.application_id, c.subject, c.description,
                    c.status, c.priority, c.staff_response, c.created_at, c.updated_at,
                    c.conversation_id, a.application_number
             FROM student_cases c
             LEFT JOIN applications a ON a.id = c.application_id
             WHERE c.student_id = :student_id
             ORDER BY c.updated_at DESC, c.id DESC
             LIMIT 100'
        );
        $query->execute(['student_id' => $user['id']]);
        $cases = $query->fetchAll(PDO::FETCH_ASSOC);
        $historyByCase = $this->loadHistory($cases);

        $applicationQuery = $this->db->prepare(
            'SELECT id, application_number, status
             FROM applications
             WHERE student_id = :student_id
             ORDER BY created_at DESC, id DESC'
        );
        $applicationQuery->execute(['student_id' => $user['id']]);
        $applications = $applicationQuery->fetchAll(PDO::FETCH_ASSOC);
        $csrfToken = $this->csrfToken();
        $userName = $user['full_name'];
        $userRole = 'Student';

        require dirname(__DIR__) . '/Views/cases/index.php';
    }

    public function create(): void
    {
        $user = $this->requireActiveUser();
        if ($user['role'] !== 'student') {
            http_response_code(403);
            exit('Only students can open a complaint or appeal.');
        }
        $this->requirePostAndCsrf();

        $type = (string) ($_POST['case_type'] ?? '');
        $subject = trim($this->postString('subject'));
        $description = trim($this->postString('description'));
        $applicationId = filter_var(
            $_POST['application_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        if (
            !in_array($type, ['complaint', 'appeal'], true) ||
            mb_strlen($subject) < 3 ||
            mb_strlen($subject) > 200 ||
            mb_strlen($description) < 10 ||
            mb_strlen($description) > 10000 ||
            ($applicationId !== false && $applicationId !== null && $applicationId < 1)
        ) {
            http_response_code(422);
            exit('Provide a case type, a 3–200 character subject, and a 10–10,000 character description.');
        }

        $applicationId = ($applicationId === false || $applicationId === null)
            ? null
            : (int) $applicationId;
        if ($type === 'appeal' && $applicationId === null) {
            http_response_code(422);
            exit('Select the rejected application you are appealing.');
        }
        if ($applicationId !== null) {
            $applicationQuery = $this->db->prepare(
                'SELECT id, status
                 FROM applications
                 WHERE id = :application_id AND student_id = :student_id
                 LIMIT 1'
            );
            $applicationQuery->execute([
                'application_id' => $applicationId,
                'student_id' => $user['id'],
            ]);
            $application = $applicationQuery->fetch(PDO::FETCH_ASSOC);
            if (!$application) {
                http_response_code(404);
                exit('The selected application was not found.');
            }
            if ($type === 'appeal' && $application['status'] !== 'rejected') {
                http_response_code(422);
                exit('Only a rejected application can be appealed.');
            }
        }

        if ($type === 'appeal') {
            $existingAppeal = $this->db->prepare(
                "SELECT id
                 FROM student_cases
                 WHERE student_id = :student_id
                   AND application_id = :application_id
                   AND case_type = 'appeal'
                   AND status NOT IN ('resolved', 'rejected', 'withdrawn')
                 LIMIT 1"
            );
            $existingAppeal->execute([
                'student_id' => $user['id'],
                'application_id' => $applicationId,
            ]);
            if ($existingAppeal->fetchColumn() !== false) {
                http_response_code(409);
                exit('An appeal for this application is already being handled.');
            }
        }

        $assignee = $this->findDefaultAssignee();
        if (!$assignee) {
            http_response_code(503);
            exit('There is no active staff member available to receive cases.');
        }

        try {
            $this->db->beginTransaction();
            $create = $this->db->prepare(
                "INSERT INTO student_cases
                    (case_type, student_id, application_id, assigned_to, subject, description)
                 VALUES
                    (:case_type, :student_id, :application_id, :assigned_to, :subject, :description)"
            );
            $create->execute([
                'case_type' => $type,
                'student_id' => $user['id'],
                'application_id' => $applicationId,
                'assigned_to' => $assignee['id'],
                'subject' => $subject,
                'description' => $description,
            ]);
            $caseId = (int) $this->db->lastInsertId();

            $conversation = $this->db->prepare(
                "INSERT INTO conversations (conversation_type, subject, created_by)
                 VALUES ('direct', :subject, :created_by)"
            );
            $conversation->execute([
                'subject' => mb_substr('Case #' . $caseId . ': ' . $subject, 0, 200),
                'created_by' => $user['id'],
            ]);
            $conversationId = (int) $this->db->lastInsertId();
            $participants = $this->db->prepare(
                'INSERT INTO conversation_participants (conversation_id, user_id)
                 VALUES (:conversation_id, :user_id)'
            );
            foreach ([(int) $user['id'], (int) $assignee['id']] as $participantId) {
                $participants->execute([
                    'conversation_id' => $conversationId,
                    'user_id' => $participantId,
                ]);
            }

            $message = $this->db->prepare(
                'INSERT INTO messages (conversation_id, sender_id, body)
                 VALUES (:conversation_id, :sender_id, :body)'
            );
            $message->execute([
                'conversation_id' => $conversationId,
                'sender_id' => $user['id'],
                'body' => $description,
            ]);
            $link = $this->db->prepare(
                'UPDATE student_cases
                 SET conversation_id = :conversation_id
                 WHERE id = :case_id'
            );
            $link->execute([
                'conversation_id' => $conversationId,
                'case_id' => $caseId,
            ]);
            $this->recordHistory($caseId, null, 'submitted', (int) $user['id'], $description);
            Notifications::create(
                $this->db,
                (int) $assignee['id'],
                ucfirst($type) . ' assigned to you',
                'A new case has been opened: ' . $subject
            );
            $this->recordAudit((int) $user['id'], $type . '_created', $caseId);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('EBursary student case creation error: ' . $exception->getMessage());
            http_response_code(500);
            exit('Your case could not be created.');
        }

        header('Location: /cases', true, 303);
        exit;
    }

    public function queue(): void
    {
        $user = $this->requireStaff($this->requireActiveUser());
        $query = $this->db->prepare(
            'SELECT c.id, c.case_type, c.subject, c.status, c.priority,
                    c.assigned_to, c.conversation_id, c.created_at, c.updated_at,
                    student.full_name AS student_name,
                    student.email AS student_email,
                    staff.full_name AS assignee_name,
                    a.application_number
             FROM student_cases c
             INNER JOIN users student ON student.id = c.student_id
             LEFT JOIN users staff ON staff.id = c.assigned_to
             LEFT JOIN applications a ON a.id = c.application_id
             ORDER BY
                CASE c.status
                    WHEN \'submitted\' THEN 0
                    WHEN \'under_review\' THEN 1
                    WHEN \'awaiting_student\' THEN 2
                    ELSE 3
                END,
                CASE c.priority
                    WHEN \'urgent\' THEN 0
                    WHEN \'high\' THEN 1
                    WHEN \'normal\' THEN 2
                    ELSE 3
                END,
                c.updated_at DESC
             LIMIT 200'
        );
        $query->execute();
        $cases = $query->fetchAll(PDO::FETCH_ASSOC);
        $historyByCase = $this->loadHistory($cases);
        $staffQuery = $this->db->query(
            "SELECT id, full_name, role
             FROM users
             WHERE role IN ('administrator', 'system_admin')
               AND is_active = 1 AND deleted_at IS NULL
             ORDER BY full_name"
        );
        $staff = $staffQuery->fetchAll(PDO::FETCH_ASSOC);
        $csrfToken = $this->csrfToken();
        $userName = $user['full_name'];
        $userRole = $user['role'] === 'system_admin'
            ? 'System Administrator'
            : 'Administrator';

        require dirname(__DIR__) . '/Views/cases/queue.php';
    }

    public function update(): void
    {
        $user = $this->requireStaff($this->requireActiveUser());
        $this->requirePostAndCsrf();
        $caseId = filter_var($_POST['case_id'] ?? null, FILTER_VALIDATE_INT);
        $newStatus = (string) ($_POST['status'] ?? '');
        $remarks = trim($this->postString('remarks'));
        $assigneeId = filter_var(
            $_POST['assigned_to'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            !$caseId || $caseId < 1 ||
            !in_array($newStatus, ['under_review', 'awaiting_student', 'resolved', 'rejected'], true) ||
            mb_strlen($remarks) < 3 ||
            mb_strlen($remarks) > 5000 ||
            ($assigneeId !== false && $assigneeId !== null && $assigneeId < 1)
        ) {
            http_response_code(422);
            exit('Select a valid status, provide an update of at least 3 characters, and choose a valid assignee.');
        }
        $assigneeId = ($assigneeId === false || $assigneeId === null)
            ? null
            : (int) $assigneeId;
        if ($assigneeId !== null && !$this->isStaff((int) $assigneeId)) {
            http_response_code(422);
            exit('The selected assignee is not an active staff account.');
        }

        try {
            $this->db->beginTransaction();
            $caseQuery = $this->db->prepare(
                'SELECT id, student_id, status, assigned_to, conversation_id
                 FROM student_cases
                 WHERE id = :case_id
                 FOR UPDATE'
            );
            $caseQuery->execute(['case_id' => $caseId]);
            $case = $caseQuery->fetch(PDO::FETCH_ASSOC);
            if (!$case) {
                $this->db->rollBack();
                http_response_code(404);
                exit('Case not found.');
            }
            if (in_array($case['status'], ['resolved', 'rejected', 'withdrawn'], true)) {
                $this->db->rollBack();
                http_response_code(409);
                exit('A closed case cannot be updated.');
            }

            $targetAssignee = $assigneeId ?? (int) $case['assigned_to'];
            if ($targetAssignee < 1 || !$this->isStaff($targetAssignee)) {
                $this->db->rollBack();
                http_response_code(409);
                exit('Assign this case to an active staff member before updating it.');
            }
            $update = $this->db->prepare(
                'UPDATE student_cases
                 SET status = :status,
                     assigned_to = :assigned_to,
                     staff_response = :staff_response,
                     resolved_at = :resolved_at
                 WHERE id = :case_id'
            );
            $update->execute([
                'status' => $newStatus,
                'assigned_to' => $targetAssignee,
                'staff_response' => $remarks,
                'resolved_at' => in_array($newStatus, ['resolved', 'rejected'], true)
                    ? date('Y-m-d H:i:s')
                    : null,
                'case_id' => $caseId,
            ]);
            $this->recordHistory(
                (int) $caseId,
                (string) $case['status'],
                $newStatus,
                (int) $user['id'],
                $remarks
            );
            if ($targetAssignee !== (int) $case['assigned_to']) {
                Notifications::create(
                    $this->db,
                    $targetAssignee,
                    'A case has been assigned to you',
                    'Case #' . $caseId . ' has been assigned to you.'
                );
            }
            if ($case['conversation_id'] !== null) {
                $participant = $this->db->prepare(
                    'INSERT INTO conversation_participants
                        (conversation_id, user_id)
                     VALUES (:conversation_id, :user_id)
                     ON DUPLICATE KEY UPDATE is_archived = 0'
                );
                $participant->execute([
                    'conversation_id' => $case['conversation_id'],
                    'user_id' => $targetAssignee,
                ]);
                $participant->execute([
                    'conversation_id' => $case['conversation_id'],
                    'user_id' => $user['id'],
                ]);
                if (
                    (int) $case['assigned_to'] > 0 &&
                    (int) $case['assigned_to'] !== $targetAssignee &&
                    (int) $case['assigned_to'] !== (int) $case['student_id'] &&
                    (int) $case['assigned_to'] !== (int) $user['id']
                ) {
                    $removeFormerAssignee = $this->db->prepare(
                        'DELETE FROM conversation_participants
                         WHERE conversation_id = :conversation_id
                           AND user_id = :user_id'
                    );
                    $removeFormerAssignee->execute([
                        'conversation_id' => $case['conversation_id'],
                        'user_id' => $case['assigned_to'],
                    ]);
                }
                $message = $this->db->prepare(
                    'INSERT INTO messages (conversation_id, sender_id, body)
                     VALUES (:conversation_id, :sender_id, :body)'
                );
                $message->execute([
                    'conversation_id' => $case['conversation_id'],
                    'sender_id' => $user['id'],
                    'body' => $remarks,
                ]);
                if (in_array($newStatus, ['resolved', 'rejected'], true)) {
                    $closeConversation = $this->db->prepare(
                        "UPDATE conversations
                         SET status = 'closed'
                         WHERE id = :conversation_id"
                    );
                    $closeConversation->execute([
                        'conversation_id' => $case['conversation_id'],
                    ]);
                }
            }
            Notifications::create(
                $this->db,
                (int) $case['student_id'],
                'Your case has been updated',
                'Case #' . $caseId . ' status: ' . str_replace('_', ' ', $newStatus) . '. ' . $remarks
            );
            $this->recordAudit((int) $user['id'], 'student_case_updated', (int) $caseId);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('EBursary student case update error: ' . $exception->getMessage());
            http_response_code(500);
            exit('The case could not be updated.');
        }

        header('Location: /admin/cases', true, 303);
        exit;
    }

    private function requireActiveUser(): array
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId < 1) {
            header('Location: /login', true, 303);
            exit;
        }
        $query = $this->db->prepare(
            'SELECT id, full_name, email, role
             FROM users
             WHERE id = :id AND is_active = 1 AND deleted_at IS NULL
             LIMIT 1'
        );
        $query->execute(['id' => $userId]);
        $user = $query->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            http_response_code(403);
            exit('Access denied.');
        }

        return $user;
    }

    private function requireStaff(array $user): array
    {
        if (!in_array($user['role'], ['administrator', 'system_admin'], true)) {
            http_response_code(403);
            exit('Access denied.');
        }

        return $user;
    }

    private function findDefaultAssignee(): ?array
    {
        $query = $this->db->query(
            "SELECT id
             FROM users
             WHERE role IN ('administrator', 'system_admin')
               AND is_active = 1 AND deleted_at IS NULL
             ORDER BY CASE role WHEN 'administrator' THEN 0 ELSE 1 END, id
             LIMIT 1"
        );
        $assignee = $query->fetch(PDO::FETCH_ASSOC);

        return $assignee ?: null;
    }

    private function isStaff(int $userId): bool
    {
        $query = $this->db->prepare(
            "SELECT 1
             FROM users
             WHERE id = :user_id
               AND role IN ('administrator', 'system_admin')
               AND is_active = 1 AND deleted_at IS NULL
             LIMIT 1"
        );
        $query->execute(['user_id' => $userId]);

        return $query->fetchColumn() !== false;
    }

    private function loadHistory(array $cases): array
    {
        if ($cases === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($cases), '?'));
        $query = $this->db->prepare(
            "SELECT h.case_id, h.previous_status, h.new_status, h.remarks,
                    h.changed_at, u.full_name AS changed_by_name
             FROM student_case_history h
             LEFT JOIN users u ON u.id = h.changed_by
             WHERE h.case_id IN ({$placeholders})
             ORDER BY h.changed_at DESC, h.id DESC"
        );
        $query->execute(array_values(array_column($cases, 'id')));
        $history = [];
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $entry) {
            $history[$entry['case_id']][] = $entry;
        }

        return $history;
    }

    private function recordHistory(
        int $caseId,
        ?string $previousStatus,
        string $newStatus,
        int $changedBy,
        string $remarks
    ): void {
        $query = $this->db->prepare(
            'INSERT INTO student_case_history
                (case_id, previous_status, new_status, changed_by, remarks)
             VALUES
                (:case_id, :previous_status, :new_status, :changed_by, :remarks)'
        );
        $query->execute([
            'case_id' => $caseId,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'changed_by' => $changedBy,
            'remarks' => $remarks,
        ]);
    }

    private function recordAudit(int $userId, string $action, int $caseId): void
    {
        $query = $this->db->prepare(
            'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, ip_address)
             VALUES (:user_id, :action, \'student_case\', :entity_id, :ip_address)'
        );
        $query->execute([
            'user_id' => $userId,
            'action' => $action,
            'entity_id' => $caseId,
            'ip_address' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
        ]);
    }

    private function requirePostAndCsrf(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }
        $token = $_POST['csrf_token'] ?? '';
        if (
            !is_string($token) ||
            !isset($_SESSION['csrf_token']) ||
            !hash_equals((string) $_SESSION['csrf_token'], $token)
        ) {
            http_response_code(419);
            exit('Your session expired. Reload the page and try again.');
        }
    }

    private function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION['csrf_token'];
    }

    private function postString(string $field): string
    {
        return is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
    }
}
