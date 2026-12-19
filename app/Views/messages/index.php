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
    <title><?= $escape($folderTitle) ?> | EBursary</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <style>
        .message-workspace { max-width: 1250px; margin: 0 auto; }
        .message-tabs { display:flex; gap:10px; margin:18px 0; }
        .message-tabs a { text-decoration:none; padding:9px 14px; border-radius:8px; border:1px solid var(--ebursary-border); }
        .message-tabs a.active { background:var(--ebursary-navy); color:#fff; }
        .message-compose { padding:22px; margin-bottom:22px; }
        .message-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
        .message-grid .full { grid-column:1/-1; }
        .message-compose label { display:block; font-weight:600; margin-bottom:6px; }
        .message-compose input,.message-compose select,.message-compose textarea { width:100%; padding:11px; border:1px solid var(--ebursary-border); border-radius:8px; font:inherit; }
        .message-compose textarea { min-height:100px; resize:vertical; }
        .message-row { display:flex; justify-content:space-between; gap:16px; padding:17px 20px; border-bottom:1px solid var(--ebursary-border); color:inherit; text-decoration:none; }
        .message-row:last-child { border-bottom:0; }
        .message-row:hover { background:#faf8fc; }
        .message-row strong { color:var(--ebursary-navy); }
        .message-row p { margin:5px 0; color:var(--ebursary-muted); }
        .message-meta { white-space:nowrap; text-align:right; color:var(--ebursary-muted); font-size:12px; }
        .message-badge { display:inline-block; padding:3px 8px; border-radius:16px; color:#3b176d; background:#f1ebfa; font-size:12px; }
        @media(max-width:700px) { .message-grid { grid-template-columns:1fr; } .message-grid .full { grid-column:auto; } .message-row { padding:14px 10px; } }
    </style>
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main message-workspace">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>Messages</h1>
                <p>Private conversations with EBursary students and staff. <?= $unreadCount ?> unread.</p>
            </div>
            <span class="status processing"><?= $unreadCount ?> unread</span>
        </header>

        <nav class="message-tabs" aria-label="Message folders">
            <a class="<?= $folder === 'inbox' ? 'active' : '' ?>" href="/messages">Inbox</a>
            <a class="<?= $folder === 'sent' ? 'active' : '' ?>" href="/messages?folder=sent">Sent messages</a>
        </nav>

        <section class="dashboard-card message-compose">
            <h2>Start a conversation</h2>
            <form action="/messages/start" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <div class="message-grid">
                    <div>
                        <label for="conversation_type">Conversation type</label>
                        <select id="conversation_type" name="conversation_type">
                            <option value="direct">Direct message</option>
                            <?php if ($user['role'] === 'student'): ?>
                                <option value="support" <?= ($_GET['type'] ?? '') === 'support' ? 'selected' : '' ?>>Customer support request</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div>
                        <label for="recipient_id">Recipient</label>
                        <select id="recipient_id" name="recipient_id" required>
                            <option value="">Select a recipient</option>
                            <?php foreach ($recipients as $recipient): ?>
                                <option value="<?= (int) $recipient['id'] ?>">
                                    <?= $escape($recipient['full_name']) ?>
                                    (<?= $escape(str_replace('_', ' ', $recipient['role'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="full">
                        <label for="subject">Subject</label>
                        <input id="subject" name="subject" maxlength="200" required>
                    </div>
                    <div class="full">
                        <label for="message-body">Message</label>
                        <textarea id="message-body" name="body" maxlength="10000"></textarea>
                    </div>
                    <div class="full">
                        <label for="attachments">Attachments</label>
                        <input id="attachments" type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.txt,.doc,.docx">
                        <small>PDF, image, text or Office documents; 10 MB maximum total per message.</small>
                    </div>
                    <div class="full">
                        <button class="btn btn-primary" type="submit">Start conversation</button>
                    </div>
                </div>
            </form>
            <?php if ($user['role'] === 'student'): ?>
                <p><small>Student direct messages are limited to people at your institution. Reviewer access is limited to your assigned applications. Use Customer Support for general help.</small></p>
            <?php endif; ?>
        </section>

        <section class="dashboard-card">
            <header style="padding:20px 20px 0">
                <h2><?= $escape($folderTitle) ?></h2>
            </header>
            <?php if ($conversations === []): ?>
                <div class="empty-state">
                    <h2>No <?= strtolower($escape($folderTitle)) ?> yet</h2>
                    <p>Your conversations will appear here.</p>
                </div>
            <?php else: ?>
                <?php foreach ($conversations as $conversation): ?>
                    <a class="message-row" href="/messages/show?id=<?= (int) $conversation['id'] ?>">
                        <div>
                            <strong><?= $escape($conversation['subject']) ?></strong>
                            <p>
                                <?= $escape($conversation['other_name'] ?: 'EBursary support') ?>
                                · <?= $escape(ucwords(str_replace('_', ' ', $conversation['conversation_type']))) ?>
                            </p>
                            <p><?= $escape(mb_strimwidth((string) $conversation['latest_body'], 0, 130, '…')) ?></p>
                        </div>
                        <div class="message-meta">
                            <div><?= $escape(date('d M Y H:i', strtotime($conversation['updated_at']))) ?></div>
                            <?php if ((int) $conversation['unread_count'] > 0): ?>
                                <span class="message-badge"><?= (int) $conversation['unread_count'] ?> unread</span>
                            <?php elseif ($conversation['latest_sender_id'] === $user['id']): ?>
                                <span>Sent by you</span>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>
</div>
</body>
</html>
