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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escape($period['programme_name']) ?> | EBursary</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1><?= $escape($period['programme_name']) ?></h1>
                <p><?= $escape($period['period_name']) ?></p>
            </div>
            <span class="status <?= $period['period_status'] === 'open' ? 'success' : 'warning' ?>">
                <?= $period['period_status'] === 'open' ? 'Applications open' : 'Opening soon' ?>
            </span>
        </header>

        <section class="dashboard-section">
            <article class="dashboard-card">
                <h2>Programme information</h2>
                <p><?= nl2br($escape($period['description'] ?: 'No additional programme description has been provided.')) ?></p>
                <p>
                    <strong>Programme:</strong>
                    <?= $escape($period['programme_type'] === 'ng_cdf' ? 'NG-CDF constituency bursary' : 'County government bursary') ?>
                </p>
                <?php if ($period['county_name']): ?>
                    <p><strong>County:</strong> <?= $escape($period['county_name']) ?></p>
                <?php endif; ?>
                <?php if ($period['constituency_name']): ?>
                    <p><strong>Constituency:</strong> <?= $escape($period['constituency_name']) ?></p>
                <?php endif; ?>
                <p><strong>Opens:</strong> <?= $escape(date('d M Y', strtotime($period['opening_date']))) ?></p>
                <p><strong>Closes:</strong> <?= $escape(date('d M Y', strtotime($period['closing_date']))) ?></p>
            </article>

            <article class="dashboard-card">
                <h2>Eligibility requirements</h2>
                <p><?= nl2br($escape($period['eligibility_criteria'] ?: 'No additional eligibility criteria have been provided.')) ?></p>
                <p>Your registered location must match the programme's county or constituency scope.</p>
            </article>

            <article class="dashboard-card">
                <h2>Supporting documents</h2>
                <?php if ($requirements === []): ?>
                    <p>No supporting documents have been specified for this programme.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($requirements as $requirement): ?>
                            <li>
                                <strong><?= $escape($requirement['document_name']) ?></strong>
                                <?= (bool) $requirement['is_mandatory'] ? '(required)' : '(optional)' ?>
                                — <?= $escape($requirement['allowed_formats']) ?>,
                                up to <?= (int) $requirement['max_size_mb'] ?> MB
                                <?php if ($requirement['description']): ?>
                                    <br><?= $escape($requirement['description']) ?>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </article>
        </section>

        <div class="topbar-actions">
            <a class="btn btn-outline" href="/programmes">Back to programmes</a>
            <?php if ($period['period_status'] === 'open'): ?>
                <a class="btn btn-primary" href="/applications/new?period_id=<?= (int) $period['period_id'] ?>">
                    Start application
                </a>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>
