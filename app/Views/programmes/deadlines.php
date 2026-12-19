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
    <title>Application Deadlines | EBursary</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>Application Deadlines</h1>
                <p>Upcoming opening dates and closing deadlines for programmes matching your registered location.</p>
            </div>
        </header>

        <?php if ($deadlines === []): ?>
            <section class="empty-state">
                <div class="empty-state-icon">◷</div>
                <h2>No upcoming deadlines</h2>
                <p>No active bursary periods currently match your registered county or constituency.</p>
                <a class="btn btn-outline" href="/profile">Review your profile location</a>
            </section>
        <?php else: ?>
            <section class="dashboard-grid">
                <?php foreach ($deadlines as $deadline): ?>
                    <article class="dashboard-card">
                        <span class="status <?= $deadline['period_status'] === 'open' ? 'success' : 'warning' ?>">
                            <?= $deadline['period_status'] === 'open' ? 'Applications open' : 'Opening soon' ?>
                        </span>
                        <h2><?= $escape($deadline['programme_name']) ?></h2>
                        <p><?= $escape($deadline['period_name']) ?></p>
                        <p>
                            <strong>Opens:</strong>
                            <?= $escape(date('d M Y', strtotime($deadline['opening_date']))) ?>
                        </p>
                        <p>
                            <strong>Closes:</strong>
                            <?= $escape(date('d M Y', strtotime($deadline['closing_date']))) ?>
                        </p>
                        <p>
                            <strong>
                                <?= $deadline['days_remaining'] === 0
                                    ? 'Closing today'
                                    : $escape($deadline['days_remaining'] . ' days remaining') ?>
                            </strong>
                        </p>
                        <?php if (!empty($deadline['application_id'])): ?>
                            <?php $isDraft = in_array($deadline['application_status'], ['draft', 'incomplete', 'returned'], true); ?>
                            <a class="btn btn-primary" href="<?= $isDraft
                                ? '/applications/draft?id=' . (int) $deadline['application_id']
                                : '/applications/show?id=' . (int) $deadline['application_id'] ?>">
                                <?= $isDraft ? 'Continue application' : 'View application' ?>
                            </a>
                        <?php else: ?>
                            <a class="btn btn-primary" href="/programmes/details?period_id=<?= (int) $deadline['period_id'] ?>">
                                Review eligibility and apply
                            </a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
