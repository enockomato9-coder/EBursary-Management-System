<?php
declare(strict_types=1);

$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$statusLabels = [
    'submitted' => 'Submitted',
    'under_review' => 'Under review',
    'awaiting_student' => 'Awaiting your response',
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
    <title>Complaints &amp; Appeals | EBursary</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <style>
        .case-workspace { max-width: 1250px; margin: 0 auto; }
        .case-form { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
        .case-form .full { grid-column:1/-1; }
        .case-form label { display:block; font-weight:600; }
        .case-form input,.case-form select,.case-form textarea { display:block; width:100%; margin-top:5px; padding:10px 12px; border:1px solid var(--ebursary-border); border-radius:8px; background:#fff; }
        .case-form textarea { resize:vertical; }
        .case-hint,.case-history-entry { color:var(--ebursary-muted); }
        .case-history-entry { margin:12px 0; padding:12px; border-left:3px solid var(--ebursary-gold); background:#faf8fc; }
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
            <p class="eyebrow">Student services</p>
            <h1>Complaints &amp; Appeals</h1>
            <p>Submit a complaint or appeal and follow its status and staff updates.</p>
        </div>
    </header>

    <section class="dashboard-card case-section">
        <h2>Open a case</h2>
        <form action="/cases/create" method="post" class="case-form">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <label>
                Case type
                <select name="case_type" required>
                    <option value="complaint">Complaint</option>
                    <option value="appeal">Appeal a rejected application</option>
                </select>
            </label>
            <label>
                Related application <span class="case-hint">(optional for complaints)</span>
                <select name="application_id">
                    <option value="">Not linked to an application</option>
                    <?php foreach ($applications as $application): ?>
                        <option value="<?= $escape($application['id']) ?>">
                            <?= $escape($application['application_number']) ?>
                            — <?= $escape(ucfirst(str_replace('_', ' ', $application['status']))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="full">
                Subject
                <input type="text" name="subject" maxlength="200" minlength="3" required>
            </label>
            <label class="full">
                Explain your concern
                <textarea name="description" rows="5" minlength="10" maxlength="10000" required></textarea>
            </label>
            <div class="full">
                <button type="submit" class="btn btn-primary">Submit case</button>
            </div>
        </form>
        <p class="case-hint">Appeals are available for rejected applications. Each case opens a private conversation with the assigned staff member.</p>
    </section>

    <section class="dashboard-card case-section">
        <h2>Your cases</h2>
        <?php if ($cases === []): ?>
            <p>You have not submitted any complaints or appeals.</p>
        <?php else: ?>
            <div class="case-table-wrapper">
                <table class="case-table">
                    <thead><tr><th>Case</th><th>Application</th><th>Status</th><th>Last updated</th><th>Conversation</th></tr></thead>
                    <tbody>
                    <?php foreach ($cases as $case): ?>
                        <tr>
                            <td>
                                <strong>#<?= $escape($case['id']) ?> · <?= $escape(ucfirst($case['case_type'])) ?></strong>
                                <div><?= $escape($case['subject']) ?></div>
                            </td>
                            <td><?= $escape($case['application_number'] ?? '—') ?></td>
                            <td><?= $escape($statusLabels[$case['status']] ?? $case['status']) ?></td>
                            <td><?= $escape($case['updated_at']) ?></td>
                            <td>
                                <?php if ($case['conversation_id']): ?>
                                    <a href="/messages/show?id=<?= $escape($case['conversation_id']) ?>">Open messages</a>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="5">
                                <details>
                                    <summary>Case details and history</summary>
                                    <p><?= nl2br($escape($case['description'])) ?></p>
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
