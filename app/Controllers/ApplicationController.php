<?php
declare(strict_types=1);

namespace App\Controllers;

use PDO;
use RuntimeException;

final class ApplicationController
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;

        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('Session is not initialized.');
        }
    }

    /**
     * Display the logged-in student's applications.
     */
    public function index(): void
    {
        if (empty($_SESSION['user_id'])) {
            header('Location: /login', true, 303);
            exit;
        }

        $studentId = (int) $_SESSION['user_id'];

        // Confirm that the account is active and belongs to a student.
        $userQuery = $this->db->prepare(
            'SELECT id, full_name, role, is_active
             FROM users
             WHERE id = :id
             LIMIT 1'
        );

        $userQuery->execute(['id' => $studentId]);

        $user = $userQuery->fetch(PDO::FETCH_ASSOC);

        if (
            !$user ||
            !(bool) $user['is_active'] ||
            $user['role'] !== 'student'
        ) {
            http_response_code(403);
            exit('Access denied.');
        }

        // Retrieve only applications belonging to this student.
        $applicationsQuery = $this->db->prepare(
            "SELECT
                a.id,
                a.application_number,
                a.requested_amount,
                a.allocated_amount,
                a.status,
                a.submission_date,
                a.created_at,
                ap.period_name,
                ap.opening_date,
                ap.closing_date,
                bp.name AS programme_name,
                bp.programme_type
             FROM applications a
             INNER JOIN application_periods ap
                ON ap.id = a.period_id
             INNER JOIN bursary_programmes bp
                ON bp.id = ap.programme_id
             WHERE a.student_id = :student_id
             ORDER BY a.created_at DESC"
        );

        $applicationsQuery->execute([
            'student_id' => $studentId,
        ]);

        $applications = $applicationsQuery->fetchAll(
            PDO::FETCH_ASSOC
        );

        // Application statistics.
        $statisticsQuery = $this->db->prepare(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'draft'
                    THEN 1 ELSE 0 END) AS drafts,
                SUM(CASE WHEN status IN (
                    'submitted',
                    'under_review',
                    'incomplete',
                    'returned',
                    'verified',
                    'recommended'
                ) THEN 1 ELSE 0 END) AS processing,
                SUM(CASE WHEN status IN (
                    'approved',
                    'allocated',
                    'disbursed'
                ) THEN 1 ELSE 0 END) AS successful,
                SUM(CASE WHEN status = 'rejected'
                    THEN 1 ELSE 0 END) AS rejected
             FROM applications
             WHERE student_id = :student_id"
        );

        $statisticsQuery->execute([
            'student_id' => $studentId,
        ]);

        $statistics = $statisticsQuery->fetch(PDO::FETCH_ASSOC);

        $statistics = [
            'total' => (int) ($statistics['total'] ?? 0),
            'drafts' => (int) ($statistics['drafts'] ?? 0),
            'processing' => (int) ($statistics['processing'] ?? 0),
            'successful' => (int) ($statistics['successful'] ?? 0),
            'rejected' => (int) ($statistics['rejected'] ?? 0),
        ];

        // Load the applications dashboard.
        require dirname(__DIR__) .
            '/Views/applications/index.php';
    }
}