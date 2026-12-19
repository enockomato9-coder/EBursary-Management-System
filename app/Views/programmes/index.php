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
    <title>Bursary Programmes | EBursary</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>Bursary Programmes</h1>
                <p>Programmes matching your registered county or constituency.</p>
            </div>
        </header>

        <?php if ($programmePeriods === []): ?>
            <section class="empty-state">
                <div class="empty-state-icon">▤</div>
                <h2>No available programmes</h2>
                <p>
                    No active application periods currently match your registered
                    location. Check back later or update your student profile
                    when profile editing is available.
                </p>
            </section>
        <?php else: ?>
            <section class="dashboard-grid">
                <?php foreach ($programmePeriods as $period): ?>
                    <article class="dashboard-card">
                        <span class="status <?= $period['period_status'] === 'open' ? 'success' : 'warning' ?>">
                            <?= $period['period_status'] === 'open' ? 'Applications open' : 'Opening soon' ?>
                        </span>
                        <h2><?= $escape($period['programme_name']) ?></h2>
                        <p>
                            <?= $escape($period['programme_type'] === 'ng_cdf' ? 'NG-CDF constituency bursary' : 'County government bursary') ?>
                            · <?= $escape($period['period_name']) ?>
                        </p>
                        <p><?= $escape($period['description'] ?: 'Programme details are provided by the administering office.') ?></p>
                        <p>
                            Closes <?= $escape(date('d M Y', strtotime($period['closing_date']))) ?>
                        </p>
                        <a class="btn btn-primary" href="/programmes/details?period_id=<?= (int) $period['period_id'] ?>">
                            View programme
                        </a>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
