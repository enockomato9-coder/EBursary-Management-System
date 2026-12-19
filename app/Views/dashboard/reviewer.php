<?php

declare(strict_types=1);

if (!isset($user) || !is_array($user)) {
    http_response_code(403);
    exit('Access denied.');
}

$reviewerName = htmlspecialchars(
    (string) ($user['full_name'] ?? 'Reviewer'),
    ENT_QUOTES,
    'UTF-8'
);

$firstName = htmlspecialchars(
    explode(' ', trim((string) ($user['full_name'] ?? 'Reviewer')))[0],
    ENT_QUOTES,
    'UTF-8'
);

$csrfToken = htmlspecialchars(
    (string) ($_SESSION['csrf_token'] ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$sidebarLabel = 'Reviewer workspace';
$sidebarRole = 'Application Reviewer';
$sidebarShowAccount = true;
$sidebarItems = [
    ['label' => 'Overview', 'href' => '/dashboard', 'icon' => 'home'],
    ['label' => 'Assigned Applications', 'href' => '/review/assigned', 'icon' => 'applications'],
    ['label' => 'Pending Reviews', 'href' => '/review/pending', 'icon' => 'calendar'],
    ['label' => 'Review History', 'href' => '/review/history', 'icon' => 'history'],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reviewer Dashboard | EBursary</title>

    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>

<body>

<div class="dashboard-layout">

    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>

    <main class="dashboard-main">

        <header class="dashboard-topbar">

            <div class="page-heading">
                <h1>Reviewer Dashboard</h1>
                <p>Review and assess assigned bursary applications.</p>
            </div>

            <div class="topbar-actions">
                <span class="status warning">Reviewer Portal</span>
            </div>

        </header>

        <section class="welcome-banner">

            <h2>Welcome, <?= $firstName ?>!</h2>

            <p>
                Your role helps ensure bursary applications are assessed
                carefully, fairly and consistently according to the
                requirements of each programme.
            </p>

        </section>

        <section class="dashboard-section">

            <div class="section-heading">
                <h2>Review Workspace</h2>
            </div>

            <div class="dashboard-grid">

                <article class="dashboard-card">

                    <div class="card-icon">▤</div>

                    <h3>Assigned Applications</h3>

                    <p>
                        Access applications assigned to your reviewer account.
                    </p>

                    <div style="margin-top: 20px;">
                        <a href="/review/assigned" class="btn btn-primary">
                            View Assignments →
                        </a>
                    </div>

                </article>

                <article class="dashboard-card">

                    <div class="card-icon">◷</div>

                    <h3>Pending Reviews</h3>

                    <p>
                        Identify applications awaiting your assessment.
                    </p>

                    <div style="margin-top: 20px;">
                        <a href="/review/pending" class="btn btn-primary">
                            Review Queue →
                        </a>
                    </div>

                </article>

                <article class="dashboard-card">

                    <div class="card-icon">◴</div>

                    <h3>Review History</h3>

                    <p>
                        Access your previous assessments and review records.
                    </p>

                    <div style="margin-top: 20px;">
                        <a href="/review/history" class="btn btn-outline">
                            View History →
                        </a>
                    </div>

                </article>

            </div>

        </section>

        <section class="dashboard-section">

            <div class="section-heading">
                <h2>Review Activity</h2>
            </div>

            <div class="empty-state">

                <div class="empty-state-icon">◷</div>

                <h3>Open your assigned review queue</h3>

                <p>
                    The queue is limited to applications at workflow stages
                    currently assigned to your active reviewer account.
                </p>

                <a href="/review/assigned" class="btn btn-primary">
                    View assigned applications →
                </a>

            </div>

        </section>

        <footer style="margin-top: 45px; padding: 20px 0; border-top: 1px solid var(--ebursary-border); color: var(--ebursary-muted); font-size: 12px;">
            EBursary Management System · Reviewer Portal
        </footer>

    </main>

</div>
</body>
</html>
