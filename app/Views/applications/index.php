<?php
declare(strict_types=1);

if (!isset($user, $applications, $statistics)) {
    http_response_code(500);
    exit('Application dashboard data is unavailable.');
}

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$statusLabels = [
    'draft' => 'Draft',
    'submitted' => 'Submitted',
    'under_review' => 'Under Review',
    'incomplete' => 'Incomplete',
    'returned' => 'Returned for Correction',
    'verified' => 'Verified',
    'recommended' => 'Recommended',
    'approved' => 'Approved',
    'rejected' => 'Rejected',
    'allocated' => 'Allocated',
    'disbursed' => 'Disbursed',
];

$statusClasses = [
    'draft' => 'draft',
    'submitted' => 'processing',
    'under_review' => 'processing',
    'incomplete' => 'warning',
    'returned' => 'warning',
    'verified' => 'processing',
    'recommended' => 'processing',
    'approved' => 'success',
    'allocated' => 'success',
    'disbursed' => 'success',
    'rejected' => 'danger',
];

$fullName = $escape($user['full_name']);
$firstName = explode(' ', trim($fullName))[0] ?? 'Student';

$initials = '';
foreach (preg_split('/\s+/', trim($fullName)) as $part) {
    if ($part !== '') {
        $initials .= strtoupper(substr($part, 0, 1));
    }
}
$initials = substr($initials, 0, 2);

$sidebarLabel = 'Student workspace';
$sidebarRole = 'Student';
$sidebarShowAccount = true;
$sidebarItems = [
    ['label' => 'Overview', 'href' => '/dashboard', 'icon' => 'home'],
    ['label' => 'My Applications', 'href' => '/applications', 'icon' => 'applications'],
    ['label' => 'Bursary Programmes', 'href' => '/programmes', 'icon' => 'book'],
    ['label' => 'My Profile', 'href' => '/profile', 'icon' => 'user'],
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Applications | EBursary</title>

    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">

    <style>
        .applications-page {
            max-width: 1250px;
            margin: 0 auto;
        }

        .applications-intro {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
        }

        .applications-intro h2 {
            margin: 0 0 5px;
            color: var(--ebursary-navy);
            font-size: 23px;
        }

        .applications-intro p {
            margin: 0;
            color: var(--ebursary-muted);
        }

        .application-stat-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 28px;
        }

        .application-stat {
            padding: 20px;
            background: white;
            border: 1px solid var(--ebursary-border);
            border-radius: var(--ebursary-radius);
            box-shadow: var(--ebursary-shadow);
        }

        .application-stat span {
            display: block;
            color: var(--ebursary-muted);
            font-size: 12px;
        }

        .application-stat strong {
            display: block;
            margin-top: 7px;
            color: var(--ebursary-navy);
            font-size: 28px;
            font-weight: 800;
        }

        .application-stat .stat-icon {
            display: grid;
            place-items: center;
            width: 39px;
            height: 39px;
            margin-bottom: 13px;
            border-radius: 12px;
            background: var(--ebursary-teal-light);
            color: var(--ebursary-teal);
            font-size: 18px;
        }

        .applications-panel {
            padding: 24px;
            background: white;
            border: 1px solid var(--ebursary-border);
            border-radius: var(--ebursary-radius);
            box-shadow: var(--ebursary-shadow);
        }

        .applications-panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .applications-panel-header h3 {
            margin: 0;
            color: var(--ebursary-navy);
            font-size: 17px;
        }

        .applications-table-wrapper {
            overflow-x: auto;
        }

        .applications-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .applications-table th {
            padding: 13px 12px;
            background: #F8F6FC;
            color: var(--ebursary-muted);
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .applications-table td {
            padding: 17px 12px;
            border-bottom: 1px solid var(--ebursary-border);
            color: var(--ebursary-text);
            font-size: 13px;
        }

        .applications-table tr:last-child td {
            border-bottom: 0;
        }

        .programme-name {
            display: block;
            color: var(--ebursary-navy);
            font-weight: 700;
        }

        .application-reference {
            display: block;
            margin-top: 4px;
            color: var(--ebursary-muted);
            font-size: 11px;
        }

        .status {
            white-space: nowrap;
        }

        .status.draft {
            background: #F0E9FC;
            color: #7138C8;
        }

        .status.processing {
            background: #E8F2FC;
            color: #28669B;
        }

        .application-empty {
            padding: 55px 20px;
            text-align: center;
        }

        .application-empty-icon {
            display: grid;
            place-items: center;
            width: 75px;
            height: 75px;
            margin: 0 auto 18px;
            border-radius: 22px;
            background: var(--ebursary-teal-light);
            color: var(--ebursary-teal);
            font-size: 32px;
        }

        .application-empty h3 {
            margin: 0 0 8px;
            color: var(--ebursary-navy);
            font-size: 19px;
        }

        .application-empty p {
            max-width: 440px;
            margin: 0 auto 20px;
            color: var(--ebursary-muted);
        }

        .application-guidance {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-top: 25px;
        }

        .guidance-card {
            padding: 19px;
            border: 1px solid var(--ebursary-border);
            border-radius: 14px;
            background: white;
        }

        .guidance-card strong {
            display: block;
            margin-bottom: 6px;
            color: var(--ebursary-navy);
        }

        .guidance-card p {
            margin: 0;
            color: var(--ebursary-muted);
            font-size: 12px;
        }

        @media (max-width: 950px) {
            .application-stat-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .application-guidance {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .applications-intro,
            .applications-panel-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .application-stat-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .application-stat {
                padding: 15px;
            }

            .applications-panel {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<div class="dashboard-layout">

    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>

    <!-- MAIN CONTENT -->
    <main class="dashboard-main applications-page">

        <header class="dashboard-topbar">

            <div class="page-heading">
                <h1>My Applications</h1>
                <p>Manage and track your bursary applications.</p>
            </div>

            <div class="topbar-actions">
                <div class="account-avatar">
                    <?= $escape($initials) ?>
                </div>

                <strong><?= $fullName ?></strong>
            </div>

        </header>

        <!-- INTRODUCTION -->
        <section class="applications-intro">

            <div>
                <h2>Hello, <?= $escape($firstName) ?>!</h2>
                <p>Here is an overview of your bursary applications.</p>
            </div>

            <a href="/programmes" class="btn btn-primary">
                + Browse Bursary Programmes
            </a>

        </section>

        <!-- STATISTICS -->
        <section class="application-stat-grid">

            <article class="application-stat">
                <div class="stat-icon">▤</div>
                <span>Total Applications</span>
                <strong><?= $statistics['total'] ?></strong>
            </article>

            <article class="application-stat">
                <div class="stat-icon">✎</div>
                <span>Saved Drafts</span>
                <strong><?= $statistics['drafts'] ?></strong>
            </article>

            <article class="application-stat">
                <div class="stat-icon">◷</div>
                <span>Under Processing</span>
                <strong><?= $statistics['processing'] ?></strong>
            </article>

            <article class="application-stat">
                <div class="stat-icon">✓</div>
                <span>Successful Applications</span>
                <strong><?= $statistics['successful'] ?></strong>
            </article>

        </section>

        <!-- APPLICATION RECORDS -->
        <section class="applications-panel">

            <div class="applications-panel-header">
                <div>
                    <h3>Application Records</h3>
                    <p style="margin:5px 0 0;color:var(--ebursary-muted);font-size:12px;">
                        Your saved and submitted bursary applications.
                    </p>
                </div>

                <span class="status">
                    <?= count($applications) ?> Records
                </span>
            </div>

            <?php if (empty($applications)): ?>

                <div class="application-empty">

                    <div class="application-empty-icon">▤</div>

                    <h3>No Applications Yet</h3>

                    <p>
                        You haven't started a bursary application.
                        Explore available programmes and begin your
                        application when you are ready.
                    </p>

                    <a href="/programmes" class="btn btn-primary">
                        Browse Bursary Programmes
                    </a>

                </div>

            <?php else: ?>

                <div class="applications-table-wrapper">

                    <table class="applications-table">

                        <thead>
                            <tr>
                                <th>Programme</th>
                                <th>Reference</th>
                                <th>Requested Amount</th>
                                <th>Status</th>
                                <th>Date Submitted</th>
                                <th>Tracking</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($applications as $application): ?>

                            <?php
                            $status = $application['status'];
                            $statusLabel = $statusLabels[$status] ?? 'Unknown';
                            $statusClass = $statusClasses[$status] ?? '';
                            ?>

                            <tr>

                                <td>
                                    <span class="programme-name">
                                        <?= $escape($application['programme_name']) ?>
                                    </span>

                                    <span class="application-reference">
                                        <?= $escape($application['period_name']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= $escape($application['application_number']) ?>
                                </td>

                                <td>
                                    <?php if ($application['requested_amount'] !== null): ?>
                                        KSh <?= number_format(
                                            (float) $application['requested_amount'],
                                            2
                                        ) ?>
                                    <?php else: ?>
                                        Not specified
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="status <?= $escape($statusClass) ?>">
                                        <?= $escape($statusLabel) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= $application['submission_date']
                                        ? $escape(date(
                                            'd M Y',
                                            strtotime($application['submission_date'])
                                        ))
                                        : 'Not submitted' ?>
                                </td>
                                <td>
                                    <a href="/applications/show?id=<?= (int) $application['id'] ?>">
                                        View status
                                    </a>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>

        <!-- STUDENT GUIDANCE -->
        <section class="application-guidance">

            <article class="guidance-card">
                <strong>1. Choose a Programme</strong>
                <p>
                    Explore available county and NG-CDF bursary programmes
                    and check their eligibility requirements.
                </p>
            </article>

            <article class="guidance-card">
                <strong>2. Complete Your Application</strong>
                <p>
                    Provide the required personal, educational and
                    financial information.
                </p>
            </article>

            <article class="guidance-card">
                <strong>3. Upload Supporting Documents</strong>
                <p>
                    Attach the documents requested by the selected
                    bursary programme before submission.
                </p>
            </article>

        </section>

    </main>

</div>

</body>
</html>
