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
    <title>Reviewer Assignments | EBursary</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>Reviewer Assignments</h1>
                <p>Assign active reviewer accounts to programme workflow stages. Keep one active reviewer per stage; submitting a review advances the workflow.</p>
            </div>
        </header>

        <form action="/admin/reviewers/assign" method="POST" class="dashboard-card profile-form">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="form-group">
                <label for="stage_id">Workflow stage</label>
                <select id="stage_id" name="stage_id" required>
                    <option value="">Select stage</option>
                    <?php foreach ($stages as $stage): ?>
                        <option value="<?= (int) $stage['id'] ?>">
                            <?= $escape($stage['programme_name']) ?> — <?= (int) $stage['stage_order'] ?>. <?= $escape($stage['stage_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="reviewer_id">Reviewer account</label>
                <select id="reviewer_id" name="reviewer_id" required>
                    <option value="">Select reviewer</option>
                    <?php foreach ($reviewers as $reviewer): ?>
                        <option value="<?= (int) $reviewer['id'] ?>">
                            <?= $escape($reviewer['full_name']) ?> (<?= $escape($reviewer['email']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <input type="hidden" name="active" value="1">
            <button type="submit" class="btn btn-primary">Assign reviewer</button>
        </form>

        <section class="applications-panel" style="margin-top: 24px;">
            <h2>Current assignments</h2>
            <?php if ($assignments === []): ?>
                <p>No reviewer assignments have been recorded.</p>
            <?php else: ?>
                <div class="applications-table-wrapper">
                    <table class="applications-table">
                        <thead><tr><th>Programme</th><th>Stage</th><th>Reviewer</th><th>State</th><th>Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($assignments as $assignment): ?>
                            <tr>
                                <td><?= $escape($assignment['programme_name']) ?></td>
                                <td><?= $escape($assignment['stage_name']) ?></td>
                                <td><?= $escape($assignment['reviewer_name']) ?></td>
                                <td><?= (bool) $assignment['is_active'] ? 'Active' : 'Inactive' ?></td>
                                <td>
                                    <form action="/admin/reviewers/assign" method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                        <input type="hidden" name="stage_id" value="<?= (int) $assignment['workflow_stage_id'] ?>">
                                        <input type="hidden" name="reviewer_id" value="<?= (int) $assignment['reviewer_id'] ?>">
                                        <input type="hidden" name="active" value="<?= (bool) $assignment['is_active'] ? '0' : '1' ?>">
                                        <button class="btn btn-outline" type="submit">
                                            <?= (bool) $assignment['is_active'] ? 'Deactivate' : 'Reactivate' ?>
                                        </button>
                                    </form>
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
