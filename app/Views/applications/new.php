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
    <title>Apply for <?= $escape($period['programme_name']) ?> | EPay</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>New bursary application</h1>
                <p><?= $escape($period['programme_name']) ?> · <?= $escape($period['period_name']) ?></p>
            </div>
        </header>

        <?php if ($errors !== []): ?>
            <div class="empty-state" role="alert" style="border-color: var(--epay-danger);">
                <h2>Please check your application</h2>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= $escape($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <section class="dashboard-section">
            <article class="dashboard-card">
                <h2>Application details</h2>
                <p>
                    Your account and location information will be used to
                    associate this application with the selected programme.
                    Review the eligibility criteria before submitting.
                </p>
                <p><?= nl2br($escape($period['eligibility_criteria'] ?: 'No additional eligibility criteria are listed.')) ?></p>
            </article>

            <form action="/applications" method="POST" enctype="multipart/form-data" class="dashboard-card">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <input type="hidden" name="period_id" value="<?= (int) $period['period_id'] ?>">

                <div class="form-group">
                    <label for="requested_amount">Amount requested (KSh)</label>
                    <input
                        type="number"
                        id="requested_amount"
                        name="requested_amount"
                        min="0.01"
                        max="9999999999.99"
                        step="0.01"
                        value="<?= $escape($old['requested_amount'] ?? '') ?>"
                        required
                    >
                </div>

                <h2>Supporting documents</h2>
                <?php if ($requirements === []): ?>
                    <p>No supporting documents are required for this programme.</p>
                <?php else: ?>
                    <?php foreach ($requirements as $requirement): ?>
                        <?php
                        $formats = array_filter(array_map(
                            static fn (string $format): string => strtolower(trim($format)),
                            explode(',', (string) $requirement['allowed_formats'])
                        ));
                        $accept = implode(',', array_map(
                            static fn (string $format): string => '.' . $format,
                            $formats
                        ));
                        $required = (bool) $requirement['is_mandatory'];
                        ?>
                        <div class="form-group">
                            <label for="document-<?= (int) $requirement['id'] ?>">
                                <?= $escape($requirement['document_name']) ?>
                                <?= $required ? '(required)' : '(optional)' ?>
                            </label>
                            <?php if ($requirement['description']): ?>
                                <p><?= $escape($requirement['description']) ?></p>
                            <?php endif; ?>
                            <input
                                type="file"
                                id="document-<?= (int) $requirement['id'] ?>"
                                name="documents[<?= (int) $requirement['id'] ?>]"
                                accept="<?= $escape($accept) ?>"
                                <?= $required ? 'required' : '' ?>
                            >
                            <small>
                                Allowed: <?= $escape(implode(', ', $formats)) ?>.
                                Maximum <?= (int) $requirement['max_size_mb'] ?> MB.
                            </small>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <div class="topbar-actions">
                    <a class="btn btn-outline" href="/programmes/details?period_id=<?= (int) $period['period_id'] ?>">
                        Back
                    </a>
                    <button class="btn btn-primary" type="submit">Submit application</button>
                </div>
            </form>
        </section>
    </main>
</div>
</body>
</html>
