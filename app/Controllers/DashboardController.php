<?php
declare(strict_types=1);

namespace App\Controllers;

use PDO;
use RuntimeException;

final class DashboardController
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;

        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('Session is not initialized.');
        }
    }

    public function index(): void
    {
        if (empty($_SESSION['user_id'])) {
            header('Location: /login', true, 303);
            exit;
        }

        $userId = (int) $_SESSION['user_id'];

        // Retrieve the authenticated user's account.
        $statement = $this->db->prepare(
            'SELECT id, full_name, email, role, is_active
             FROM users
             WHERE id = :id
             LIMIT 1'
        );

        $statement->execute(['id' => $userId]);

        $user = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$user || !(bool) $user['is_active']) {
            $_SESSION = [];
            session_destroy();

            header('Location: /login', true, 303);
            exit;
        }

        $_SESSION['last_activity'] = time();

        $views = [
            'student' => 'student',
            'reviewer' => 'reviewer',
            'administrator' => 'administrator',
            'system_admin' => 'system_admin',
        ];

        $role = $user['role'];

        if (!isset($views[$role])) {
            http_response_code(403);
            exit('Access denied.');
        }

        /*
        |--------------------------------------------------------------------------
        | Student dashboard data
        |--------------------------------------------------------------------------
        */

        $applicationStats = [
            'total' => 0,
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
        ];

        $recentApplications = [];

        if ($role === 'student') {

            // Retrieve application statistics belonging to this student.
            $statsQuery = $this->db->prepare(
                "SELECT
                    COUNT(*) AS total,

                    SUM(
                        CASE
                            WHEN status IN (
                                'submitted',
                                'under_review',
                                'incomplete',
                                'returned',
                                'verified',
                                'recommended'
                            )
                            THEN 1 ELSE 0
                        END
                    ) AS pending,

                    SUM(
                        CASE
                            WHEN status IN (
                                'approved',
                                'allocated',
                                'disbursed'
                            )
                            THEN 1 ELSE 0
                        END
                    ) AS approved,

                    SUM(
                        CASE
                            WHEN status = 'rejected'
                            THEN 1 ELSE 0
                        END
                    ) AS rejected

                 FROM applications
                 WHERE student_id = :student_id"
            );

            $statsQuery->execute([
                'student_id' => $userId,
            ]);

            $stats = $statsQuery->fetch(PDO::FETCH_ASSOC);

            if ($stats) {
                $applicationStats = [
                    'total' => (int) $stats['total'],
                    'pending' => (int) $stats['pending'],
                    'approved' => (int) $stats['approved'],
                    'rejected' => (int) $stats['rejected'],
                ];
            }

            // Retrieve the five most recent applications.
            $applicationsQuery = $this->db->prepare(
                "SELECT
                    a.id,
                    a.application_number,
                    a.requested_amount,
                    a.allocated_amount,
                    a.status,
                    a.submission_date,
                    ap.period_name,
                    bp.name AS programme_name,
                    bp.programme_type

                 FROM applications a

                 INNER JOIN application_periods ap
                    ON ap.id = a.period_id

                 INNER JOIN bursary_programmes bp
                    ON bp.id = ap.programme_id

                 WHERE a.student_id = :student_id

                 ORDER BY a.created_at DESC

                 LIMIT 5"
            );

            $applicationsQuery->execute([
                'student_id' => $userId,
            ]);

            $recentApplications = $applicationsQuery->fetchAll(
                PDO::FETCH_ASSOC
            );
        }

        http_response_code(200);

        require dirname(__DIR__) .
            '/Views/dashboard/' . $views[$role] . '.php';
    }
}
