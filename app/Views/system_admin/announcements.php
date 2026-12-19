<?php
declare(strict_types=1);

$escape = static fn ($value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
$audienceLabels = [
    'all' => 'All active accounts',
    'student' => 'Students',
    'reviewer' => 'Reviewers',
    'administrator' => 'Administrators',
    'system_admin' => 'System administrators',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Announcements | EBursary</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>System Announcements</h1>
                <p>Publish an update to all active users or a specific account role.</p>
            </div>
        </header>

        <?php if (isset($_GET['published'])): ?>
            <p class="status success" role="status">
                Announcement published to <?= (int) $_GET['published'] ?> active account(s).
            </p>
        <?php endif; ?>

        <section class="applications-panel" style="margin-bottom:20px">
            <h2>Publish announcement</h2>
            <form action="/system/announcements/create" method="POST" class="profile-form">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <div class="form-group">
                    <label for="announcement-title">Title</label>
                    <input id="announcement-title" name="title" maxlength="200" minlength="3" required>
                </div>
                <div class="form-group">
                    <label for="announcement-audience">Audience</label>
                    <select id="announcement-audience" name="audience" required>
                        <?php foreach ($audienceLabels as $value => $label): ?>
                            <option value="<?= $escape($value) ?>"><?= $escape($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="announcement-body">Announcement message</label>
                    <textarea id="announcement-body" name="body" rows="5" minlength="10" maxlength="10000" required></textarea>
                </div>
                <p>Publishing stores a permanent announcement record and creates an in-app notification for each active recipient. Email and push delivery are not enabled.</p>
                <button class="btn btn-primary" type="submit">Publish announcement</button>
            </form>
        </section>

        <section class="applications-panel">
            <h2>Publication history</h2>
            <?php if ($announcements === []): ?>
                <p>No announcements have been published.</p>
            <?php else: ?>
                <div class="applications-table-wrapper">
                    <table class="applications-table">
                        <thead>
                            <tr><th>Title</th><th>Audience</th><th>Published by</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($announcements as $announcement): ?>
                            <tr>
                                <td>
                                    <strong><?= $escape($announcement['title']) ?></strong>
                                    <details>
                                        <summary>Read announcement</summary>
                                        <p><?= nl2br($escape($announcement['body'])) ?></p>
                                    </details>
                                </td>
                                <td><?= $escape($audienceLabels[$announcement['audience']] ?? $announcement['audience']) ?></td>
                                <td><?= $escape($announcement['author_name'] ?? 'Account removed') ?></td>
                                <td><?= $escape($announcement['published_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</div>
</body>
</html>
