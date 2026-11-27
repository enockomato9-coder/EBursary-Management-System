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
    <title>Applications | EPay Administration</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>Applications</h1>
                <p>Review submitted applications and record administrative decisions.</p>
            </div>
        </header>
        <section class="applications-panel">
            <?php if ($applications === []): ?>
                <div class="empty-state"><h2>No applications found</h2><p>Submitted applications will appear here.</p></div>
            <?php else: ?>
                <div class="applications-table-wrapper">
                    <table class="applications-table">
                        <thead><tr><th>Reference</th><th>Student</th><th>Programme</th><th>Requested</th><th>Status</th><th>Decision</th></tr></thead>
                        <tbody>
                        <?php foreach ($applications as $application): ?>
                            <tr>
                                <td><?= $escape($application['application_number']) ?></td>
                                <td><?= $escape($application['student_name']) ?></td>
                                <td><?= $escape($application['programme_name']) ?><br><small><?= $escape($application['period_name']) ?></small></td>
                                <td>KSh <?= number_format((float) $application['requested_amount'], 2) ?></td>
                                <td><span class="status warning"><?= $escape(ucwords(str_replace('_', ' ', $application['status']))) ?></span></td>
                                <td>
                                    <?php if (in_array($application['status'], ['verified', 'recommended'], true)): ?>
                                        <form action="/admin/applications/decision" method="POST" class="inline-form">
                                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                            <input type="hidden" name="application_id" value="<?= (int) $application['id'] ?>">
                                            <button class="btn btn-primary" type="submit" name="decision" value="approved">Approve</button>
                                            <button class="btn btn-outline" type="submit" name="decision" value="rejected">Reject</button>
                                        </form>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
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
