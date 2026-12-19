<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use RuntimeException;
use Throwable;
use App\Support\Notifications;

final class SystemAdminController
{
    private const ROLES = [
        'student',
        'reviewer',
        'administrator',
        'system_admin'
    ];

    public function __construct(private PDO $db)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('Session is not initialized.');
        }
    }

    public function users(): void
    {
        $user = $this->requireSystemAdmin();
        $roleFilter = $_GET['role'] ?? '';
        $statusFilter = $_GET['status'] ?? '';
        $search = trim((string) ($_GET['q'] ?? ''));

        if (
            !is_string($roleFilter) ||
            ($roleFilter !== '' && !in_array($roleFilter, self::ROLES, true))
        ) {
            http_response_code(422);
            exit('Choose a valid role filter.');
        }

        if (
            !is_string($statusFilter) ||
            ($statusFilter !== '' && !in_array($statusFilter, ['active', 'inactive'], true))
        ) {
            http_response_code(422);
            exit('Choose a valid account status filter.');
        }

        if (strlen($search) > 120) {
            http_response_code(422);
            exit('Search text is too long.');
        }

        // Deleted accounts are excluded from the normal users list.
        $conditions = ['deleted_at IS NULL'];
        $parameters = [];

        if ($roleFilter !== '') {
            $conditions[] = 'role = :role';
            $parameters['role'] = $roleFilter;
        }

        if ($statusFilter !== '') {
            $conditions[] = 'is_active = :is_active';
            $parameters['is_active'] = $statusFilter === 'active' ? 1 : 0;
        }

        if ($search !== '') {
            $conditions[] = '(full_name LIKE :name OR email LIKE :email OR username LIKE :username)';
            $needle = '%' . $search . '%';
            $parameters['name'] = $needle;
            $parameters['email'] = $needle;
            $parameters['username'] = $needle;
        }

        $where = ' WHERE ' . implode(' AND ', $conditions);

        $statement = $this->db->prepare(
            'SELECT id, full_name, email, username, role, is_active,
                    must_change_password, created_at
             FROM users' . $where . '
             ORDER BY created_at DESC, id DESC'
        );

        $statement->execute($parameters);
        $users = $statement->fetchAll(PDO::FETCH_ASSOC);

        $csrfToken = $this->csrfToken();
        $temporaryPassword = $_SESSION['system_admin_temp_password'] ?? null;
        $temporaryAccount = $_SESSION['system_admin_temp_account'] ?? null;

        unset(
            $_SESSION['system_admin_temp_password'],
            $_SESSION['system_admin_temp_account']
        );

        require dirname(__DIR__) . '/Views/system_admin/users.php';
    }

    public function createUser(): void
    {
        $user = $this->requireSystemAdmin();

        if (!$this->isPost() || !$this->verifyCsrf()) {
            http_response_code(419);
            exit('Your session expired. Reload the page and try again.');
        }

        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $role = $_POST['role'] ?? '';
        $status = $_POST['is_active'] ?? '';

        if (
            $fullName === '' ||
            strlen($fullName) > 150 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 190 ||
            !preg_match('/\A[a-z0-9][a-z0-9._-]{2,79}\z/', $username) ||
            !is_string($role) ||
            !in_array($role, ['administrator', 'reviewer'], true) ||
            !in_array($status, ['0', '1'], true)
        ) {
            http_response_code(422);
            exit('Enter valid account details and choose Reviewer or Administrator.');
        }

        $temporaryPassword = bin2hex(random_bytes(9)) . 'aA!';

        try {
            $this->db->beginTransaction();

            $insert = $this->db->prepare(
                'INSERT INTO users
                    (full_name, email, username, password_hash, role,
                     is_active, must_change_password)
                 VALUES
                    (:full_name, :email, :username, :password_hash, :role,
                     :is_active, 1)'
            );

            $insert->execute([
                'full_name' => $fullName,
                'email' => $email,
                'username' => $username,
                'password_hash' => password_hash($temporaryPassword, PASSWORD_DEFAULT),
                'role' => $role,
                'is_active' => (int) $status,
            ]);

            $accountId = (int) $this->db->lastInsertId();

            $this->recordAudit(
                (int) $user['id'],
                'user_account_created',
                $accountId,
                'user',
                'role=' . $role . '; active=' . $status
            );

            $this->db->commit();

            $_SESSION['system_admin_temp_password'] = $temporaryPassword;
            $_SESSION['system_admin_temp_account'] = $username;

            header('Location: /system/users?created=1', true, 303);
            exit;

        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            if ($exception instanceof \PDOException && $exception->getCode() === '23000') {
                http_response_code(409);
                exit('An account already uses that email address or username.');
            }

            error_log('EBursary system account creation error: ' . $exception->getMessage());

            http_response_code(500);
            exit('The account could not be created.');
        }
    }

    public function userDetails(): void
    {
        $user = $this->requireSystemAdmin();

        $targetId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$targetId || $targetId < 1) {
            http_response_code(400);
            exit('A valid user account is required.');
        }

        // Deleted accounts cannot be opened through normal account details.
        $statement = $this->db->prepare(
            'SELECT id, full_name, email, username, role, is_active,
                    must_change_password, created_at, updated_at
             FROM users
             WHERE id = :id AND deleted_at IS NULL
             LIMIT 1'
        );

        $statement->execute(['id' => $targetId]);

        $account = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$account) {
            http_response_code(404);
            exit('User account not found.');
        }

        $activity = $this->db->prepare(
            "SELECT action, entity_type, entity_id, details, ip_address, created_at
             FROM audit_logs
             WHERE user_id = :actor_id
                OR (entity_id = :target_id AND entity_type IN ('user', 'user_or_setting'))
             ORDER BY created_at DESC, id DESC
             LIMIT 100"
        );

        $activity->execute([
            'actor_id' => $targetId,
            'target_id' => $targetId,
        ]);

        $events = $activity->fetchAll(PDO::FETCH_ASSOC);

        $temporaryPassword = $_SESSION['system_admin_temp_password'] ?? null;
        $temporaryAccount = $_SESSION['system_admin_temp_account'] ?? null;

        unset(
            $_SESSION['system_admin_temp_password'],
            $_SESSION['system_admin_temp_account']
        );

        $csrfToken = $this->csrfToken();

        require dirname(__DIR__) . '/Views/system_admin/user_details.php';
    }

    public function resetPassword(): void
    {
        $user = $this->requireSystemAdmin();

        if (!$this->isPost() || !$this->verifyCsrf()) {
            http_response_code(419);
            exit('Your session expired. Reload the page and try again.');
        }

        $targetId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);

        if (!$targetId || $targetId < 1 || $targetId === (int) $user['id']) {
            http_response_code(422);
            exit('Choose another valid account to reset.');
        }

        $temporaryPassword = bin2hex(random_bytes(9)) . 'aA!';

        try {
            $this->db->beginTransaction();

            // Prevent password resets on deleted accounts.
            $target = $this->db->prepare(
                'SELECT id
                 FROM users
                 WHERE id = :id AND deleted_at IS NULL
                 FOR UPDATE'
            );

            $target->execute(['id' => $targetId]);

            if (!$target->fetchColumn()) {
                $this->db->rollBack();
                http_response_code(404);
                exit('User account not found.');
            }

            $update = $this->db->prepare(
                'UPDATE users
                 SET password_hash = :password_hash,
                     must_change_password = 1
                 WHERE id = :id AND deleted_at IS NULL'
            );

            $update->execute([
                'password_hash' => password_hash($temporaryPassword, PASSWORD_DEFAULT),
                'id' => $targetId,
            ]);

            $this->recordAudit(
                (int) $user['id'],
                'password_reset_initiated',
                (int) $targetId,
                'user'
            );

            $this->db->commit();

            $_SESSION['system_admin_temp_password'] = $temporaryPassword;
            $_SESSION['system_admin_temp_account'] = 'account #' . $targetId;

            header('Location: /system/users/view?id=' . (int) $targetId, true, 303);
            exit;

        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('EBursary system password reset error: ' . $exception->getMessage());

            http_response_code(500);
            exit('The password reset could not be completed.');
        }
    }

    public function updateUser(): void
    {
        $user = $this->requireSystemAdmin();

        if (!$this->isPost() || !$this->verifyCsrf()) {
            http_response_code(419);
            exit('Your session expired. Reload the page and try again.');
        }

        $targetId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        $role = $_POST['role'] ?? '';
        $active = ($_POST['is_active'] ?? '') === '1' ? 1 : 0;

        if (
            !$targetId ||
            $targetId < 1 ||
            !is_string($role) ||
            !in_array($role, self::ROLES, true)
        ) {
            http_response_code(422);
            exit('Choose a valid user role and account state.');
        }

        if ($targetId === (int) $user['id']) {
            http_response_code(409);
            exit('You cannot change your own account role or active state.');
        }

        try {
            $this->db->beginTransaction();

            // Deleted accounts cannot be edited.
            $lookup = $this->db->prepare(
                'SELECT role, is_active
                 FROM users
                 WHERE id = :id AND deleted_at IS NULL
                 FOR UPDATE'
            );

            $lookup->execute(['id' => $targetId]);

            $target = $lookup->fetch(PDO::FETCH_ASSOC);

            if (!$target) {
                $this->db->rollBack();
                http_response_code(404);
                exit('User account not found.');
            }

            if (
                $target['role'] === 'system_admin' &&
                (int) $target['is_active'] === 1 &&
                ($role !== 'system_admin' || $active === 0)
            ) {
                $remaining = $this->db->prepare(
                    "SELECT COUNT(*)
                     FROM users
                     WHERE role = 'system_admin'
                       AND is_active = 1
                       AND id <> :id
                       AND deleted_at IS NULL"
                );

                $remaining->execute(['id' => $targetId]);

                if ((int) $remaining->fetchColumn() < 1) {
                    $this->db->rollBack();
                    http_response_code(409);
                    exit('At least one other active system administrator must remain.');
                }
            }

            $update = $this->db->prepare(
                'UPDATE users
                 SET role = :role,
                     is_active = :is_active
                 WHERE id = :id AND deleted_at IS NULL'
            );

            $update->execute([
                'role' => $role,
                'is_active' => $active,
                'id' => $targetId,
            ]);

            $this->recordAudit(
                (int) $user['id'],
                'user_account_updated',
                $targetId
            );

            $this->db->commit();

            header('Location: /system/users?updated=1', true, 303);
            exit;

        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('EBursary system user update error: ' . $exception->getMessage());

            http_response_code(500);
            exit('The user account could not be updated.');
        }
    }

    /**
     * Soft-delete a user account.
     */
    public function deleteUser(): void
    {
        $user = $this->requireSystemAdmin();

        if (!$this->isPost() || !$this->verifyCsrf()) {
            http_response_code(419);
            exit('Your session expired. Reload the page and try again.');
        }

        $targetId = filter_var(
            $_POST['user_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$targetId || $targetId < 1) {
            http_response_code(422);
            exit('Choose a valid account.');
        }

        if ($targetId === (int) $user['id']) {
            http_response_code(409);
            exit('You cannot delete your own System Administrator account.');
        }

        try {
            $this->db->beginTransaction();

            $lookup = $this->db->prepare(
                'SELECT id, role, is_active
                 FROM users
                 WHERE id = :id AND deleted_at IS NULL
                 FOR UPDATE'
            );

            $lookup->execute(['id' => $targetId]);

            $target = $lookup->fetch(PDO::FETCH_ASSOC);

            if (!$target) {
                $this->db->rollBack();
                http_response_code(404);
                exit('Account not found or already deleted.');
            }

            // Do not allow deletion of the last active System Administrator.
            if (
                $target['role'] === 'system_admin' &&
                (int) $target['is_active'] === 1
            ) {
                $remaining = $this->db->prepare(
                    "SELECT COUNT(*)
                     FROM users
                     WHERE role = 'system_admin'
                       AND is_active = 1
                       AND deleted_at IS NULL
                       AND id <> :id"
                );

                $remaining->execute(['id' => $targetId]);

                if ((int) $remaining->fetchColumn() < 1) {
                    $this->db->rollBack();
                    http_response_code(409);
                    exit('You cannot delete the last active System Administrator.');
                }
            }

            $delete = $this->db->prepare(
                'UPDATE users
                 SET is_active = 0,
                     deleted_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND deleted_at IS NULL'
            );

            $delete->execute(['id' => $targetId]);

            $this->recordAudit(
                (int) $user['id'],
                'user_account_deleted',
                (int) $targetId,
                'user',
                'Soft-deleted account. Previous role: ' . $target['role']
            );

            $this->db->commit();

            header('Location: /system/users?deleted=1', true, 303);
            exit;

        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('EBursary user deletion error: ' . $exception->getMessage());

            http_response_code(500);
            exit('The account could not be deleted.');
        }
    }

    public function settings(): void
    {
        $user = $this->requireSystemAdmin();

        $settings = $this->db->query(
            "SELECT id, setting_key, setting_value, description, updated_at
             FROM system_settings
             WHERE LOWER(setting_key) NOT REGEXP
                'password|secret|token|credential|api[_-]?key'
             ORDER BY setting_key"
        )->fetchAll(PDO::FETCH_ASSOC);

        $csrfToken = $this->csrfToken();

        require dirname(__DIR__) . '/Views/system_admin/settings.php';
    }

    public function updateSetting(): void
    {
        $user = $this->requireSystemAdmin();

        if (!$this->isPost() || !$this->verifyCsrf()) {
            http_response_code(419);
            exit('Your session expired. Reload the page and try again.');
        }

        $settingId = filter_var($_POST['setting_id'] ?? null, FILTER_VALIDATE_INT);
        $value = $_POST['setting_value'] ?? null;

        if (!$settingId || $settingId < 1 || !is_string($value) || strlen($value) > 5000) {
            http_response_code(422);
            exit('Enter a valid system setting value.');
        }

        $statement = $this->db->prepare(
            "UPDATE system_settings
             SET setting_value = :value,
                 updated_by = :updated_by
             WHERE id = :id
               AND LOWER(setting_key) NOT REGEXP
                   'password|secret|token|credential|api[_-]?key'"
        );

        $statement->execute([
            'value' => $value,
            'updated_by' => $user['id'],
            'id' => $settingId,
        ]);

        if ($statement->rowCount() === 0) {
            $check = $this->db->prepare(
                'SELECT setting_key FROM system_settings WHERE id = :id'
            );

            $check->execute(['id' => $settingId]);
            $settingKey = $check->fetchColumn();

            if ($settingKey === false) {
                http_response_code(404);
                exit('System setting not found.');
            }

            if (preg_match(
                '/password|secret|token|credential|api[_-]?key/i',
                (string) $settingKey
            )) {
                http_response_code(403);
                exit('Sensitive system settings cannot be edited here.');
            }
        }

        $this->recordAudit(
            (int) $user['id'],
            'system_setting_updated',
            $settingId
        );

        header('Location: /system/settings?updated=1', true, 303);
        exit;
    }

    public function createSetting(): void
    {
        $user = $this->requireSystemAdmin();

        if (!$this->isPost() || !$this->verifyCsrf()) {
            http_response_code(419);
            exit('Your session expired. Reload the page and try again.');
        }

        $key = $_POST['setting_key'] ?? '';
        $value = $_POST['setting_value'] ?? '';
        $description = $_POST['description'] ?? '';

        if (
            !is_string($key) ||
            !is_string($value) ||
            !is_string($description) ||
            !preg_match('/^[a-z][a-z0-9._-]{1,149}$/', $key) ||
            strlen($value) > 5000 ||
            strlen($description) > 255 ||
            preg_match('/password|secret|token|credential|api[_-]?key/i', $key)
        ) {
            http_response_code(422);
            exit('Use a valid non-secret setting key and values within the length limits.');
        }

        $existing = $this->db->prepare(
            'SELECT id FROM system_settings
             WHERE setting_key = :setting_key
             LIMIT 1'
        );

        $existing->execute(['setting_key' => $key]);

        if ($existing->fetchColumn()) {
            http_response_code(409);
            exit('That setting key already exists.');
        }

        try {
            $this->db->beginTransaction();

            $insert = $this->db->prepare(
                'INSERT INTO system_settings
                    (setting_key, setting_value, description, updated_by)
                 VALUES
                    (:setting_key, :setting_value, :description, :updated_by)'
            );

            $insert->execute([
                'setting_key' => $key,
                'setting_value' => $value,
                'description' => $description !== '' ? $description : null,
                'updated_by' => $user['id'],
            ]);

            $this->recordAudit(
                (int) $user['id'],
                'system_setting_created',
                (int) $this->db->lastInsertId()
            );

            $this->db->commit();

            header('Location: /system/settings?updated=1', true, 303);
            exit;

        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('EBursary system setting creation error: ' . $exception->getMessage());

            http_response_code(500);
            exit('The system setting could not be created.');
        }
    }

    public function announcements(): void
    {
        $user = $this->requireSystemAdmin();
        $announcements = $this->db->query(
            'SELECT a.id, a.title, a.body, a.audience, a.published_at,
                    u.full_name AS author_name
             FROM system_announcements a
             LEFT JOIN users u ON u.id = a.created_by
             ORDER BY a.published_at DESC, a.id DESC
             LIMIT 100'
        )->fetchAll(PDO::FETCH_ASSOC);
        $csrfToken = $this->csrfToken();

        require dirname(__DIR__) . '/Views/system_admin/announcements.php';
    }

    public function createAnnouncement(): void
    {
        $user = $this->requireSystemAdmin();
        if (!$this->isPost() || !$this->verifyCsrf()) {
            http_response_code(419);
            exit('Your session expired. Reload the page and try again.');
        }

        $title = trim(is_string($_POST['title'] ?? null) ? $_POST['title'] : '');
        $body = trim(is_string($_POST['body'] ?? null) ? $_POST['body'] : '');
        $audience = $_POST['audience'] ?? '';
        $allowedAudiences = [
            'all',
            'student',
            'reviewer',
            'administrator',
            'system_admin',
        ];
        if (
            mb_strlen($title) < 3 ||
            mb_strlen($title) > 200 ||
            mb_strlen($body) < 10 ||
            mb_strlen($body) > 10000 ||
            !is_string($audience) ||
            !in_array($audience, $allowedAudiences, true)
        ) {
            http_response_code(422);
            exit('Enter a title, message and valid announcement audience.');
        }

        try {
            $this->db->beginTransaction();
            $insert = $this->db->prepare(
                'INSERT INTO system_announcements (title, body, audience, created_by)
                 VALUES (:title, :body, :audience, :created_by)'
            );
            $insert->execute([
                'title' => $title,
                'body' => $body,
                'audience' => $audience,
                'created_by' => $user['id'],
            ]);
            $announcementId = (int) $this->db->lastInsertId();

            if ($audience === 'all') {
                $recipients = $this->db->query(
                    'SELECT id FROM users
                     WHERE is_active = 1 AND deleted_at IS NULL'
                );
            } else {
                $recipients = $this->db->prepare(
                    'SELECT id FROM users
                     WHERE role = :audience
                       AND is_active = 1 AND deleted_at IS NULL'
                );
                $recipients->execute(['audience' => $audience]);
            }

            $recipientIds = $recipients->fetchAll(PDO::FETCH_COLUMN);
            foreach ($recipientIds as $recipientId) {
                Notifications::create($this->db, (int) $recipientId, $title, $body);
            }
            $this->recordAudit(
                (int) $user['id'],
                'system_announcement_published',
                $announcementId,
                'system_announcement',
                'audience=' . $audience . '; recipients=' . count($recipientIds)
            );
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('EBursary announcement publication error: ' . $exception->getMessage());
            http_response_code(500);
            exit('The announcement could not be published.');
        }

        header(
            'Location: /system/announcements?published=' . count($recipientIds),
            true,
            303
        );
        exit;
    }

    public function auditLogs(): void
    {
        $user = $this->requireSystemAdmin();
        $securityView = false;
        $events = $this->loadAuditEvents();

        require dirname(__DIR__) . '/Views/system_admin/audit_logs.php';
    }

    public function security(): void
    {
        $user = $this->requireSystemAdmin();
        $securityView = true;
        $events = $this->loadAuditEvents();

        require dirname(__DIR__) . '/Views/system_admin/audit_logs.php';
    }

    public function applicationOversight(): void
    {
        $user = $this->requireSystemAdmin();

        $summary = $this->db->query(
            'SELECT status, COUNT(*) AS application_count
             FROM applications
             GROUP BY status
             ORDER BY status'
        )->fetchAll(PDO::FETCH_ASSOC);

        $applications = $this->db->query(
            'SELECT a.id, a.application_number, a.requested_amount,
                    a.allocated_amount, a.status, a.submission_date,
                    ap.period_name, bp.name AS programme_name,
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
             ORDER BY a.updated_at DESC, a.id DESC
             LIMIT 500'
        )->fetchAll(PDO::FETCH_ASSOC);

        $csrfToken = $this->csrfToken();

        require dirname(__DIR__) . '/Views/system_admin/application_oversight.php';
    }

    private function loadAuditEvents(): array
    {
        return $this->db->query(
            'SELECT al.action, al.entity_type, al.entity_id,
                    al.details, al.ip_address, al.created_at,
                    u.full_name AS actor_name
             FROM audit_logs al
             LEFT JOIN users u ON u.id = al.user_id
             ORDER BY al.created_at DESC, al.id DESC
             LIMIT 200'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    private function requireSystemAdmin(): array
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId < 1) {
            header('Location: /login', true, 303);
            exit;
        }

        // The administrator must be active and not soft-deleted.
        $statement = $this->db->prepare(
            "SELECT id, full_name
             FROM users
             WHERE id = :id
               AND role = 'system_admin'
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

    private function recordAudit(
        int $userId,
        string $action,
        int $entityId,
        string $entityType = 'user_or_setting',
        ?string $details = null
    ): void {
        $statement = $this->db->prepare(
            'INSERT INTO audit_logs
                (user_id, action, entity_type, entity_id, details, ip_address)
             VALUES
                (:user_id, :action, :entity_type, :entity_id, :details, :ip_address)'
        );

        $statement->execute([
            'user_id' => $userId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'details' => $details,
            'ip_address' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
        ]);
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