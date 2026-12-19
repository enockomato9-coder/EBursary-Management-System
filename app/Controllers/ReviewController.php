<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use RuntimeException;
use Throwable;
use App\Support\Notifications;

final class ReviewController
{
    private const DECISIONS = [
        'verified',
        'recommended',
        'rejected',
        'incomplete',
    ];

    public function __construct(private PDO $db)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('Session is not initialized.');
        }
    }

    public function assigned(): void
    {
        $user = $this->requireReviewer();
        $history = false;
        $applications = $this->findReviewerApplications((int) $user['id'], false);

        require dirname(__DIR__) . '/Views/review/assigned.php';
    }

    public function history(): void
    {
        $user = $this->requireReviewer();
        $history = true;
        $applications = $this->findReviewerApplications((int) $user['id'], true);

        require dirname(__DIR__) . '/Views/review/assigned.php';
    }

    public function pending(): void
    {
        $this->assigned();
    }

    public function inProgress(): void
    {
        $this->assigned();
    }

    public function completed(): void
    {
        $this->history();
    }

    public function show(): void
    {
        $user = $this->requireReviewer();
        $applicationId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$applicationId || $applicationId < 1) {
            http_response_code(400);
            exit('A valid application is required.');
        }

        $application = $this->findAuthorizedApplication(
            (int) $applicationId,
            (int) $user['id']
        );
        if (!$application) {
            http_response_code(404);
            exit('Application not found or not assigned to you.');
        }

        $documentsQuery = $this->db->prepare(
            'SELECT id, document_type, original_filename, file_size, uploaded_at
             FROM application_documents
             WHERE application_id = :application_id
             ORDER BY uploaded_at, id'
        );
        $documentsQuery->execute(['application_id' => $applicationId]);
        $documents = $documentsQuery->fetchAll(PDO::FETCH_ASSOC);

        $reviewsQuery = $this->db->prepare(
            'SELECT ar.decision, ar.comments, ar.reviewed_at,
                    u.full_name AS reviewer_name, ws.stage_name
             FROM application_reviews ar
             INNER JOIN users u ON u.id = ar.reviewer_id
             INNER JOIN programme_workflow_stages ws
                ON ws.id = ar.workflow_stage_id
             WHERE ar.application_id = :application_id
             ORDER BY ar.reviewed_at DESC, ar.id DESC'
        );
        $reviewsQuery->execute(['application_id' => $applicationId]);
        $reviews = $reviewsQuery->fetchAll(PDO::FETCH_ASSOC);

        $csrfToken = $this->csrfToken();
        $canReview = (bool) $application['can_review'];

        require dirname(__DIR__) . '/Views/review/show.php';
    }

    public function submit(): void
    {
        $user = $this->requireReviewer();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            return;
        }
        if (!$this->verifyCsrf()) {
            http_response_code(419);
            exit('Your session expired. Reload the review page and try again.');
        }

        $applicationId = filter_var(
            $_POST['application_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        $decision = $_POST['decision'] ?? '';
        $comments = $_POST['comments'] ?? '';
        if (
            !$applicationId ||
            $applicationId < 1 ||
            !is_string($decision) ||
            !in_array($decision, self::DECISIONS, true) ||
            !is_string($comments) ||
            strlen(trim($comments)) < 5 ||
            strlen($comments) > 5000
        ) {
            http_response_code(422);
            exit('Enter a valid recommendation and review comment.');
        }
        $comments = trim($comments);

        try {
            $this->db->beginTransaction();
            $lock = $this->db->prepare(
                'SELECT id FROM applications WHERE id = :id FOR UPDATE'
            );
            $lock->execute(['id' => $applicationId]);
            if (!$lock->fetchColumn()) {
                $this->db->rollBack();
                http_response_code(404);
                exit('Application not found.');
            }

            $application = $this->findCurrentStage(
                (int) $applicationId,
                (int) $user['id']
            );
            if ($application === null) {
                $this->db->rollBack();
                http_response_code(403);
                exit('This application is not currently assigned to you.');
            }

            $existing = $this->db->prepare(
                'SELECT id FROM application_reviews
                 WHERE application_id = :application_id
                    AND workflow_stage_id = :stage_id
                    AND reviewer_id = :reviewer_id
                    AND review_cycle = :review_cycle
                 LIMIT 1'
            );
            $existing->execute([
                'application_id' => $applicationId,
                'stage_id' => $application['workflow_stage_id'],
                'reviewer_id' => $user['id'],
                'review_cycle' => $application['review_cycle'],
            ]);
            if ($existing->fetchColumn()) {
                $this->db->rollBack();
                http_response_code(409);
                exit('You have already submitted a review for this stage.');
            }

            $review = $this->db->prepare(
                'INSERT INTO application_reviews
                    (application_id, reviewer_id, workflow_stage_id, review_cycle,
                     decision, comments, reviewed_at)
                 VALUES
                    (:application_id, :reviewer_id, :stage_id, :review_cycle,
                     :decision, :comments, CURRENT_TIMESTAMP)'
            );
            $review->execute([
                'application_id' => $applicationId,
                'reviewer_id' => $user['id'],
                'stage_id' => $application['workflow_stage_id'],
                'review_cycle' => $application['review_cycle'],
                'decision' => $decision,
                'comments' => $comments,
            ]);

            $statusUpdate = $this->db->prepare(
                'UPDATE applications SET status = :status WHERE id = :id'
            );
            $statusUpdate->execute([
                'status' => $decision,
                'id' => $applicationId,
            ]);

            $history = $this->db->prepare(
                'INSERT INTO application_status_history
                    (application_id, previous_status, new_status, changed_by, remarks)
                 VALUES
                    (:application_id, :previous_status, :new_status, :changed_by, :remarks)'
            );
            $history->execute([
                'application_id' => $applicationId,
                'previous_status' => $application['status'],
                'new_status' => $decision,
                'changed_by' => $user['id'],
                'remarks' => $comments,
            ]);
            Notifications::create(
                $this->db,
                (int) $application['student_id'],
                'Application review updated',
                $decision === 'incomplete'
                    ? 'A reviewer requested additional documents or corrections. Sign in to update your application.'
                    : 'A reviewer has recorded an update on your application. Sign in to view the current status.'
            );

            $audit = $this->db->prepare(
                "INSERT INTO audit_logs
                    (user_id, action, entity_type, entity_id, ip_address)
                 VALUES
                    (:user_id, 'application_reviewed', 'application', :entity_id, :ip_address)"
            );
            $audit->execute([
                'user_id' => $user['id'],
                'entity_id' => $applicationId,
                'ip_address' => substr(
                    (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                    0,
                    45
                ),
            ]);

            $this->db->commit();
            header('Location: /review/show?id=' . $applicationId, true, 303);
            exit;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('EBursary review submission error: ' . $exception->getMessage());
            http_response_code(500);
            exit('The review could not be saved. Please try again.');
        }
    }

    public function downloadDocument(): void
    {
        $user = $this->requireReviewer();
        $documentId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$documentId || $documentId < 1) {
            http_response_code(400);
            exit('A valid document is required.');
        }

        $statement = $this->db->prepare(
            "SELECT d.original_filename, d.storage_path, d.mime_type,
                    a.id AS application_id
             FROM application_documents d
             INNER JOIN applications a ON a.id = d.application_id
             INNER JOIN application_periods ap ON ap.id = a.period_id
             INNER JOIN programme_workflow_stages ws
                ON ws.programme_id = ap.programme_id
                AND ws.assigned_role = 'reviewer'
             INNER JOIN workflow_stage_assignments wsa
                ON wsa.workflow_stage_id = ws.id
                AND wsa.reviewer_id = :reviewer_id
                AND wsa.is_active = 1
             WHERE d.id = :document_id
             LIMIT 1"
        );
        $statement->execute([
            'reviewer_id' => $user['id'],
            'document_id' => $documentId,
        ]);
        $document = $statement->fetch(PDO::FETCH_ASSOC);
        if (
            !$document ||
            !$this->findAuthorizedApplication(
                (int) $document['application_id'],
                (int) $user['id']
            )
        ) {
            http_response_code(404);
            exit('Document not found or not assigned to you.');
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
            : realpath($privateRoot . DIRECTORY_SEPARATOR .
                str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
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
        header('Content-Type: application/octet-stream');
        header(
            'Content-Disposition: attachment; filename="' . $fallbackName .
            '"; filename*=UTF-8\'\'' . rawurlencode($downloadName)
        );
        header('Content-Length: ' . (string) filesize($filePath));
        readfile($filePath);
    }

    private function findReviewerApplications(int $reviewerId, bool $history): array
    {
        $reviewFilter = $history
            ? 'EXISTS'
            : 'NOT EXISTS';
        $reviewCycleFilter = $history
            ? ''
            : 'AND ar.review_cycle = a.review_cycle';
        $stageStatusFilter = $history
            ? ''
            : "AND a.status IN (
                'submitted', 'under_review', 'returned',
                'verified', 'recommended'
            )";
        $currentStageFilter = $history
            ? ''
            : "AND ws.stage_order = (
                SELECT MIN(ws2.stage_order)
                FROM programme_workflow_stages ws2
                WHERE ws2.programme_id = bp.id
                    AND NOT EXISTS (
                        SELECT 1 FROM application_reviews ar2
                        WHERE ar2.application_id = a.id
                            AND ar2.workflow_stage_id = ws2.id
                            AND ar2.review_cycle = a.review_cycle
                    )
            )";
        $statement = $this->db->prepare(
            "SELECT DISTINCT a.id, a.application_number, a.status,
                    a.submission_date, ap.period_name,
                    bp.name AS programme_name, ws.stage_name
             FROM applications a
             INNER JOIN application_periods ap ON ap.id = a.period_id
             INNER JOIN bursary_programmes bp ON bp.id = ap.programme_id
             INNER JOIN programme_workflow_stages ws
                ON ws.programme_id = bp.id AND ws.assigned_role = 'reviewer'
             INNER JOIN workflow_stage_assignments wsa
                ON wsa.workflow_stage_id = ws.id
                AND wsa.reviewer_id = :reviewer_id
                AND wsa.is_active = 1
             WHERE $reviewFilter (
                SELECT 1 FROM application_reviews ar
                WHERE ar.application_id = a.id
                    AND ar.workflow_stage_id = ws.id
                    AND ar.reviewer_id = :reviewer_id_for_review
                    $reviewCycleFilter
             )
                $stageStatusFilter
                $currentStageFilter
             ORDER BY a.submission_date DESC, a.id DESC"
        );
        $statement->execute([
            'reviewer_id' => $reviewerId,
            'reviewer_id_for_review' => $reviewerId,
        ]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function findAuthorizedApplication(
        int $applicationId,
        int $reviewerId
    ): ?array {
        $statement = $this->db->prepare(
            "SELECT a.id, a.application_number, a.status, a.requested_amount,
                    a.submission_date, a.review_cycle, ap.period_name, bp.name AS programme_name,
                    ws.id AS workflow_stage_id, ws.stage_name,
                    u.full_name AS student_name, u.email AS student_email,
                    sp.institution_name, sp.course, sp.study_level,
                    sp.year_of_study, sp.phone,
                    rc.name AS residence_county,
                    rco.name AS residence_constituency,
                    rw.name AS residence_ward,
                    CASE
                        WHEN ws.stage_order = (
                            SELECT MIN(ws2.stage_order)
                            FROM programme_workflow_stages ws2
                            WHERE ws2.programme_id = bp.id
                                AND NOT EXISTS (
                                    SELECT 1 FROM application_reviews ar2
                                    WHERE ar2.application_id = a.id
                                        AND ar2.workflow_stage_id = ws2.id
                                        AND ar2.review_cycle = a.review_cycle
                                )
                        )
                        AND NOT EXISTS (
                            SELECT 1 FROM application_reviews ar3
                            WHERE ar3.application_id = a.id
                                AND ar3.workflow_stage_id = ws.id
                                AND ar3.reviewer_id = :reviewer_id_for_current
                                AND ar3.review_cycle = a.review_cycle
                        )
                        AND a.status IN (
                            'submitted', 'under_review', 'returned',
                            'verified', 'recommended'
                        )
                        THEN 1 ELSE 0
                    END AS can_review,
                    EXISTS (
                        SELECT 1 FROM application_reviews ar4
                        WHERE ar4.application_id = a.id
                            AND ar4.workflow_stage_id = ws.id
                            AND ar4.reviewer_id = :reviewer_id_for_history
                    ) AS already_reviewed
             FROM applications a
             INNER JOIN application_periods ap ON ap.id = a.period_id
             INNER JOIN bursary_programmes bp ON bp.id = ap.programme_id
             INNER JOIN programme_workflow_stages ws
                ON ws.programme_id = bp.id AND ws.assigned_role = 'reviewer'
             INNER JOIN workflow_stage_assignments wsa
                ON wsa.workflow_stage_id = ws.id
                AND wsa.reviewer_id = :reviewer_id
                AND wsa.is_active = 1
             INNER JOIN student_profiles sp ON sp.user_id = a.student_id
             INNER JOIN users u ON u.id = a.student_id
             LEFT JOIN application_residences res ON res.application_id = a.id
             LEFT JOIN counties rc ON rc.id = res.county_id
             LEFT JOIN constituencies rco ON rco.id = res.constituency_id
             LEFT JOIN wards rw ON rw.id = res.ward_id
             WHERE a.id = :application_id
                AND (
                    (
                    a.status IN (
                        'submitted', 'under_review', 'returned',
                        'verified', 'recommended'
                    )
                    AND ws.stage_order = (
                        SELECT MIN(ws5.stage_order)
                        FROM programme_workflow_stages ws5
                        WHERE ws5.programme_id = bp.id
                            AND NOT EXISTS (
                                SELECT 1 FROM application_reviews ar5
                                WHERE ar5.application_id = a.id
                                    AND ar5.workflow_stage_id = ws5.id
                                    AND ar5.review_cycle = a.review_cycle
                            )
                    )
                    )
                    OR EXISTS (
                        SELECT 1 FROM application_reviews ar6
                        WHERE ar6.application_id = a.id
                            AND ar6.workflow_stage_id = ws.id
                            AND ar6.reviewer_id = :reviewer_id_for_existing
                    )
                )
             ORDER BY can_review DESC, ws.stage_order DESC
             LIMIT 1"
        );
        $statement->execute([
            'reviewer_id_for_current' => $reviewerId,
            'reviewer_id_for_history' => $reviewerId,
            'reviewer_id' => $reviewerId,
            'application_id' => $applicationId,
            'reviewer_id_for_existing' => $reviewerId,
        ]);
        $application = $statement->fetch(PDO::FETCH_ASSOC);

        return $application ?: null;
    }

    private function findCurrentStage(int $applicationId, int $reviewerId): ?array
    {
        $statement = $this->db->prepare(
            "SELECT a.id, a.student_id, a.status, a.review_cycle,
                    ws.id AS workflow_stage_id
             FROM applications a
             INNER JOIN application_periods ap ON ap.id = a.period_id
             INNER JOIN bursary_programmes bp ON bp.id = ap.programme_id
             INNER JOIN programme_workflow_stages ws
                ON ws.programme_id = bp.id AND ws.assigned_role = 'reviewer'
             INNER JOIN workflow_stage_assignments wsa
                ON wsa.workflow_stage_id = ws.id
                AND wsa.reviewer_id = :reviewer_id
                AND wsa.is_active = 1
             WHERE a.id = :application_id
                AND a.status IN (
                    'submitted', 'under_review', 'returned',
                    'verified', 'recommended'
                )
                AND ws.stage_order = (
                    SELECT MIN(ws2.stage_order)
                    FROM programme_workflow_stages ws2
                    WHERE ws2.programme_id = bp.id
                        AND NOT EXISTS (
                            SELECT 1 FROM application_reviews ar2
                            WHERE ar2.application_id = a.id
                                AND ar2.workflow_stage_id = ws2.id
                                AND ar2.review_cycle = a.review_cycle
                        )
                )
             LIMIT 1"
        );
        $statement->execute([
            'reviewer_id' => $reviewerId,
            'application_id' => $applicationId,
        ]);
        $application = $statement->fetch(PDO::FETCH_ASSOC);

        return $application ?: null;
    }

    private function requireReviewer(): array
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId < 1) {
            header('Location: /login', true, 303);
            exit;
        }
        $statement = $this->db->prepare(
            "SELECT id, full_name
             FROM users
             WHERE id = :id AND role = 'reviewer' AND is_active = 1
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
