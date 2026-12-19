<?php
declare(strict_types=1);

$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$statusLabels = [
    'submitted' => 'Submitted',
    'under_review' => 'Under review',
    'awaiting_student' => 'Awaiting student',
    'resolved' => 'Resolved',
    'rejected' => 'Closed',
    'withdrawn' => 'Withdrawn',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complaints &amp; Appeals Queue | EBursary</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <style>
        .case-workspace { max-width:1350px; margin:0 auto; }
        .case-form { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; margin-top:14px; }
        .case-form .full { grid-column:1/-1; }
        .case-form label { display:block; font-weight:600; }
        .case-form select,.case-form textarea { display:block; width:100%; margin-top:5px; padding:10px 12px; border:1px solid var(--ebursary-border); border-radius:8px; background:#fff; }
        .case-form textarea { resize:vertical; }
        .case-history-entry { margin:12px 0; padding:12px; border-left:3px solid var(--ebursary-gold); background:#faf8fc; color:var(--ebursary-muted); }
        .case-table { width:100%; border-collapse:collapse; text-align:left; }
        .case-table th,.case-table td { padding:12px; border-bottom:1px solid var(--ebursary-border); vertical-align:top; }
        .case-table th { color:var(--ebursary-muted); font-size:11px; text-transform:uppercase; }
        .case-table-wrapper { overflow-x:auto; }
        .case-section { margin-bottom:22px; }
        @media(max-width:700px) { .case-form { grid-template-columns:1fr; } .case-form .full { grid-column:auto; } }
    </style>
</head>
<body>
<div class="dashboard-layout">
<?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
<main class="dashboard-main case-workspace">
    <header class="dashboard-topbar">
        <div class="page-heading">
            <p class="eyebrow"><?= $escape($userRole) ?></p>
            <h1>Complaints &amp; Appeals</h1>
            <p>Review cases, manage assignments, and communicate decisions to students.</p>
        </div>
    </header>

    <section class="dashboard-card case-section">
        <?php if ($cases === []): ?>
            <p>There are no submitted cases.</p>
        <?php else: ?>
            <div class="case-table-wrapper">
                <table class="case-table">
                    <thead>
                    <tr><th>Case</th><th>Student</th><th>Application</th><th>Status</th><th>Priority</th><th>Assigned to</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($cases as $case): ?>
                        <tr>
                            <td>
                                <strong>#<?= $escape($case['id']) ?> · <?= $escape(ucfirst($case['case_type'])) ?></strong>
                                <div><?= $escape($case['subject']) ?></div>
                                <small>Updated <?= $escape($case['updated_at']) ?></small>
                            </td>
                            <td><?= $escape($case['student_name']) ?><br><small><?= $escape($case['student_email']) ?></small></td>
                            <td><?= $escape($case['application_number'] ?? '—') ?></td>
                            <td><?= $escape($statusLabels[$case['status']] ?? $case['status']) ?></td>
                            <td><?= $escape(ucfirst($case['priority'])) ?></td>
                            <td><?= $escape($case['assignee_name'] ?? 'Unassigned') ?></td>
                        </tr>
                        <tr>
                            <td colspan="6">
                                <details>
                                    <summary>Review case and update status</summary>
                                    <?php foreach ($historyByCase[$case['id']] ?? [] as $entry): ?>
                                        <p class="case-history-entry">
                                            <strong><?= $escape($statusLabels[$entry['new_status']] ?? $entry['new_status']) ?></strong>
                                            · <?= $escape($entry['changed_by_name'] ?? 'Account') ?>
                                            · <?= $escape($entry['changed_at']) ?>
                                            <?php if ($entry['remarks'] !== ''): ?>
                                                <br><?= nl2br($escape($entry['remarks'])) ?>
                                            <?php endif; ?>
                                        </p>
                                    <?php endforeach; ?>
                                    <?php if (!in_array($case['status'], ['resolved', 'rejected', 'withdrawn'], true)): ?>
                                        <form action="/admin/cases/update" method="post" class="case-form">
                                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                            <input type="hidden" name="case_id" value="<?= $escape($case['id']) ?>">
                                            <label>
                                                Status
                                                <select name="status" required>
                                                    <option value="under_review" <?= $case['status'] === 'under_review' ? 'selected' : '' ?>>Under review</option>
                                                    <option value="awaiting_student" <?= $case['status'] === 'awaiting_student' ? 'selected' : '' ?>>Awaiting student</option>
                                                    <option value="resolved">Resolve</option>
                                                    <option value="rejected">Close without resolution</option>
                                                </select>
                                            </label>
                                            <label>
                                                Assigned staff
                                                <select name="assigned_to" required>
                                                    <?php foreach ($staff as $staffUser): ?>
                                                        <option value="<?= $escape($staffUser['id']) ?>" <?= (int) $case['assigned_to'] === (int) $staffUser['id'] ? 'selected' : '' ?>>
                                                            <?= $escape($staffUser['full_name']) ?> (<?= $escape(str_replace('_', ' ', $staffUser['role'])) ?>)
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </label>
                                            <label class="full">
                                                Student update
                                                <textarea name="remarks" rows="3" minlength="3" maxlength="5000" required></textarea>
                                            </label>
                                            <div class="full">
                                                <button type="submit" class="btn btn-primary">Save update and notify student</button>
                                                <?php if ($case['conversation_id']): ?>
                                                    <a class="btn btn-outline" href="/messages/show?id=<?= $escape($case['conversation_id']) ?>">Open conversation</a>
                                                <?php endif; ?>
                                            </div>
                                        </form>
                                    <?php elseif ($case['conversation_id']): ?>
                                        <a href="/messages/show?id=<?= $escape($case['conversation_id']) ?>">Open conversation</a>
                                    <?php endif; ?>
                                </details>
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
