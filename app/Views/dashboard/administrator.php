<?php

declare(strict_types=1);

if (!isset($user) || !is_array($user)) {
    http_response_code(403);
    exit('Access denied.');
}

$adminName = htmlspecialchars(
    (string) ($user['full_name'] ?? 'Administrator'),
    ENT_QUOTES,
    'UTF-8'
);

$firstName = htmlspecialchars(
    explode(' ', trim((string) ($user['full_name'] ?? 'Administrator')))[0],
    ENT_QUOTES,
    'UTF-8'
);

$csrfToken = htmlspecialchars(
    (string) ($_SESSION['csrf_token'] ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$sidebarLabel = 'Administration';
$sidebarRole = 'Administrator';
$sidebarShowAccount = true;
$sidebarItems = [
    ['label' => 'Overview', 'href' => '/dashboard', 'icon' => 'home'],
    ['label' => 'Applications', 'href' => '/admin/applications', 'icon' => 'applications'],
    ['label' => 'Reviewers', 'href' => '/admin/reviewers', 'icon' => 'users'],
    ['label' => 'Allocations', 'href' => '/admin/allocations', 'icon' => 'allocation'],
    ['label' => 'Reports', 'href' => '/admin/reports', 'icon' => 'reports'],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administrator Dashboard | EBursary</title>

    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>

<body>

<div class="dashboard-layout">

    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>

    <main class="dashboard-main">

        <header class="dashboard-topbar">

            <div class="page-heading">
                <h1>Administrator Dashboard</h1>
                <p>Review applications, coordinate reviewers and record allocations.</p>
            </div>

            <div class="topbar-actions">
                <span class="status success">Administration Portal</span>
            </div>

        </header>

        <section class="welcome-banner">

            <h2>Welcome, <?= $firstName ?>!</h2>

            <p>
                Review recommendations and decisions, maintain reviewer
                assignments, configure programmes and application periods,
                and record administrative allocations.
            </p>

        </section>

        <section class="dashboard-section">

            <div class="section-heading">
                <h2>Application management</h2>
            </div>

            <div class="dashboard-grid">

                <article class="dashboard-card">

                    <div class="card-icon">▦</div>

                    <h3>Bursary Programmes</h3>

                    <p>
                        Create programmes, application periods, eligibility
                        rules and required supporting documents.
                    </p>

                    <div style="margin-top: 20px;">
                        <a href="/admin/programmes" class="btn btn-primary">
                            Manage Programmes →
                        </a>
                    </div>

                </article>

                <article class="dashboard-card">

                    <div class="card-icon">▤</div>

                    <h3>Applications</h3>

                    <p>
                        Monitor submitted applications and their processing
                        stages.
                    </p>

                    <div style="margin-top: 20px;">
                        <a href="/admin/applications" class="btn btn-primary">
                            View Applications →
                        </a>
                    </div>

                </article>

                <article class="dashboard-card">

                    <div class="card-icon">♙</div>

                    <h3>Reviewer Management</h3>

                    <p>
                        Coordinate reviewers and manage application
                        assignments.
                    </p>

                    <div style="margin-top: 20px;">
                        <a href="/admin/reviewers" class="btn btn-outline">
                            Manage Reviewers →
                        </a>
                    </div>

                </article>

                <article class="dashboard-card">

                    <div class="card-icon">◈</div>

                    <h3>Bursary Allocations</h3>

                    <p>
                        Record approved bursary allocations and their
                        associated decisions.
                    </p>

                    <div style="margin-top: 20px;">
                        <a href="/admin/allocations" class="btn btn-outline">
                            View Allocations →
                        </a>
                    </div>

                </article>

                <article class="dashboard-card">

                    <div class="card-icon">▥</div>

                    <h3>Reports and Analytics</h3>

                    <p>
                        Access programme, application and allocation reports.
                    </p>

                    <div style="margin-top: 20px;">
                        <a href="/admin/reports" class="btn btn-outline">
                            View Reports →
                        </a>
                    </div>

                </article>

            </div>

        </section>

        <section class="dashboard-section">

            <div class="section-heading">
                <h2>Administration Activity</h2>
            </div>

            <div class="empty-state">

                <div class="empty-state-icon">▥</div>

                <h3>Application workflow tools</h3>

                <p>
                    Use the application list to record decisions, the reviewer
                    page to manage stage assignments, and allocation records
                    to capture approved bursary amounts.
                </p>

            </div>

        </section>

        <footer style="margin-top: 45px; padding: 20px 0; border-top: 1px solid var(--ebursary-border); color: var(--ebursary-muted); font-size: 12px;">
            EBursary Management System · Administrator Portal
        </footer>

    </main>

</div>
</body>
</html>
