<?php

declare(strict_types=1);

$sidebarLabel = 'System control';
$sidebarRole = 'System Administrator';
$sidebarShowAccount = true;
$sidebarItems = [
    ['label' => 'Overview', 'href' => '/dashboard', 'icon' => 'home'],
    ['label' => 'User accounts and roles', 'href' => '/system/users', 'icon' => 'users'],
    ['label' => 'Audit logs', 'href' => '/system/audit-logs', 'icon' => 'audit'],
    ['label' => 'System settings', 'href' => '/system/settings', 'icon' => 'settings'],
    ['label' => 'Security activity', 'href' => '/system/security', 'icon' => 'shield'],
];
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
    <title><?= $securityView ? 'Security Activity' : 'Audit Logs' ?> | EBursary</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1><?= $securityView ? 'Security Activity' : 'Audit Logs' ?></h1>
                <p>
                    <?= $securityView
                        ? 'Recent audited application actions. Failed login attempts are not currently recorded as a separate event stream.'
                        : 'Latest recorded administrative and application actions.' ?>
                </p>
            </div>
        </header>
        <section class="applications-panel">
            <?php if ($events === []): ?>
                <div class="empty-state"><h2>No audit events recorded</h2></div>
            <?php else: ?>
                <div class="applications-table-wrapper">
                    <table class="applications-table">
                        <thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Entity</th><th>Details</th><th>IP address</th></tr></thead>
                        <tbody>
                        <?php foreach ($events as $event): ?>
                            <tr>
                                <td><?= $escape(date('d M Y H:i', strtotime($event['created_at']))) ?></td>
                                <td><?= $escape($event['actor_name'] ?: 'Deleted account') ?></td>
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
