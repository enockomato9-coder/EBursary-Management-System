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
    <title>Application Oversight | EBursary</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>Application Oversight</h1>
                <p>Platform-wide read-only overview of database-backed application records.</p>
            </div>
        </header>
        <section class="dashboard-grid">
            <?php foreach ($summary as $item): ?>
                <article class="dashboard-card">
                    <h2><?= $escape(ucwords(str_replace('_', ' ', $item['status']))) ?></h2>
                    <p><?= (int) $item['application_count'] ?> applications</p>
                </article>
            <?php endforeach; ?>
        </section>
        <section class="applications-panel" style="margin-top:20px">
            <?php if ($applications === []): ?>
                <div class="empty-state"><h2>No application records</h2></div>
            <?php else: ?>
                <div class="applications-table-wrapper">
                    <table class="applications-table">
                        <thead><tr><th>Application</th><th>Student</th><th>Programme / Period</th><th>Residence</th><th>Requested</th><th>Allocated</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($applications as $application): ?>
                            <tr>
                                <td><?= $escape($application['application_number']) ?></td>
                                <td><?= $escape($application['student_name']) ?></td>
                                <td><?= $escape($application['programme_name']) ?><br><small><?= $escape($application['period_name']) ?></small></td>
                                <td>
                                    <?= $escape($application['residence_ward'] ?: '—') ?><br>
                                    <small>
                                        <?= $escape($application['residence_constituency'] ?: '—') ?>,
                                        <?= $escape($application['residence_county'] ?: '—') ?>
                                    </small>
                                </td>
                                <td><?= $escape($application['requested_amount'] ?? '—') ?></td>
                                <td><?= $escape($application['allocated_amount'] ?? '—') ?></td>
                                <td><?= $escape(ucwords(str_replace('_', ' ', $application['status']))) ?></td>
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
