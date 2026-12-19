<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\Notifications;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class MessageController
{
    private const MAX_ATTACHMENT_BYTES = 10 * 1024 * 1024;
    private const ALLOWED_MIME_TYPES = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'txt' => ['text/plain'],
        'doc' => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
    ];

    public function __construct(private PDO $db)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('Session is not initialized.');
        }
    }

    public function index(): void
    {
        $user = $this->requireActiveUser();
        $folder = ($_GET['folder'] ?? '') === 'sent' ? 'sent' : 'inbox';
        $sentFilter = $folder === 'sent'
            ? 'folder_message.sender_id = :folder_user_id'
            : 'folder_message.sender_id <> :folder_user_id';
        $query = $this->db->prepare(
            "SELECT c.id, c.conversation_type, c.subject, c.status, c.updated_at,
                    latest.body AS latest_body,
                    latest.sender_id AS latest_sender_id,
                    other.full_name AS other_name,
                    other.role AS other_role,
                    (SELECT COUNT(*)
                     FROM messages unread
                     WHERE unread.conversation_id = c.id
                       AND unread.id > COALESCE(cp.last_read_message_id, 0)
                       AND unread.sender_id <> :unread_user_id) AS unread_count
             FROM conversations c
             INNER JOIN conversation_participants cp
                ON cp.conversation_id = c.id
                AND cp.user_id = :participant_user_id
                AND cp.is_archived = 0
             INNER JOIN messages m
                ON m.id = (
                    SELECT MAX(latest_message.id)
                    FROM messages latest_message
                    WHERE latest_message.conversation_id = c.id
                )
             INNER JOIN messages latest ON latest.id = m.id
             LEFT JOIN conversation_participants other_cp
                ON other_cp.conversation_id = c.id
                AND other_cp.user_id <> :other_exclude_user_id
             LEFT JOIN users other ON other.id = other_cp.user_id
             WHERE EXISTS (
                SELECT 1 FROM messages folder_message
                WHERE folder_message.conversation_id = c.id
                  AND {$sentFilter}
             )
             ORDER BY c.updated_at DESC, c.id DESC
             LIMIT 100"
        );
        $query->execute([
            'folder_user_id' => $user['id'],
            'unread_user_id' => $user['id'],
            'participant_user_id' => $user['id'],
            'other_exclude_user_id' => $user['id'],
        ]);
        $conversations = $query->fetchAll(PDO::FETCH_ASSOC);
        $recipients = $this->availableRecipients($user);
        $unreadCount = $this->unreadCount((int) $user['id']);
        $csrfToken = $this->csrfToken();
        $folderTitle = $folder === 'sent' ? 'Sent messages' : 'Inbox';

        require dirname(__DIR__) . '/Views/messages/index.php';
    }

    public function start(): void
    {
        $user = $this->requireActiveUser();
        $this->requirePostAndCsrf();

        $kind = ($_POST['conversation_type'] ?? '') === 'support'
            ? 'support'
            : 'direct';
        $recipientId = filter_var(
            $_POST['recipient_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        $subject = trim($this->postString('subject'));
        $body = trim($this->postString('body'));

        if (
            !$recipientId ||
            $recipientId < 1 ||
            strlen($subject) < 3 ||
            mb_strlen($subject) > 200 ||
            mb_strlen($body) > 10000 ||
            ($body === '' && !$this->hasUpload())
        ) {
            http_response_code(422);
            exit('Enter a subject and message, choose a recipient, and attach no more than 10 MB per file.');
        }

        $recipient = $this->findAuthorizedRecipient(
            $user,
            (int) $recipientId,
            $kind
        );
        if (!$recipient) {
            http_response_code(403);
            exit('You are not permitted to start a conversation with that account.');
        }

        try {
            $this->db->beginTransaction();

            if ($kind === 'direct') {
                $existingConversationId = $this->findExistingDirectConversation(
                    (int) $user['id'],
                    (int) $recipientId,
                    $subject
                );
            } else {
                $existingConversationId = null;
            }

            if ($existingConversationId !== null) {
                $conversationId = $existingConversationId;
            } else {
                $create = $this->db->prepare(
                    'INSERT INTO conversations
                        (conversation_type, subject, created_by)
                     VALUES (:conversation_type, :subject, :created_by)'
                );
                $create->execute([
                    'conversation_type' => $kind,
                    'subject' => $subject,
                    'created_by' => $user['id'],
                ]);
                $conversationId = (int) $this->db->lastInsertId();

                $participants = $this->db->prepare(
                    'INSERT INTO conversation_participants
                        (conversation_id, user_id)
                     VALUES (:conversation_id, :user_id)'
                );
                $participants->execute([
                    'conversation_id' => $conversationId,
                    'user_id' => $user['id'],
                ]);
                $participants->execute([
                    'conversation_id' => $conversationId,
                    'user_id' => $recipientId,
                ]);
            }

            $messageId = $this->insertMessage(
                $conversationId,
                (int) $user['id'],
                $body
            );
            $createdFiles = [];
            $this->saveAttachments($messageId, $createdFiles);
            $this->notifyParticipants(
                $conversationId,
                (int) $user['id'],
                $subject
            );
            $this->db->commit();

            header(
                'Location: /messages/show?id=' . $conversationId,
                true,
                303
            );
            exit;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if (isset($createdFiles)) {
                $this->removePrivateFiles($createdFiles);
            }
            if ($exception instanceof InvalidArgumentException) {
                http_response_code(422);
                exit($exception->getMessage());
            }
            error_log('EBursary conversation creation error: ' . $exception->getMessage());
            http_response_code(500);
            exit('The conversation could not be created.');
        }
    }

    public function show(): void
    {
        $user = $this->requireActiveUser();
        $conversationId = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT
        );
        if (!$conversationId || $conversationId < 1) {
            http_response_code(400);
            exit('A valid conversation is required.');
        }

        $conversationQuery = $this->db->prepare(
            'SELECT c.id, c.conversation_type, c.subject, c.status,
                    c.created_at, cp.last_read_message_id,
                    other.full_name AS other_name,
                    other.role AS other_role
             FROM conversations c
             INNER JOIN conversation_participants cp
                ON cp.conversation_id = c.id AND cp.user_id = :user_id
             LEFT JOIN conversation_participants other_cp
                ON other_cp.conversation_id = c.id
                AND other_cp.user_id <> :other_user_id
             LEFT JOIN users other ON other.id = other_cp.user_id
             WHERE c.id = :conversation_id
             LIMIT 1'
        );
        $conversationQuery->execute([
            'user_id' => $user['id'],
            'other_user_id' => $user['id'],
            'conversation_id' => $conversationId,
        ]);
        $conversation = $conversationQuery->fetch(PDO::FETCH_ASSOC);
        if (!$conversation) {
            http_response_code(404);
            exit('Conversation not found.');
        }

        $messagesQuery = $this->db->prepare(
            'SELECT m.id, m.sender_id, m.body, m.created_at,
                    sender.full_name AS sender_name,
                    sender.role AS sender_role
             FROM messages m
             INNER JOIN users sender ON sender.id = m.sender_id
             WHERE m.conversation_id = :conversation_id
             ORDER BY m.id ASC
             LIMIT 500'
        );
        $messagesQuery->execute(['conversation_id' => $conversationId]);
        $messages = $messagesQuery->fetchAll(PDO::FETCH_ASSOC);

        $attachments = [];
        if ($messages !== []) {
            $messageIds = array_map(
                static fn (array $message): int => (int) $message['id'],
                $messages
            );
            $placeholders = implode(',', array_fill(0, count($messageIds), '?'));
            $attachmentQuery = $this->db->prepare(
                'SELECT id, message_id, original_filename, file_size, mime_type
                 FROM message_attachments
                 WHERE message_id IN (' . $placeholders . ')
                 ORDER BY id'
            );
            $attachmentQuery->execute($messageIds);
            foreach ($attachmentQuery->fetchAll(PDO::FETCH_ASSOC) as $attachment) {
                $attachments[(int) $attachment['message_id']][] = $attachment;
            }

            $lastMessageId = max($messageIds);
            $read = $this->db->prepare(
                'UPDATE conversation_participants
                 SET last_read_message_id = :last_message_id
                 WHERE conversation_id = :conversation_id
                   AND user_id = :user_id
                   AND (last_read_message_id IS NULL
                        OR last_read_message_id < :last_message_id_check)'
            );
            $read->execute([
                'last_message_id' => $lastMessageId,
                'conversation_id' => $conversationId,
                'user_id' => $user['id'],
                'last_message_id_check' => $lastMessageId,
            ]);
        }

        $csrfToken = $this->csrfToken();
        $unreadCount = $this->unreadCount((int) $user['id']);

        require dirname(__DIR__) . '/Views/messages/show.php';
    }

    public function send(): void
    {
        $user = $this->requireActiveUser();
        $this->requirePostAndCsrf();
        $conversationId = filter_var(
            $_POST['conversation_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        $body = trim($this->postString('body'));

        if (!$conversationId || $conversationId < 1) {
            http_response_code(422);
            exit('A valid conversation is required.');
        }
        if (mb_strlen($body) > 10000 || ($body === '' && !$this->hasUpload())) {
            http_response_code(422);
            exit('Enter a message or attach a file; messages may not exceed 10,000 characters.');
        }

        $conversationQuery = $this->db->prepare(
            'SELECT c.subject, c.status
             FROM conversations c
             INNER JOIN conversation_participants cp
                ON cp.conversation_id = c.id AND cp.user_id = :user_id
             WHERE c.id = :conversation_id
             LIMIT 1'
        );
        $conversationQuery->execute([
            'user_id' => $user['id'],
            'conversation_id' => $conversationId,
        ]);
        $conversation = $conversationQuery->fetch(PDO::FETCH_ASSOC);
        if (!$conversation) {
            http_response_code(404);
            exit('Conversation not found.');
        }
        if ($conversation['status'] !== 'open') {
            http_response_code(409);
            exit('This conversation is closed.');
        }

        $createdFiles = [];
        try {
            $this->db->beginTransaction();
            $messageId = $this->insertMessage(
                (int) $conversationId,
                (int) $user['id'],
                $body
            );
            $this->saveAttachments($messageId, $createdFiles);
            $this->notifyParticipants(
                (int) $conversationId,
                (int) $user['id'],
                (string) $conversation['subject']
            );
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->removePrivateFiles($createdFiles);
            if ($exception instanceof InvalidArgumentException) {
                http_response_code(422);
                exit($exception->getMessage());
            }
            error_log('EBursary message send error: ' . $exception->getMessage());
            http_response_code(500);
            exit('The message could not be sent.');
        }

        header(
            'Location: /messages/show?id=' . $conversationId . '#message-' . $messageId,
            true,
            303
        );
        exit;
    }

    public function closeSupportConversation(): void
    {
        $user = $this->requireActiveUser();
        $this->requirePostAndCsrf();
        $conversationId = filter_var(
            $_POST['conversation_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        if (!$conversationId || $conversationId < 1) {
            http_response_code(422);
            exit('A valid support conversation is required.');
        }

        try {
            $this->db->beginTransaction();
            $update = $this->db->prepare(
                "UPDATE conversations
                 SET status = 'closed'
                 WHERE id = :conversation_id
                   AND conversation_type = 'support'
                   AND status = 'open'
                   AND EXISTS (
                       SELECT 1 FROM conversation_participants
                       WHERE conversation_id = :participant_conversation_id
                         AND user_id = :user_id
                   )"
            );
            $update->execute([
                'conversation_id' => $conversationId,
                'participant_conversation_id' => $conversationId,
                'user_id' => $user['id'],
            ]);

            if ($update->rowCount() > 0) {
                $recipients = $this->db->prepare(
                    'SELECT user_id FROM conversation_participants
                     WHERE conversation_id = :conversation_id
                       AND user_id <> :user_id'
                );
                $recipients->execute([
                    'conversation_id' => $conversationId,
                    'user_id' => $user['id'],
                ]);
                foreach ($recipients->fetchAll(PDO::FETCH_COLUMN) as $recipientId) {
                    Notifications::create(
                        $this->db,
                        (int) $recipientId,
                        'Support request closed',
                        'The support conversation has been closed.'
                    );
                }
                $audit = $this->db->prepare(
                    "INSERT INTO audit_logs
                        (user_id, action, entity_type, entity_id, ip_address)
                     VALUES
                        (:user_id, 'support_conversation_closed',
                         'conversation', :entity_id, :ip_address)"
                );
                $audit->execute([
                    'user_id' => $user['id'],
                    'entity_id' => $conversationId,
                    'ip_address' => substr(
                        (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                        0,
                        45
                    ),
                ]);
            } else {
                $check = $this->db->prepare(
                    "SELECT c.status
                     FROM conversations c
                     INNER JOIN conversation_participants cp
                        ON cp.conversation_id = c.id AND cp.user_id = :user_id
                     WHERE c.id = :conversation_id
                       AND c.conversation_type = 'support'"
                );
                $check->execute([
                    'user_id' => $user['id'],
                    'conversation_id' => $conversationId,
                ]);
                if ($check->fetchColumn() === false) {
                    $this->db->rollBack();
                    http_response_code(404);
                    exit('Support conversation not found.');
                }
            }
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('EBursary support closure error: ' . $exception->getMessage());
            http_response_code(500);
            exit('The support conversation could not be closed.');
        }

        header(
            'Location: /messages/show?id=' . $conversationId,
            true,
            303
        );
        exit;
    }

    public function downloadAttachment(): void
    {
        $user = $this->requireActiveUser();
        $attachmentId = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT
        );
        if (!$attachmentId || $attachmentId < 1) {
            http_response_code(400);
            exit('A valid attachment is required.');
        }

        $query = $this->db->prepare(
            'SELECT a.original_filename, a.storage_path, a.mime_type, a.file_size
             FROM message_attachments a
             INNER JOIN messages m ON m.id = a.message_id
             INNER JOIN conversation_participants cp
                ON cp.conversation_id = m.conversation_id
             WHERE a.id = :attachment_id
               AND cp.user_id = :user_id
             LIMIT 1'
        );
        $query->execute([
            'attachment_id' => $attachmentId,
            'user_id' => $user['id'],
        ]);
        $attachment = $query->fetch(PDO::FETCH_ASSOC);
        if (!$attachment) {
            http_response_code(404);
            exit('Attachment not found.');
        }

        $file = $this->privateFile((string) $attachment['storage_path']);
        if ($file === false) {
            http_response_code(404);
            exit('Attachment not found.');
        }
        $name = preg_replace(
            '/[\x00-\x1F\x7F]/',
            '',
            basename(str_replace('\\', '/', (string) $attachment['original_filename']))
        ) ?: 'message-attachment';
        $fallbackName = preg_replace('/[^A-Za-z0-9._-]/', '_', $name)
            ?: 'message-attachment';
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Type: ' . $attachment['mime_type']);
        header(
            'Content-Disposition: attachment; filename="' . $fallbackName .
            '"; filename*=UTF-8\'\'' . rawurlencode($name)
        );
        header('Content-Length: ' . (string) filesize($file));
        readfile($file);
    }

    private function availableRecipients(array $user): array
    {
        if ($user['role'] === 'student') {
            $statement = $this->db->prepare(
                "SELECT DISTINCT u.id, u.full_name, u.role
                 FROM users u
                 LEFT JOIN student_profiles own_profile
                    ON own_profile.user_id = :own_user_id
                 LEFT JOIN student_profiles peer_profile
                    ON peer_profile.user_id = u.id
                    AND peer_profile.institution_name = own_profile.institution_name
                 WHERE u.id <> :not_self
                   AND u.is_active = 1
                   AND u.deleted_at IS NULL
                   AND (
                        (u.role = 'student' AND peer_profile.user_id IS NOT NULL)
                        OR u.role = 'administrator'
                        OR u.role = 'system_admin'
                        OR (
                            u.role = 'reviewer'
                            AND EXISTS (
                                SELECT 1
                                FROM applications a
                                INNER JOIN application_periods ap
                                    ON ap.id = a.period_id
                                INNER JOIN programme_workflow_stages ws
                                    ON ws.programme_id = ap.programme_id
                                    AND ws.assigned_role = 'reviewer'
                                INNER JOIN workflow_stage_assignments wsa
                                    ON wsa.workflow_stage_id = ws.id
                                    AND wsa.reviewer_id = u.id
                                    AND wsa.is_active = 1
                                WHERE a.student_id = :student_id
                            )
                        )
                   )
                 ORDER BY u.role, u.full_name"
            );
            $statement->execute([
                'own_user_id' => $user['id'],
                'not_self' => $user['id'],
                'student_id' => $user['id'],
            ]);
            return $statement->fetchAll(PDO::FETCH_ASSOC);
        }

        if ($user['role'] === 'reviewer') {
            $statement = $this->db->prepare(
                "SELECT DISTINCT u.id, u.full_name, u.role
                 FROM users u
                 WHERE u.is_active = 1
                   AND u.deleted_at IS NULL
                   AND (
                        u.role IN ('administrator', 'system_admin')
                        OR (
                            u.role = 'student'
                            AND EXISTS (
                                SELECT 1
                                FROM applications a
                                INNER JOIN application_periods ap
                                    ON ap.id = a.period_id
                                INNER JOIN programme_workflow_stages ws
                                    ON ws.programme_id = ap.programme_id
                                    AND ws.assigned_role = 'reviewer'
                                INNER JOIN workflow_stage_assignments wsa
                                    ON wsa.workflow_stage_id = ws.id
                                    AND wsa.reviewer_id = :reviewer_id
                                    AND wsa.is_active = 1
                                WHERE a.student_id = u.id
                            )
                        )
                   )
                 ORDER BY u.full_name"
            );
            $statement->execute(['reviewer_id' => $user['id']]);
            return $statement->fetchAll(PDO::FETCH_ASSOC);
        }

        $statement = $this->db->prepare(
            "SELECT id, full_name, role
             FROM users
             WHERE id <> :user_id AND is_active = 1 AND deleted_at IS NULL
             ORDER BY role, full_name"
        );
        $statement->execute(['user_id' => $user['id']]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function findAuthorizedRecipient(
        array $sender,
        int $recipientId,
        string $kind
    ): ?array {
        if ($recipientId === (int) $sender['id']) {
            return null;
        }

        $candidate = null;
        foreach ($this->availableRecipients($sender) as $recipient) {
            if ((int) $recipient['id'] === $recipientId) {
                $candidate = $recipient;
                break;
            }
        }
        if ($candidate === null) {
            return null;
        }

        if (
            $kind === 'support' &&
            !in_array($candidate['role'], ['administrator', 'system_admin'], true)
        ) {
            return null;
        }
        if ($kind === 'support' && $sender['role'] !== 'student') {
            return null;
        }
        if ($kind === 'direct' && $candidate['role'] === 'student'
            && $sender['role'] === 'student') {
            $sameInstitution = $this->db->prepare(
                'SELECT 1
                 FROM student_profiles sender
                 INNER JOIN student_profiles recipient
                    ON recipient.institution_name = sender.institution_name
                 WHERE sender.user_id = :sender_id
                   AND recipient.user_id = :recipient_id
                 LIMIT 1'
            );
            $sameInstitution->execute([
                'sender_id' => $sender['id'],
                'recipient_id' => $recipientId,
            ]);
            if (!$sameInstitution->fetchColumn()) {
                return null;
            }
        }

        return $candidate;
    }

    private function findExistingDirectConversation(
        int $firstUser,
        int $secondUser,
        string $subject
    ): ?int
    {
        $query = $this->db->prepare(
            "SELECT c.id
             FROM conversations c
             INNER JOIN conversation_participants first_participant
                ON first_participant.conversation_id = c.id
                AND first_participant.user_id = :first_user
             INNER JOIN conversation_participants second_participant
                ON second_participant.conversation_id = c.id
                AND second_participant.user_id = :second_user
             WHERE c.conversation_type = 'direct'
               AND c.status = 'open'
               AND c.subject = :subject
               AND (
                    SELECT COUNT(*)
                    FROM conversation_participants all_participants
                    WHERE all_participants.conversation_id = c.id
               ) = 2
             ORDER BY c.updated_at DESC
             LIMIT 1"
        );
        $query->execute([
            'first_user' => $firstUser,
            'second_user' => $secondUser,
            'subject' => $subject,
        ]);
        $id = $query->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    private function insertMessage(int $conversationId, int $senderId, string $body): int
    {
        $message = $this->db->prepare(
            'INSERT INTO messages (conversation_id, sender_id, body)
             VALUES (:conversation_id, :sender_id, :body)'
        );
        $message->execute([
            'conversation_id' => $conversationId,
            'sender_id' => $senderId,
            'body' => $body,
        ]);
        $messageId = (int) $this->db->lastInsertId();
        $updateConversation = $this->db->prepare(
            'UPDATE conversations SET updated_at = CURRENT_TIMESTAMP
             WHERE id = :conversation_id'
        );
        $updateConversation->execute(['conversation_id' => $conversationId]);

        return $messageId;
    }

    /** @param list<string> $createdFiles */
    private function saveAttachments(int $messageId, array &$createdFiles): void
    {
        $uploads = $_FILES['attachments'] ?? null;
        if ($uploads === null) {
            return;
        }
        if (
            !is_array($uploads) ||
            !isset($uploads['name'], $uploads['tmp_name'], $uploads['error'], $uploads['size']) ||
            !is_array($uploads['name'])
        ) {
            throw new InvalidArgumentException('The attachment upload is invalid.');
        }

        $totalBytes = 0;
        foreach ($uploads['name'] as $index => $originalName) {
            $error = $uploads['error'][$index] ?? UPLOAD_ERR_NO_FILE;
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($error !== UPLOAD_ERR_OK) {
                throw new InvalidArgumentException('An attachment upload failed.');
            }

            $temporaryPath = $uploads['tmp_name'][$index] ?? null;
            $size = $uploads['size'][$index] ?? null;
            if (
                !is_string($temporaryPath) ||
                !is_uploaded_file($temporaryPath) ||
                !is_int($size) ||
                $size < 1
            ) {
                throw new InvalidArgumentException('An attachment is empty or invalid.');
            }
            $totalBytes += $size;
            if ($size > self::MAX_ATTACHMENT_BYTES || $totalBytes > self::MAX_ATTACHMENT_BYTES) {
                throw new InvalidArgumentException('Attachments may not exceed 10 MB in total.');
            }

            $safeOriginalName = str_replace('\\', '/', (string) $originalName);
            $extension = strtolower(pathinfo($safeOriginalName, PATHINFO_EXTENSION));
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($temporaryPath);
            if (
                !isset(self::ALLOWED_MIME_TYPES[$extension]) ||
                !is_string($mimeType) ||
                !in_array($mimeType, self::ALLOWED_MIME_TYPES[$extension], true)
            ) {
                throw new InvalidArgumentException('An attachment file type is not allowed.');
            }

            $uploadDirectory = $this->uploadDirectory();
            $storedFilename = bin2hex(random_bytes(32)) . '.' . $extension;
            $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $storedFilename;
            $relativePath = 'uploads/' . $storedFilename;
            if (!move_uploaded_file($temporaryPath, $destination)) {
                throw new RuntimeException('An attachment could not be stored.');
            }
            $createdFiles[] = $relativePath;

            $insert = $this->db->prepare(
                'INSERT INTO message_attachments
                    (message_id, original_filename, stored_filename, storage_path,
                     mime_type, file_size)
                 VALUES
                    (:message_id, :original_filename, :stored_filename,
                     :storage_path, :mime_type, :file_size)'
            );
            $insert->execute([
                'message_id' => $messageId,
                'original_filename' => mb_substr(
                    preg_replace('/[\x00-\x1F\x7F]/', '', basename($safeOriginalName))
                        ?: 'attachment',
                    0,
                    255
                ),
                'stored_filename' => $storedFilename,
                'storage_path' => $relativePath,
                'mime_type' => $mimeType,
                'file_size' => $size,
            ]);
        }
    }

    private function uploadDirectory(): string
    {
        $privateRoot = realpath(APP_ROOT . '/storage/private');
        if ($privateRoot === false) {
            throw new RuntimeException('Private attachment storage is unavailable.');
        }
        $directory = $privateRoot . DIRECTORY_SEPARATOR . 'uploads';
        if (!is_dir($directory) && !mkdir($directory, 0700, true)) {
            throw new RuntimeException('Private attachment storage could not be prepared.');
        }
        $realDirectory = realpath($directory);
        if (
            $realDirectory === false ||
            !str_starts_with($realDirectory, $privateRoot . DIRECTORY_SEPARATOR)
        ) {
            throw new RuntimeException('Private attachment storage is not safely configured.');
        }

        return $realDirectory;
    }

    private function privateFile(string $relativePath): string|false
    {
        if (!preg_match(
            '#\Auploads/[a-f0-9]{64}\.(pdf|jpg|jpeg|png|doc|docx|txt)\z#i',
            $relativePath
        )) {
            return false;
        }
        $privateRoot = realpath(APP_ROOT . '/storage/private');
        if ($privateRoot === false) {
            return false;
        }
        $path = realpath(
            $privateRoot . DIRECTORY_SEPARATOR .
            str_replace('/', DIRECTORY_SEPARATOR, $relativePath)
        );

        return $path !== false &&
            str_starts_with($path, $privateRoot . DIRECTORY_SEPARATOR) &&
            is_file($path)
            ? $path
            : false;
    }

    /** @param list<string> $relativePaths */
    private function removePrivateFiles(array $relativePaths): void
    {
        foreach (array_unique($relativePaths) as $relativePath) {
            $path = $this->privateFile($relativePath);
            if ($path !== false && !unlink($path)) {
                error_log('EBursary could not remove a failed message attachment.');
            }
        }
    }

    private function notifyParticipants(
        int $conversationId,
        int $senderId,
        string $subject
    ): void {
        $participants = $this->db->prepare(
            'SELECT user_id FROM conversation_participants
             WHERE conversation_id = :conversation_id AND user_id <> :sender_id'
        );
        $participants->execute([
            'conversation_id' => $conversationId,
            'sender_id' => $senderId,
        ]);
        foreach ($participants->fetchAll(PDO::FETCH_COLUMN) as $recipientId) {
            Notifications::create(
                $this->db,
                (int) $recipientId,
                'New message',
                'You received a new message in “' . mb_substr($subject, 0, 150) . '”.'
            );
        }
    }

    private function unreadCount(int $userId): int
    {
        $query = $this->db->prepare(
            'SELECT COUNT(*)
             FROM messages m
             INNER JOIN conversation_participants cp
                ON cp.conversation_id = m.conversation_id
                AND cp.user_id = :user_id
                AND cp.is_archived = 0
             WHERE m.sender_id <> :sender_id
               AND m.id > COALESCE(cp.last_read_message_id, 0)'
        );
        $query->execute(['user_id' => $userId, 'sender_id' => $userId]);

        return (int) $query->fetchColumn();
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

    private function requirePostAndCsrf(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }
        if (!$this->verifyCsrf()) {
            http_response_code(419);
            exit('Your session expired. Reload the page and try again.');
        }
    }

    private function hasUpload(): bool
    {
        foreach (['attachments', 'birth_certificate', 'documents'] as $key) {
            if (!isset($_FILES[$key])) {
                continue;
            }
            $errors = $_FILES[$key]['error'] ?? null;
            if (is_array($errors)) {
                foreach ($errors as $error) {
                    if ($error !== UPLOAD_ERR_NO_FILE) {
                        return true;
                    }
                }
            } elseif ($errors !== UPLOAD_ERR_NO_FILE) {
                return true;
            }
        }

        return false;
    }

    private function postString(string $field): string
    {
        $value = $_POST[$field] ?? '';

        return is_scalar($value) ? (string) $value : '';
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
