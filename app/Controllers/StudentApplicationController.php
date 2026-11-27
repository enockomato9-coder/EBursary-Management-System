<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use RuntimeException;
use Throwable;
use App\Support\Notifications;

final class StudentApplicationController
{
    private const MIME_TYPES = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'doc' => ['application/msword', 'application/vnd.ms-office'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
        ],
        'txt' => ['text/plain'],
    ];

    public function __construct(private PDO $db)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('Session is not initialized.');
        }
    }

    public function newForm(): void
    {
        $user = $this->requireStudent();
        $periodId = filter_var(
            $_GET['period_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        $period = $periodId
            ? $this->findOpenPeriod((int) $periodId, (int) $user['id'])
            : null;

        if ($period === null) {
            http_response_code(404);
            exit('This application period is not open or does not match your location.');
        }

        $requirements = $this->findRequirements((int) $period['programme_id']);
        $errors = [];
        $old = ['requested_amount' => ''];
        $csrfToken = $this->csrfToken();

        require dirname(__DIR__) . '/Views/applications/new.php';
    }

    public function submit(): void
    {
        $user = $this->requireStudent();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            return;
        }
        if (!$this->verifyCsrf()) {
            http_response_code(419);
            exit('Your session expired. Reload the form and try again.');
        }

        $studentId = (int) $user['id'];
        $periodId = filter_var(
            $_POST['period_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        $period = $periodId
            ? $this->findOpenPeriod((int) $periodId, $studentId)
            : null;

        if ($period === null) {
            http_response_code(404);
            exit('This application period is not open or does not match your location.');
        }

        $requirements = $this->findRequirements((int) $period['programme_id']);
        $amountInput = $_POST['requested_amount'] ?? '';
        $amount = is_string($amountInput) ? trim($amountInput) : '';
        $errors = [];

        if (
            !is_string($amountInput) ||
            !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $amount) ||
            (float) $amount <= 0 ||
            (float) $amount > 9999999999.99
        ) {
            $errors[] = 'Enter a requested amount greater than zero with no more than two decimal places.';
        }

        $uploads = $this->validateUploads($requirements, $errors);
        $old = ['requested_amount' => $amount];

        if ($errors !== []) {
            http_response_code(422);
            $csrfToken = $this->csrfToken();
            require dirname(__DIR__) . '/Views/applications/new.php';
            return;
        }

        $duplicate = $this->db->prepare(
            'SELECT id FROM applications
             WHERE student_id = :student_id AND period_id = :period_id
             LIMIT 1'
        );
        $duplicate->execute([
            'student_id' => $studentId,
            'period_id' => $periodId,
        ]);
        if ($duplicate->fetchColumn()) {
            http_response_code(409);
            $errors[] = 'You already have an application for this period.';
            $csrfToken = $this->csrfToken();
            require dirname(__DIR__) . '/Views/applications/new.php';
            return;
        }

        $storageRoot = APP_ROOT . '/storage/private';
        $uploadDirectory = $storageRoot . '/uploads';
        if (
            !is_dir($uploadDirectory) &&
            !mkdir($uploadDirectory, 0700, true) &&
            !is_dir($uploadDirectory)
        ) {
            throw new RuntimeException('Private upload storage is unavailable.');
        }

        $movedFiles = [];
        try {
            $this->db->beginTransaction();
            $applicationNumber = 'EPAY-' . date('Ymd') . '-' .
                strtoupper(bin2hex(random_bytes(5)));
            $insert = $this->db->prepare(
                "INSERT INTO applications
                    (student_id, period_id, application_number,
                     requested_amount, status, submission_date)
                 VALUES
                    (:student_id, :period_id, :application_number,
                     :requested_amount, 'submitted', CURRENT_TIMESTAMP)"
            );
            $insert->execute([
                'student_id' => $studentId,
                'period_id' => $periodId,
                'application_number' => $applicationNumber,
                'requested_amount' => $amount,
            ]);
            $applicationId = (int) $this->db->lastInsertId();

            $documentInsert = $this->db->prepare(
                'INSERT INTO application_documents
                    (application_id, requirement_id, document_type,
                     original_filename, stored_filename, storage_path,
                     mime_type, file_size)
                 VALUES
                    (:application_id, :requirement_id, :document_type,
                     :original_filename, :stored_filename, :storage_path,
                     :mime_type, :file_size)'
            );

            foreach ($uploads as $upload) {
                $destination = $uploadDirectory . '/' . $upload['stored_filename'];
                if (!move_uploaded_file($upload['temporary_path'], $destination)) {
                    throw new RuntimeException('An uploaded file could not be stored.');
                }
                $movedFiles[] = $destination;

                $documentInsert->execute([
                    'application_id' => $applicationId,
                    'requirement_id' => $upload['requirement_id'],
                    'document_type' => $upload['document_type'],
                    'original_filename' => $upload['original_filename'],
                    'stored_filename' => $upload['stored_filename'],
                    'storage_path' => 'uploads/' . $upload['stored_filename'],
                    'mime_type' => $upload['mime_type'],
                    'file_size' => $upload['file_size'],
                ]);
            }

            $history = $this->db->prepare(
                "INSERT INTO application_status_history
                    (application_id, previous_status, new_status, changed_by, remarks)
                 VALUES
                    (:application_id, NULL, 'submitted', :changed_by, 'Student submitted application')"
            );
            $history->execute([
                'application_id' => $applicationId,
                'changed_by' => $studentId,
            ]);

            $audit = $this->db->prepare(
                "INSERT INTO audit_logs
                    (user_id, action, entity_type, entity_id, ip_address)
                 VALUES
                    (:user_id, 'application_submitted', 'application', :entity_id, :ip_address)"
            );
            $audit->execute([
                'user_id' => $studentId,
                'entity_id' => $applicationId,
                'ip_address' => substr(
                    (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                    0,
                    45
                ),
            ]);
            Notifications::create(
                $this->db,
                $studentId,
                'Application submitted',
                'Your application has been submitted and is ready for review.'
            );

            $this->db->commit();
            header('Location: /applications/show?id=' . $applicationId, true, 303);
            exit;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            foreach ($movedFiles as $movedFile) {
                if (is_file($movedFile) && !unlink($movedFile)) {
                    error_log('EPay could not clean up an uncommitted application upload.');
                }
            }
            error_log('EPay application submission error: ' . $exception->getMessage());
            http_response_code(500);
            $errors[] = 'The application could not be submitted. Please retry; contact support if the issue continues.';
            $csrfToken = $this->csrfToken();
            require dirname(__DIR__) . '/Views/applications/new.php';
        }
    }

    public function show(): void
    {
        $user = $this->requireStudent();
        $applicationId = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT
        );
        if (!$applicationId || $applicationId < 1) {
            http_response_code(400);
            exit('A valid application is required.');
        }

        $applicationQuery = $this->db->prepare(
            'SELECT a.id, a.application_number, a.requested_amount, a.status,
                    a.submission_date, ap.period_name, bp.name AS programme_name
             FROM applications a
             INNER JOIN application_periods ap ON ap.id = a.period_id
             INNER JOIN bursary_programmes bp ON bp.id = ap.programme_id
             WHERE a.id = :application_id AND a.student_id = :student_id
             LIMIT 1'
        );
        $applicationQuery->execute([
            'application_id' => $applicationId,
            'student_id' => $user['id'],
        ]);
        $application = $applicationQuery->fetch(PDO::FETCH_ASSOC);
        if (!$application) {
            http_response_code(404);
            exit('Application not found.');
        }

        $historyQuery = $this->db->prepare(
            'SELECT previous_status, new_status, remarks, changed_at
             FROM application_status_history
             WHERE application_id = :application_id
             ORDER BY changed_at DESC, id DESC'
        );
        $historyQuery->execute(['application_id' => $applicationId]);
        $history = $historyQuery->fetchAll(PDO::FETCH_ASSOC);

        $documentsQuery = $this->db->prepare(
            'SELECT id, document_type, original_filename, file_size, uploaded_at
             FROM application_documents
             WHERE application_id = :application_id
             ORDER BY uploaded_at, id'
        );
        $documentsQuery->execute(['application_id' => $applicationId]);
        $documents = $documentsQuery->fetchAll(PDO::FETCH_ASSOC);
        $user = ['full_name' => $_SESSION['user_name'] ?? 'Student'];

        require dirname(__DIR__) . '/Views/applications/show.php';
    }

    public function downloadDocument(): void
    {
        $user = $this->requireStudent();
        $documentId = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT
        );
        if (!$documentId || $documentId < 1) {
            http_response_code(400);
            exit('A valid document is required.');
        }

        $statement = $this->db->prepare(
            'SELECT d.original_filename, d.storage_path, d.mime_type,
                    d.file_size
             FROM application_documents d
             INNER JOIN applications a ON a.id = d.application_id
             WHERE d.id = :document_id AND a.student_id = :student_id
             LIMIT 1'
        );
        $statement->execute([
            'document_id' => $documentId,
            'student_id' => $user['id'],
        ]);
        $document = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$document) {
            http_response_code(404);
            exit('Document not found.');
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
            !str_starts_with(
                $filePath,
                $privateRoot . DIRECTORY_SEPARATOR
            ) ||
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
        header('Content-Type: ' . $document['mime_type']);
        header(
            'Content-Disposition: attachment; filename="' . $fallbackName .
            '"; filename*=UTF-8\'\'' . rawurlencode($downloadName)
        );
        header('Content-Length: ' . (string) filesize($filePath));
        readfile($filePath);
    }

    private function requireStudent(): array
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId < 1) {
            header('Location: /login', true, 303);
            exit;
        }

        $statement = $this->db->prepare(
            "SELECT id, full_name
             FROM users
             WHERE id = :id AND role = 'student' AND is_active = 1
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

    private function findOpenPeriod(int $periodId, int $studentId): ?array
    {
        $statement = $this->db->prepare(
            "SELECT ap.id AS period_id, ap.period_name, ap.opening_date,
                    ap.closing_date, bp.id AS programme_id, bp.name AS programme_name,
                    bp.programme_type, bp.eligibility_criteria
             FROM application_periods ap
             INNER JOIN bursary_programmes bp ON bp.id = ap.programme_id
             INNER JOIN student_profiles sp ON sp.user_id = :student_id
             WHERE ap.id = :period_id
                AND bp.is_active = 1
                AND ap.opening_date <= CURRENT_DATE
                AND ap.closing_date >= CURRENT_DATE
                AND (
                    (bp.programme_type = 'county' AND bp.county_id = sp.county_id)
                    OR
                    (bp.programme_type = 'ng_cdf'
                        AND bp.constituency_id = sp.constituency_id)
                )
             LIMIT 1"
        );
        $statement->execute([
            'student_id' => $studentId,
            'period_id' => $periodId,
        ]);
        $period = $statement->fetch(PDO::FETCH_ASSOC);

        return $period ?: null;
    }

    private function findRequirements(int $programmeId): array
    {
        $statement = $this->db->prepare(
            'SELECT id, document_name, description, is_mandatory,
                    allowed_formats, max_size_mb
             FROM programme_required_documents
             WHERE programme_id = :programme_id
             ORDER BY is_mandatory DESC, document_name'
        );
        $statement->execute(['programme_id' => $programmeId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function validateUploads(array $requirements, array &$errors): array
    {
        $files = $_FILES['documents'] ?? [];
        if (!is_array($files)) {
            $files = [];
        }
        $fileErrors = is_array($files['error'] ?? null)
            ? $files['error']
            : [];
        $temporaryPaths = is_array($files['tmp_name'] ?? null)
            ? $files['tmp_name']
            : [];
        $originalNames = is_array($files['name'] ?? null)
            ? $files['name']
            : [];
        $uploads = [];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        foreach ($requirements as $requirement) {
            $requirementId = (string) $requirement['id'];
            $error = (int) ($fileErrors[$requirementId] ?? UPLOAD_ERR_NO_FILE);

            if ($error === UPLOAD_ERR_NO_FILE) {
                if ((bool) $requirement['is_mandatory']) {
                    $errors[] = 'Upload the required document: ' .
                        (string) $requirement['document_name'] . '.';
                }
                continue;
            }
            if ($error !== UPLOAD_ERR_OK) {
                $errors[] = 'The upload for ' .
                    (string) $requirement['document_name'] .
                    ' failed. Choose a file within the configured size limit.';
                continue;
            }

            $temporaryPath = is_string($temporaryPaths[$requirementId] ?? null)
                ? $temporaryPaths[$requirementId]
                : '';
            $originalName = is_string($originalNames[$requirementId] ?? null)
                ? $originalNames[$requirementId]
                : '';
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $allowedFormats = array_map(
                static fn (string $format): string => strtolower(trim($format)),
                explode(',', (string) $requirement['allowed_formats'])
            );
            if (
                !is_uploaded_file($temporaryPath) ||
                !in_array($extension, $allowedFormats, true) ||
                !isset(self::MIME_TYPES[$extension])
            ) {
                $errors[] = 'The file format for ' .
                    (string) $requirement['document_name'] . ' is not allowed.';
                continue;
            }

            $fileSize = filesize($temporaryPath);
            $mimeType = $finfo->file($temporaryPath);
            $maxBytes = (int) $requirement['max_size_mb'] * 1024 * 1024;
            if (
                $fileSize === false ||
                $fileSize < 1 ||
                $fileSize > $maxBytes ||
                !is_string($mimeType) ||
                !in_array($mimeType, self::MIME_TYPES[$extension], true)
            ) {
                $errors[] = 'The file for ' .
                    (string) $requirement['document_name'] .
                    ' is empty, too large, or has invalid contents.';
                continue;
            }

            $safeOriginalName = preg_replace(
                '/[\x00-\x1F\x7F]/',
                '',
                basename(str_replace('\\', '/', $originalName))
            ) ?: 'document.' . $extension;
            $uploads[] = [
                'requirement_id' => (int) $requirement['id'],
                'document_type' => (string) $requirement['document_name'],
                'temporary_path' => $temporaryPath,
                'original_filename' => substr($safeOriginalName, 0, 255),
                'stored_filename' => bin2hex(random_bytes(32)) . '.' . $extension,
                'mime_type' => $mimeType,
                'file_size' => $fileSize,
            ];
        }

        return $uploads;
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
