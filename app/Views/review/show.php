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
    <title>Review <?= $escape($application['application_number']) ?> | EBursary</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>Review application</h1>
                <p><?= $escape($application['application_number']) ?> · <?= $escape($application['programme_name']) ?></p>
            </div>
            <span class="status warning"><?= $escape(ucwords(str_replace('_', ' ', $application['status']))) ?></span>
        </header>

        <section class="dashboard-section dashboard-grid">
            <article class="dashboard-card">
                <h2>Applicant details</h2>
                <p><strong>Name:</strong> <?= $escape($application['student_name']) ?></p>
                <p><strong>Email:</strong> <?= $escape($application['student_email']) ?></p>
                <p><strong>Institution:</strong> <?= $escape($application['institution_name']) ?></p>
                <p><strong>Course:</strong> <?= $escape($application['course'] ?: 'Not provided') ?></p>
                <p><strong>Study level:</strong> <?= $escape($application['study_level'] ?: 'Not provided') ?></p>
                <p><strong>Year:</strong> <?= $escape($application['year_of_study'] ?: 'Not provided') ?></p>
                <p><strong>Residence:</strong>
                    <?= $escape($application['residence_ward'] ?: 'Ward not provided') ?>,
                    <?= $escape($application['residence_constituency'] ?: 'Constituency not provided') ?>,
                    <?= $escape($application['residence_county'] ?: 'County not provided') ?>
                </p>
                <p><strong>Requested:</strong> KSh <?= number_format((float) $application['requested_amount'], 2) ?></p>
            </article>

            <article class="dashboard-card">
                <h2>Supporting documents</h2>
                <?php if ($documents === []): ?>
                    <p>No supporting documents were attached.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($documents as $document): ?>
                            <li>
                                <?= $escape($document['document_type']) ?>
                                — <a href="/review/document?id=<?= (int) $document['id'] ?>">Download securely</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </article>

            <article class="dashboard-card">
                <h2>Review activity · <?= $escape($application['stage_name']) ?></h2>
                <?php if ($reviews === []): ?>
                    <p>No review comments recorded yet.</p>
                <?php else: ?>
                    <?php foreach ($reviews as $review): ?>
                        <div>
                            <strong><?= $escape($review['reviewer_name']) ?> · <?= $escape(ucwords(str_replace('_', ' ', $review['decision']))) ?></strong>
                            <p><?= nl2br($escape($review['comments'])) ?></p>
                            <small><?= $escape(date('d M Y H:i', strtotime($review['reviewed_at']))) ?></small>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </article>

            <?php if ($canReview): ?>
                <form action="/review/submit" method="POST" class="dashboard-card">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <input type="hidden" name="application_id" value="<?= (int) $application['id'] ?>">
                    <h2>Record your recommendation</h2>
                    <div class="form-group">
                        <label for="decision">Recommendation</label>
                        <select id="decision" name="decision" required>
                            <option value="">Select recommendation</option>
                            <option value="verified">Verified — move to next workflow stage</option>
                            <option value="recommended">Recommend for approval</option>
                            <option value="rejected">Recommend rejection</option>
                            <option value="incomplete">Request missing documents / corrections</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="comments">Review comments</label>
                        <textarea id="comments" name="comments" rows="5" minlength="5" maxlength="5000" required></textarea>
                        <small>For a document request, list each missing or unreadable item and the correction required.</small>
                    </div>
                    <button class="btn btn-primary" type="submit">Submit review</button>
                </form>
            <?php else: ?>
                <article class="dashboard-card">
                    <h2>Your review</h2>
                    <p>This workflow stage has already been reviewed by you, or is no longer awaiting your action.</p>
                </article>
            <?php endif; ?>
        </section>
        <a class="btn btn-outline" href="/review/assigned">Back to assigned applications</a>
    </main>
</div>
</body>
</html>
