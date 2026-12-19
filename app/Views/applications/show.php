<?php

declare(strict_types=1);

$sidebarLabel = 'Student workspace';
$sidebarRole = 'Student';
$sidebarShowAccount = true;
$sidebarItems = [
    ['label' => 'Overview', 'href' => '/dashboard', 'icon' => 'home'],
    ['label' => 'My Applications', 'href' => '/applications', 'icon' => 'applications'],
    ['label' => 'Bursary Programmes', 'href' => '/programmes', 'icon' => 'book'],
    ['label' => 'My Profile', 'href' => '/profile', 'icon' => 'user'],
];
$escape = static fn ($value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
$statusLabels = [
    'draft' => 'Draft',
    'submitted' => 'Submitted',
    'under_review' => 'Under review',
    'incomplete' => 'Incomplete',
    'returned' => 'Returned for correction',
    'verified' => 'Verified',
    'recommended' => 'Recommended',
    'approved' => 'Approved',
    'rejected' => 'Rejected',
    'allocated' => 'Allocated',
    'disbursed' => 'Disbursed',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application <?= $escape($application['application_number']) ?> | EBursary</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>Application status</h1>
                <p><?= $escape($application['programme_name']) ?> · <?= $escape($application['period_name']) ?></p>
            </div>
            <span class="status warning">
                <?= $escape($statusLabels[$application['status']] ?? 'Unknown') ?>
            </span>
        </header>

        <section class="dashboard-section dashboard-grid">
            <article class="dashboard-card">
                <h2>Application details</h2>
                <p><strong>Reference:</strong> <?= $escape($application['application_number']) ?></p>
                <p>
                    <strong>Amount requested:</strong>
                    KSh <?= number_format((float) $application['requested_amount'], 2) ?>
                </p>
                <p>
                    <strong>Submitted:</strong>
                    <?= $application['submission_date']
                        ? $escape(date('d M Y H:i', strtotime($application['submission_date'])))
                        : 'Not submitted' ?>
                </p>
                <?php if (in_array($application['status'], ['incomplete', 'returned'], true)): ?>
                    <p class="application-notice">
                        Review the status history for the requested corrections, then update your application.
                    </p>
                    <a class="btn btn-primary" href="/applications/draft?id=<?= (int) $application['id'] ?>">
                        Correct and resubmit
                    </a>
                <?php endif; ?>
            </article>

            <article class="dashboard-card">
                <h2>Supporting documents</h2>
                <?php if ($documents === []): ?>
                    <p>No documents were attached to this application.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($documents as $document): ?>
                            <li>
                                <?= $escape($document['document_type']) ?>
                                (<?= number_format((int) $document['file_size'] / 1024, 0) ?> KB)
                                — <a href="/applications/document?id=<?= (int) $document['id'] ?>">Download</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </article>

            <article class="dashboard-card">
                <h2>Status history</h2>
                <?php if ($history === []): ?>
                    <p>No status changes have been recorded.</p>
                <?php else: ?>
                    <ol>
                        <?php foreach ($history as $event): ?>
                            <li>
                                <strong><?= $escape($statusLabels[$event['new_status']] ?? 'Unknown') ?></strong>
                                — <?= $escape(date('d M Y H:i', strtotime($event['changed_at']))) ?>
                                <?php if ($event['remarks']): ?>
                                    <br><?= $escape($event['remarks']) ?>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </article>
        </section>

        <a class="btn btn-outline" href="/applications">Back to my applications</a>
    </main>
</div>
</body>
</html>
