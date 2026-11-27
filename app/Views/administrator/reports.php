<?php

declare(strict_types=1);

$sidebarLabel = 'Administration';
$sidebarRole = 'Administrator';
$sidebarShowAccount = true;
$sidebarItems = [
    ['label' => 'Overview', 'href' => '/dashboard', 'icon' => 'home'],
    ['label' => 'Applications', 'href' => '/admin/applications', 'icon' => 'applications'],
    ['label' => 'Reviewer assignments', 'href' => '/admin/reviewers', 'icon' => 'users'],
    ['label' => 'Allocations', 'href' => '/admin/allocations', 'icon' => 'allocation'],
    ['label' => 'Reports', 'href' => '/admin/reports', 'icon' => 'reports'],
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
    <title>Application Reports | EPay</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>Application Reports</h1>
                <p>Counts are calculated from the current database records.</p>
            </div>
        </header>
        <section class="dashboard-grid">
            <article class="dashboard-card">
                <h2>By status</h2>
                <?php if ($summary === []): ?>
                    <p>No application records exist.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($summary as $row): ?>
                            <li><?= $escape(ucwords(str_replace('_', ' ', $row['status']))) ?>: <?= (int) $row['application_count'] ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </article>
            <article class="dashboard-card">
                <h2>By programme</h2>
                <?php if ($byProgramme === []): ?>
                    <p>No bursary programmes are configured.</p>
                <?php else: ?>
                    <div class="applications-table-wrapper">
                        <table class="applications-table">
                            <thead><tr><th>Programme</th><th>Applications</th><th>Approved/allocated</th></tr></thead>
                            <tbody>
                            <?php foreach ($byProgramme as $row): ?>
                                <tr>
                                    <td><?= $escape($row['programme_name']) ?></td>
                                    <td><?= (int) $row['application_count'] ?></td>
                                    <td><?= (int) $row['successful_count'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </article>
        </section>
    </main>
</div>
</body>
</html>
