<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final class Application
{
    public function __construct(
        private PDO $db
    ) {
    }

    /**
     * Retrieve all applications belonging to one student.
     */
    public function getForStudent(int $studentId): array
    {
        $sql = "
            SELECT
                a.id,
                a.application_number,
                a.requested_amount,
                a.allocated_amount,
                a.status,
                a.submission_date,
                a.created_at,
                a.updated_at,
                p.id AS period_id,
                p.period_name,
                bp.name AS programme_name,
                bp.programme_type
            FROM applications a
            INNER JOIN application_periods p
                ON p.id = a.period_id
            INNER JOIN bursary_programmes bp
                ON bp.id = p.programme_id
            WHERE a.student_id = :student_id
            ORDER BY a.created_at DESC
        ";

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'student_id' => $studentId,
        ]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retrieve one application belonging to a specific student.
     */
    public function findForStudent(
        int $applicationId,
        int $studentId
    ): ?array {
        $sql = "
            SELECT
                a.*,
                p.period_name,
                bp.name AS programme_name,
                bp.programme_type
            FROM applications a
            INNER JOIN application_periods p
                ON p.id = a.period_id
            INNER JOIN bursary_programmes bp
                ON bp.id = p.programme_id
            WHERE a.id = :application_id
                AND a.student_id = :student_id
            LIMIT 1
        ";

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'application_id' => $applicationId,
            'student_id' => $studentId,
        ]);

        $application = $statement->fetch(PDO::FETCH_ASSOC);

        return $application ?: null;
    }
}
