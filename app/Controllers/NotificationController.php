<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use RuntimeException;

final class NotificationController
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
        $statement = $this->db->prepare(
            'SELECT id, title, message, is_read, created_at
             FROM notifications
             WHERE user_id = :user_id
             ORDER BY created_at DESC, id DESC
             LIMIT 100'
        );
        $statement->execute(['user_id' => $user['id']]);
        $notifications = $statement->fetchAll(PDO::FETCH_ASSOC);
        $csrfToken = $this->csrfToken();

        require dirname(__DIR__) . '/Views/notifications/index.php';
    }

    public function markRead(): void
    {
        $user = $this->requireActiveUser();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            return;
        }
        if (!$this->verifyCsrf()) {
            http_response_code(419);
            exit('Your session expired. Reload the page and try again.');
        }

        $notificationId = filter_var(
            $_POST['notification_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        if (!$notificationId || $notificationId < 1) {
            http_response_code(422);
            exit('Choose a valid notification.');
        }

        $statement = $this->db->prepare(
            'UPDATE notifications SET is_read = 1
             WHERE id = :id AND user_id = :user_id'
        );
        $statement->execute([
            'id' => $notificationId,
            'user_id' => $user['id'],
        ]);
        if ($statement->rowCount() === 0) {
            $exists = $this->db->prepare(
                'SELECT id FROM notifications
                 WHERE id = :id AND user_id = :user_id'
            );
            $exists->execute([
                'id' => $notificationId,
                'user_id' => $user['id'],
            ]);
            if (!$exists->fetchColumn()) {
                http_response_code(404);
                exit('Notification not found.');
            }
        }

        header('Location: /notifications', true, 303);
        exit;
    }

    private function requireActiveUser(): array
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId < 1) {
            header('Location: /login', true, 303);
            exit;
        }

        $statement = $this->db->prepare(
            'SELECT id, full_name, role
             FROM users
             WHERE id = :id AND is_active = 1
             LIMIT 1'
        );
        $statement->execute(['id' => $userId]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            http_response_code(403);
            exit('Access denied.');
        }

        return $user;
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
