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
    <title>Notifications | EBursary</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>Notifications</h1>
                <p>Updates about your EBursary activity and application progress.</p>
            </div>
        </header>
        <?php if ($notifications === []): ?>
            <section class="empty-state">
                <h2>You’re all caught up</h2>
                <p>Application updates will appear here.</p>
            </section>
        <?php else: ?>
            <section class="dashboard-section">
                <?php foreach ($notifications as $notification): ?>
                    <article class="dashboard-card" style="margin-bottom:16px">
                        <div class="dashboard-topbar">
                            <h2><?= $escape($notification['title']) ?></h2>
                            <small><?= $escape(date('d M Y H:i', strtotime($notification['created_at']))) ?></small>
                        </div>
                        <p><?= nl2br($escape($notification['message'])) ?></p>
                        <?php if (!(bool) $notification['is_read']): ?>
                            <form method="POST" action="/notifications/read">
                                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                <input type="hidden" name="notification_id" value="<?= (int) $notification['id'] ?>">
                                <button class="btn btn-outline" type="submit">Mark as read</button>
                            </form>
                        <?php else: ?>
                            <span class="status success">Read</span>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
