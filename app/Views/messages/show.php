<?php
declare(strict_types=1);

$sidebarLabel = 'EBursary workspace';
$sidebarRole = match ($user['role']) {
    'student' => 'Student',
    'reviewer' => 'Application Reviewer',
    'administrator' => 'Administrator',
    'system_admin' => 'System Administrator',
    default => 'EBursary User',
};
$sidebarShowAccount = true;
$escape = static fn ($value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escape($conversation['subject']) ?> | EBursary Messages</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <style>
        .thread { max-width:1000px; margin:0 auto; }
        .thread-heading,.thread-message,.thread-reply { padding:20px; }
        .thread-message { border-top:1px solid var(--ebursary-border); }
        .thread-message.mine { background:#f8f5fc; }
        .thread-message header { display:flex; justify-content:space-between; gap:12px; color:var(--ebursary-muted); font-size:13px; }
        .thread-message p { white-space:pre-wrap; overflow-wrap:anywhere; }
        .thread-attachments { display:flex; flex-wrap:wrap; gap:10px; }
        .thread-attachments a { color:var(--ebursary-teal); }
        .thread-reply { border-top:1px solid var(--ebursary-border); }
        .thread-reply textarea { width:100%; min-height:110px; padding:12px; border:1px solid var(--ebursary-border); border-radius:8px; font:inherit; }
        @media(max-width:600px) { .thread-heading,.thread-message,.thread-reply { padding:14px; } }
    </style>
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main thread">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1><?= $escape($conversation['subject']) ?></h1>
                <p>
                    <?= $escape(ucwords(str_replace('_', ' ', $conversation['conversation_type']))) ?>
                    <?php if (!empty($conversation['other_name'])): ?>
                        · with <?= $escape($conversation['other_name']) ?>
                    <?php endif; ?>
                    · <?= $escape(ucfirst($conversation['status'])) ?>
                </p>
            </div>
            <a class="btn btn-outline" href="/messages">Back to inbox</a>
        </header>

        <section class="dashboard-card">
            <div class="thread-heading">
                <a href="/messages?folder=sent">Sent messages</a>
                <?php if ($conversation['conversation_type'] === 'support' && $conversation['status'] === 'open'): ?>
                    <form action="/messages/close" method="POST" style="float:right">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <input type="hidden" name="conversation_id" value="<?= (int) $conversation['id'] ?>">
                        <button class="btn btn-outline" type="submit">Close support request</button>
                    </form>
                <?php endif; ?>
            </div>
            <?php if ($messages === []): ?>
                <div class="empty-state"><p>No messages in this conversation yet.</p></div>
            <?php else: ?>
                <?php foreach ($messages as $message): ?>
                    <article class="thread-message <?= (int) $message['sender_id'] === (int) $user['id'] ? 'mine' : '' ?>" id="message-<?= (int) $message['id'] ?>">
                        <header>
                            <strong><?= $escape($message['sender_name']) ?> · <?= $escape(str_replace('_', ' ', $message['sender_role'])) ?></strong>
                            <time datetime="<?= $escape(date(DATE_ATOM, strtotime($message['created_at']))) ?>">
                                <?= $escape(date('d M Y H:i', strtotime($message['created_at']))) ?>
                            </time>
                        </header>
                        <?php if ($message['body'] !== ''): ?>
                            <p><?= nl2br($escape($message['body'])) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($attachments[(int) $message['id']])): ?>
                            <div class="thread-attachments" aria-label="Message attachments">
                                <?php foreach ($attachments[(int) $message['id']] as $attachment): ?>
                                    <a href="/messages/attachment?id=<?= (int) $attachment['id'] ?>">
                                        <?= $escape($attachment['original_filename']) ?>
                                        (<?= number_format((int) $attachment['file_size'] / 1024) ?> KB)
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($conversation['status'] === 'open'): ?>
                <form class="thread-reply" action="/messages/send" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <input type="hidden" name="conversation_id" value="<?= (int) $conversation['id'] ?>">
                    <label for="reply-body"><strong>Reply</strong></label>
                    <textarea id="reply-body" name="body" maxlength="10000"></textarea>
                    <p>
                        <label for="reply-attachments">Attach files</label><br>
                        <input id="reply-attachments" type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.txt,.doc,.docx">
                        <small>Allowed files only; 10 MB maximum total.</small>
                    </p>
                    <button class="btn btn-primary" type="submit">Send message</button>
                </form>
            <?php endif; ?>
        </section>
    </main>
</div>
</body>
</html>
