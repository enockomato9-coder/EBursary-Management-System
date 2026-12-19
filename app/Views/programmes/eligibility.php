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
    <title>Eligibility Checker | EBursary</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>Eligibility Checker</h1>
                <p>Check programme location and application-window requirements against your profile.</p>
            </div>
        </header>

        <section class="dashboard-card" style="margin-bottom:20px">
            <strong>Preliminary check only.</strong>
            <p>EBursary checks the programme's county or constituency and application dates. Read the programme's additional criteria below; free-text requirements are not automatically evaluated and must be confirmed with the bursary office.</p>
        </section>

        <?php if ($eligibilityPeriods === []): ?>
            <section class="empty-state">
                <h2>No current or upcoming periods</h2>
                <p>There are no active programme periods to check. Update your location in your profile if it is missing or incorrect.</p>
                <a class="btn btn-outline" href="/profile">Review your profile</a>
            </section>
        <?php else: ?>
            <section class="dashboard-grid">
                <?php foreach ($eligibilityPeriods as $period): ?>
                    <article class="dashboard-card">
                        <span class="status <?= (int) $period['location_match'] === 1 ? 'success' : 'warning' ?>">
                            <?= (int) $period['location_match'] === 1 ? 'Location match' : 'Location does not match' ?>
                        </span>
                        <h2><?= $escape($period['programme_name']) ?></h2>
                        <p><?= $escape($period['period_name']) ?></p>
                        <p>
                            <strong>Scope:</strong>
                            <?= $escape($period['programme_type'] === 'ng_cdf' ? 'NG-CDF constituency' : 'County government') ?>
                            · <?= $escape($period['constituency_name'] ?? $period['county_name'] ?? 'Location not set') ?>
                        </p>
                        <p>
                            <strong>Application window:</strong>
                            <?= $period['period_status'] === 'open' ? 'Open' : 'Opens ' . $escape(date('d M Y', strtotime($period['opening_date']))) ?>
                            · closes <?= $escape(date('d M Y', strtotime($period['closing_date']))) ?>
                        </p>
                        <p><strong>Additional criteria to review:</strong></p>
                        <p><?= nl2br($escape($period['eligibility_criteria'] ?: 'No additional criteria have been provided by the administering office.')) ?></p>
                        <?php if (!empty($period['application_id'])): ?>
                            <?php $isDraft = in_array($period['application_status'], ['draft', 'incomplete', 'returned'], true); ?>
                            <a class="btn btn-primary" href="<?= $isDraft
                                ? '/applications/draft?id=' . (int) $period['application_id']
                                : '/applications/show?id=' . (int) $period['application_id'] ?>">
                                <?= $isDraft ? 'Continue application' : 'View application' ?>
                            </a>
                        <?php elseif ((int) $period['location_match'] === 1 && $period['period_status'] === 'open'): ?>
                            <a class="btn btn-primary" href="/programmes/details?period_id=<?= (int) $period['period_id'] ?>">
                                Review documents and apply
                            </a>
                        <?php elseif ((int) $period['location_match'] !== 1): ?>
                            <a class="btn btn-outline" href="/profile">Check profile location</a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
