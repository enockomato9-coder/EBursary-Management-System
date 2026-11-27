<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use RuntimeException;

final class ProgrammeController
{
    public function __construct(private PDO $db)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('Session is not initialized.');
        }
    }

    public function index(): void
    {
        $user = $this->requireStudent();
        $programmePeriods = $this->findAvailablePeriods((int) $user['id']);

        require dirname(__DIR__) . '/Views/programmes/index.php';
    }

    public function details(): void
    {
        $user = $this->requireStudent();
        $studentId = (int) $user['id'];
        $periodId = filter_input(INPUT_GET, 'period_id', FILTER_VALIDATE_INT);

        if (!$periodId || $periodId < 1) {
            http_response_code(400);
            exit('A valid application period is required.');
        }

        $periods = $this->findAvailablePeriods($studentId, $periodId);
        $period = $periods[0] ?? null;

        if ($period === null) {
            http_response_code(404);
            exit('The bursary programme is unavailable for this student.');
        }

        $requirementsQuery = $this->db->prepare(
            'SELECT id, document_name, description, is_mandatory,
                    allowed_formats, max_size_mb
             FROM programme_required_documents
             WHERE programme_id = :programme_id
             ORDER BY is_mandatory DESC, document_name'
        );
        $requirementsQuery->execute([
            'programme_id' => $period['programme_id'],
        ]);
        $requirements = $requirementsQuery->fetchAll(PDO::FETCH_ASSOC);

        require dirname(__DIR__) . '/Views/programmes/details.php';
    }

    private function findAvailablePeriods(
        int $studentId,
        ?int $periodId = null
    ): array {
        $periodFilter = $periodId === null ? '' : 'AND ap.id = :period_id';
        $statement = $this->db->prepare(
            "SELECT
                ap.id AS period_id,
                ap.period_name,
                ap.opening_date,
                ap.closing_date,
                bp.id AS programme_id,
                bp.name AS programme_name,
                bp.programme_type,
                bp.description,
                bp.eligibility_criteria,
                c.name AS county_name,
                co.name AS constituency_name,
                CASE
                    WHEN ap.opening_date > CURRENT_DATE THEN 'upcoming'
                    ELSE 'open'
                END AS period_status
             FROM application_periods ap
             INNER JOIN bursary_programmes bp
                ON bp.id = ap.programme_id
             LEFT JOIN counties c
                ON c.id = bp.county_id
             LEFT JOIN constituencies co
                ON co.id = bp.constituency_id
             INNER JOIN student_profiles sp
                ON sp.user_id = :student_id
             WHERE bp.is_active = 1
                AND ap.closing_date >= CURRENT_DATE
                AND (
                    (bp.programme_type = 'county'
                        AND bp.county_id = sp.county_id)
                    OR
                    (bp.programme_type = 'ng_cdf'
                        AND bp.constituency_id = sp.constituency_id)
                )
                $periodFilter
             ORDER BY ap.opening_date, bp.name"
        );

        $parameters = ['student_id' => $studentId];
        if ($periodId !== null) {
            $parameters['period_id'] = $periodId;
        }
        $statement->execute($parameters);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function requireStudent(): array
    {
        $studentId = (int) ($_SESSION['user_id'] ?? 0);
        if ($studentId < 1) {
            header('Location: /login', true, 303);
            exit;
        }

        $statement = $this->db->prepare(
            "SELECT id, full_name
             FROM users
             WHERE id = :id AND role = 'student' AND is_active = 1
             LIMIT 1"
        );
        $statement->execute(['id' => $studentId]);

        $user = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            http_response_code(403);
            exit('Access denied.');
        }

        return $user;
    }
}
