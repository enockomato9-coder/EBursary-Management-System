<?php

declare(strict_types=1);

if (!isset($user) || !is_array($user)) {
    http_response_code(403);
    exit('Access denied.');
}

$adminName = htmlspecialchars(
    (string) ($user['full_name'] ?? 'System Administrator'),
    ENT_QUOTES,
    'UTF-8'
);

$firstName = htmlspecialchars(
    explode(' ', trim((string) ($user['full_name'] ?? 'System Administrator')))[0],
    ENT_QUOTES,
    'UTF-8'
);

$csrfToken = htmlspecialchars(
    (string) ($_SESSION['csrf_token'] ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$sidebarLabel = 'System control';
$sidebarRole = 'System Administrator';
$sidebarShowAccount = true;
$sidebarItems = [
    ['label' => 'Overview', 'href' => '/dashboard', 'icon' => 'home'],
    ['label' => 'User Accounts and Roles', 'href' => '/system/users', 'icon' => 'users'],
    ['label' => 'Audit Logs', 'href' => '/system/audit-logs', 'icon' => 'audit'],
    ['label' => 'System Settings', 'href' => '/system/settings', 'icon' => 'settings'],
    ['label' => 'Security Centre', 'href' => '/system/security', 'icon' => 'shield'],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>System Administration | EBursary</title>

    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>

<body>

<div class="dashboard-layout">

    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>

    <main class="dashboard-main">

        <header class="dashboard-topbar">

            <div class="page-heading">
                <h1>System Administration</h1>
                <p>Monitor and manage the EBursary platform infrastructure.</p>
            </div>

            <div class="topbar-actions">
                <span class="status success">System Control Portal</span>
            </div>

        </header>

        <section class="welcome-banner">

            <h2>Welcome, <?= $firstName ?>!</h2>

            <p>
                Manage platform accounts, access permissions, security
                configurations and system records from this central
                administration workspace.
            </p>

        </section>

        <section class="dashboard-section">

            <div class="section-heading">
                <h2>System administration</h2>
            </div>

            <div class="dashboard-grid">

                <article class="dashboard-card">

                    <div class="card-icon">♙</div>

                    <h3>User Accounts</h3>

                    <p>
                        Manage registered accounts and account activation
                        status.
                    </p>

                    <div style="margin-top: 20px;">
                        <a href="/system/users" class="btn btn-primary">
                            Manage Users →
                        </a>
                    </div>

                </article>

                <article class="dashboard-card">

                    <div class="card-icon">▤</div>

                    <h3>Audit Logs</h3>

                    <p>
                        Inspect recorded system activities and administrative
                        actions.
                    </p>

                    <div style="margin-top: 20px;">
                        <a href="/system/audit-logs" class="btn btn-outline">
                            View Logs →
                        </a>
                    </div>

                </article>

                <article class="dashboard-card">

                    <div class="card-icon">⚙</div>

                    <h3>System Settings</h3>

                    <p>
                        Manage platform-wide settings and operational
                        configurations.
                    </p>

                    <div style="margin-top: 20px;">
                        <a href="/system/settings" class="btn btn-outline">
                            Open Settings →
                        </a>
                    </div>

                </article>

                <article class="dashboard-card">

                    <div class="card-icon">◇</div>

                    <h3>Security Centre</h3>

                    <p>
                        Review security-related configurations and
                        administrative controls.
                    </p>

                    <div style="margin-top: 20px;">
                        <a href="/system/security" class="btn btn-outline">
                            Security Centre →
                        </a>
                    </div>

                </article>

            </div>

        </section>

        <section class="dashboard-section">

            <div class="section-heading">
                <h2>System Activity</h2>
            </div>

            <div class="empty-state">

                <div class="empty-state-icon">◇</div>

                <h3>Security events are drawn from the audit log</h3>

                <p>
                    Account changes and supported application actions are
                    recorded. Failed login attempts are not yet tracked as a
                    separate security event.
                </p>

            </div>

        </section>

        <footer style="margin-top: 45px; padding: 20px 0; border-top: 1px solid var(--ebursary-border); color: var(--ebursary-muted); font-size: 12px;">
            EBursary Management System · System Administration
        </footer>

    </main>

</div>
</body>
</html>
