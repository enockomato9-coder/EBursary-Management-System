<?php
declare(strict_types=1);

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
    <title>User Account Details | EBursary</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>User Account Details</h1>
                <p>Review account state and recent activity.</p>
            </div>
        </header>
        <?php if (!empty($temporaryPassword) && !empty($temporaryAccount)): ?>
            <section class="applications-panel" style="margin-bottom:20px">
                <h2>One-time temporary password</h2>
                <p>Share this password securely. It is shown once and the account must change it at first login.</p>
                <code style="display:block;padding:12px;background:#f7f5fa;border-radius:8px;overflow-wrap:anywhere"><?= $escape($temporaryPassword) ?></code>
            </section>
        <?php endif; ?>
        <section class="applications-panel">
            <dl>
                <dt>Full name</dt><dd><?= $escape($account['full_name']) ?></dd>
                <dt>Email</dt><dd><?= $escape($account['email']) ?></dd>
                <dt>Username</dt><dd><?= $escape($account['username'] ?: '—') ?></dd>
                <dt>Role</dt><dd><?= $escape(ucwords(str_replace('_', ' ', $account['role']))) ?></dd>
                <dt>Status</dt><dd><?= (bool) $account['is_active'] ? 'Active' : 'Inactive' ?></dd>
                <dt>Forced password change</dt><dd><?= (bool) $account['must_change_password'] ? 'Required' : 'Not required' ?></dd>
                <dt>Created</dt><dd><?= $escape($account['created_at']) ?></dd>
            </dl>
            <?php if ((int) $account['id'] !== (int) $user['id']): ?>
                <form action="/system/users/reset-password" method="POST" class="inline-form" onsubmit="return confirm('Reset this account password?')">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <input type="hidden" name="user_id" value="<?= (int) $account['id'] ?>">
                    <button class="btn btn-primary" type="submit">Reset password securely</button>
                </form>
            <?php endif; ?>
        </section>
        <section class="applications-panel" style="margin-top:20px">
            <h2>Recent account activity</h2>
            <?php if ($events === []): ?>
                <div class="empty-state"><h3>No activity recorded</h3></div>
            <?php else: ?>
                <div class="applications-table-wrapper">
                    <table class="applications-table">
                        <thead><tr><th>Time</th><th>Action</th><th>Entity</th><th>Details</th><th>IP</th></tr></thead>
                        <tbody>
                        <?php foreach ($events as $event): ?>
                            <tr>
                                <td><?= $escape(date('d M Y H:i', strtotime($event['created_at']))) ?></td>
                                <td><?= $escape($event['action']) ?></td>
                                <td><?= $escape($event['entity_type'] ?: '—') ?><?= $event['entity_id'] ? ' #' . (int) $event['entity_id'] : '' ?></td>
                                <td><?= $escape($event['details'] ?: '—') ?></td>
                                <td><?= $escape($event['ip_address'] ?: '—') ?></td>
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
