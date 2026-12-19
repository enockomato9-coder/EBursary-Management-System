<?php

declare(strict_types=1);

$sidebarLabel = 'Reviewer workspace';
$sidebarRole = 'Application Reviewer';
$sidebarShowAccount = true;
$sidebarItems = [
    ['label' => 'Overview', 'href' => '/dashboard', 'icon' => 'home'],
    ['label' => 'Assigned Applications', 'href' => '/review/assigned', 'icon' => 'applications'],
    ['label' => 'Review History', 'href' => '/review/history', 'icon' => 'history'],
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
    <title><?= $history ? 'Review History' : 'Assigned Applications' ?> | EBursary</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1><?= $history ? 'Review History' : 'Assigned Applications' ?></h1>
                <p>
                    <?= $history
                        ? 'Applications you have already reviewed.'
                        : 'Applications at a workflow stage currently assigned to you.' ?>
                </p>
            </div>
        </header>

        <?php if ($applications === []): ?>
            <section class="empty-state">
                <div class="empty-state-icon">▤</div>
                <h2><?= $history ? 'No reviews recorded' : 'No applications assigned' ?></h2>
                <p>
                    <?= $history
                        ? 'Your completed reviews will appear here.'
                        : 'Applications will appear here when an active workflow stage is assigned to your reviewer account.' ?>
                </p>
            </section>
        <?php else: ?>
            <section class="applications-panel">
                <div class="applications-table-wrapper">
                    <table class="applications-table">
                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Programme</th>
                                <th>Workflow stage</th>
                                <th>Status</th>
                                <th>Submitted</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($applications as $application): ?>
                            <tr>
                                <td><?= $escape($application['application_number']) ?></td>
                                <td>
                                    <?= $escape($application['programme_name']) ?><br>
                                    <small><?= $escape($application['period_name']) ?></small>
                                </td>
                                <td><?= $escape($application['stage_name']) ?></td>
                                <td><span class="status warning"><?= $escape(ucwords(str_replace('_', ' ', $application['status']))) ?></span></td>
                                <td>
                                    <?= $application['submission_date']
                                        ? $escape(date('d M Y', strtotime($application['submission_date'])))
                                        : '—' ?>
                                </td>
                                <td>
                                    <a class="btn btn-outline" href="/review/show?id=<?= (int) $application['id'] ?>">
                                        <?= $history ? 'View review' : 'Open review' ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
