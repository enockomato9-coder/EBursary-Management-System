<?php
declare(strict_types=1);

if (!isset($user) || !is_array($user)) {
    http_response_code(403);
    exit('Access denied.');
}

/*
|--------------------------------------------------------------------------
| Student information
|--------------------------------------------------------------------------
*/

$fullName = trim((string) ($user['full_name'] ?? 'Student'));
$nameParts = preg_split('/\s+/', $fullName) ?: ['Student'];

$firstName = htmlspecialchars(
    $nameParts[0] ?? 'Student',
    ENT_QUOTES,
    'UTF-8'
);

$studentName = htmlspecialchars(
    $fullName,
    ENT_QUOTES,
    'UTF-8'
);

$initials = '';

foreach ($nameParts as $part) {
    if ($part !== '') {
        $initials .= strtoupper(substr($part, 0, 1));
    }
}

$initials = htmlspecialchars(
    substr($initials, 0, 2),
    ENT_QUOTES,
    'UTF-8'
);

$csrfToken = htmlspecialchars(
    (string) ($_SESSION['csrf_token'] ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

/*
|--------------------------------------------------------------------------
| Shared sidebar configuration
|--------------------------------------------------------------------------
*/

$sidebarLabel = 'Student workspace';
$sidebarRole = 'Student';
$sidebarShowAccount = false;

$sidebarItems = [
    [
        'label' => 'Overview',
        'href' => '/dashboard',
        'icon' => 'home',
    ],
    [
        'label' => 'My Applications',
        'href' => '/applications',
        'icon' => 'applications',
    ],
    [
        'label' => 'Find Bursaries',
        'href' => '/programmes',
        'icon' => 'book',
    ],
    [
        'label' => 'My Profile',
        'href' => '/profile',
        'icon' => 'user',
    ],
];

/*
|--------------------------------------------------------------------------
| Application data
|--------------------------------------------------------------------------
*/

$applicationStats = $applicationStats ?? [
    'total' => 0,
    'pending' => 0,
    'approved' => 0,
    'rejected' => 0,
];

$recentApplications = $recentApplications ?? [];

$statusLabels = [
    'draft' => 'Draft',
    'submitted' => 'Submitted',
    'under_review' => 'Under Review',
    'incomplete' => 'Incomplete',
    'returned' => 'Returned',
    'verified' => 'Verified',
    'recommended' => 'Recommended',
    'approved' => 'Approved',
    'rejected' => 'Rejected',
    'allocated' => 'Allocated',
    'disbursed' => 'Disbursed',
];

$statusClasses = [
    'draft' => '',
    'submitted' => 'warning',
    'under_review' => 'warning',
    'incomplete' => 'danger',
    'returned' => 'warning',
    'verified' => 'success',
    'recommended' => 'success',
    'approved' => 'success',
    'rejected' => 'danger',
    'allocated' => 'success',
    'disbursed' => 'success',
];

/*
|--------------------------------------------------------------------------
| Reusable SVG icon library for dashboard content
|--------------------------------------------------------------------------
*/

$icon = static function (string $name): string {

    $icons = [

        'home' => '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',

        'applications' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',

        'book' => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 1 4 16.5z"/><path d="M4 16.5A2.5 2.5 0 0 1 6.5 14H20M8 7h8M8 10h6"/>',

        'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>',

        'user' => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>',

        'settings' => '<circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.6a8 8 0 0 1-1.7 1l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.7-1l-1.7.6-1.4-2.4 1.4-1.1a7 7 0 0 1 0-2l-1.4-1.1 1.4-2.4 1.7.6a8 8 0 0 1 1.7-1l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.7 1l1.7-.6 1.4 2.4-1.4 1.1a7 7 0 0 1 0 2z"/>',

        'logout' => '<path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>',

        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',

        'document' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',

        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',

        'check' => '<path d="m5 12 4 4L19 6"/>',

        'shield' => '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="m9 12 2 2 4-4"/>',

        'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',

        'graduation' => '<path d="m2 10 10-5 10 5-10 5z"/><path d="M6 12v5c4 3 8 3 12 0v-5M22 10v6"/>',

        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',

        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',

        'chevron' => '<path d="m6 9 6 6 6-6"/>',
    ];

    $svg = $icons[$name] ?? $icons['info'];

    return '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $svg . '</svg>';
};

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#3B176D">

    <meta
        name="description"
        content="EBursary Student Dashboard - Manage your bursary applications and educational funding information."
    >

    <title>Student Dashboard | EBursary</title>

    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">

    <style>

        .sidebar-icon,
        .card-icon,
        .feature-icon,
        .account-menu-item svg,
        .journey-icon,
        .notice-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .sidebar-icon svg {
            width: 19px;
            height: 19px;
        }

        .card-icon svg,
        .feature-icon svg {
            width: 23px;
            height: 23px;
        }

        .student-topbar {
            position: relative;
        }

        .account-trigger {
            min-height: 52px;
        }

        .account-menu-item svg {
            width: 18px;
            height: 18px;
        }

        .welcome-banner {
            min-height: 175px;
            display: flex;
            align-items: center;
        }

        .welcome-content {
            position: relative;
            z-index: 2;
        }

        .welcome-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 12px;
            color: #e5ad4b;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.6px;
            text-transform: uppercase;
        }

        .welcome-banner h2 {
            font-size: clamp(23px, 3vw, 30px);
        }

        .welcome-banner p {
            max-width: 620px;
        }

        .welcome-date {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 17px;
            color: #d9e7ef;
            font-size: 12px;
        }

        .student-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        .student-card {
            position: relative;
            overflow: hidden;
        }

        .student-card .card-icon {
            width: 49px;
            height: 49px;
        }

        .student-card .card-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 20px;
            color: var(--ebursary-teal);
            font-weight: 750;
            font-size: 13px;
        }

        .student-card .card-link:hover {
            gap: 13px;
        }

        .student-card .card-link svg {
            width: 17px;
            height: 17px;
        }

        .dashboard-two-column {
            display: grid;
            grid-template-columns: minmax(0, 1.5fr) minmax(260px, 1fr);
            gap: 18px;
        }

        .journey-list {
            display: grid;
            gap: 0;
        }

        .journey-item {
            display: flex;
            gap: 15px;
            padding: 14px 0;
            border-bottom: 1px solid var(--ebursary-border);
        }

        .journey-item:last-child {
            border-bottom: 0;
        }

        .journey-icon {
            flex-shrink: 0;
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: var(--ebursary-teal-light);
            color: var(--ebursary-teal);
        }

        .journey-icon svg {
            width: 19px;
            height: 19px;
        }

        .journey-item h4 {
            margin: 0 0 3px;
            color: var(--ebursary-navy);
            font-size: 13px;
        }

        .journey-item p {
            margin: 0;
            color: var(--ebursary-muted);
            font-size: 12px;
        }

        .notice-box {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            padding: 15px;
            border: 1px solid #f0dfb9;
            border-radius: 13px;
            background: #fff9ed;
        }

        .notice-icon {
            flex-shrink: 0;
            color: #a66d12;
        }

        .notice-icon svg {
            width: 21px;
            height: 21px;
        }

        .notice-box h4 {
            margin: 0 0 5px;
            color: #76500d;
            font-size: 13px;
        }

        .notice-box p {
            margin: 0;
            color: #806b45;
            font-size: 12px;
        }

        .feature-list {
            display: grid;
            gap: 14px;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .feature-icon {
            width: 39px;
            height: 39px;
            flex-shrink: 0;
            border-radius: 11px;
            background: var(--ebursary-teal-light);
            color: var(--ebursary-teal);
        }

        .feature-item strong {
            display: block;
            color: var(--ebursary-navy);
            font-size: 13px;
        }

        .feature-item small {
            display: block;
            color: var(--ebursary-muted);
            font-size: 11px;
        }

        .student-footer {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 45px;
            padding: 20px 0;
            border-top: 1px solid var(--ebursary-border);
            color: var(--ebursary-muted);
            font-size: 12px;
        }

        .student-footer strong {
            color: var(--ebursary-navy);
        }

        @media (max-width: 1050px) {

            .student-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .dashboard-two-column {
                grid-template-columns: 1fr;
            }

        }

        @media (max-width: 600px) {

            .student-grid {
                grid-template-columns: 1fr;
            }

            .welcome-banner {
                padding: 23px 20px;
            }

            .account-name {
                display: none;
            }

            .student-footer {
                flex-direction: column;
            }

        }

    </style>

</head>

<body>

<div class="dashboard-layout">

    <!-- SHARED STUDENT SIDEBAR -->

    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>


    <!-- MAIN DASHBOARD -->

    <main class="dashboard-main">

        <!-- TOP BAR -->

        <header class="dashboard-topbar student-topbar">

            <div class="page-heading">

                <h1>Student Dashboard</h1>

                <p>
                    Your personal space for bursary applications and
                    educational funding.
                </p>

            </div>

            <!-- ACCOUNT DROPDOWN -->

            <div class="topbar-actions">

                <div class="account-dropdown" id="accountDropdown">

                    <button
                        type="button"
                        class="account-trigger"
                        id="accountTrigger"
                        aria-expanded="false"
                        aria-controls="accountMenu"
                        aria-label="Open account menu"
                    >

                        <span class="account-avatar">
                            <?= $initials ?>
                        </span>

                        <span class="account-name">
                            <?= $studentName ?>
                        </span>

                        <span class="account-chevron">
                            <?= $icon('chevron') ?>
                        </span>

                    </button>

                    <div class="account-menu" id="accountMenu" hidden>

                        <div class="account-menu-header">

                            <strong><?= $studentName ?></strong>

                            <small>Student Account</small>

                        </div>

                        <a href="/profile" class="account-menu-item">
                            <?= $icon('user') ?>
                            My Profile
                        </a>

                        <a href="/settings" class="account-menu-item">
                            <?= $icon('settings') ?>
                            Settings
                        </a>

                        <div class="account-menu-divider"></div>

                        <form action="/logout" method="POST">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= $csrfToken ?>"
                            >

                            <button
                                type="submit"
                                class="account-menu-item logout-item"
                            >
                                <?= $icon('logout') ?>
                                Sign Out
                            </button>

                        </form>

                    </div>

                </div>

            </div>

        </header>


        <!-- WELCOME BANNER -->

        <section class="welcome-banner">

            <div class="welcome-content">

                <span class="welcome-eyebrow">
                    <?= $icon('graduation') ?>
                    YOUR EDUCATION JOURNEY
                </span>

                <h2>
                    Welcome back, <?= $firstName ?>!
                </h2>

                <p>
                    Take control of your bursary journey. Discover
                    available funding opportunities, manage your
                    applications and stay informed about their progress.
                </p>

                <div class="welcome-date">
                    <?= $icon('shield') ?>
                    Your EBursary student workspace
                </div>

            </div>

        </section>


        <!-- APPLICATION STATISTICS -->

        <section class="dashboard-section">

            <div class="section-heading">

                <h2>Application Overview</h2>

                <span class="status">Live Account Data</span>

            </div>

            <div class="student-grid">

                <article class="dashboard-card">

                    <div class="card-icon">
                        <?= $icon('applications') ?>
                    </div>

                    <p>Total Applications</p>

                    <h2>
                        <?= number_format((int) $applicationStats['total']) ?>
                    </h2>

                    <small>Applications recorded in your account</small>

                </article>

                <article class="dashboard-card">

                    <div class="card-icon">
                        <?= $icon('clock') ?>
                    </div>

                    <p>Awaiting Completion or Review</p>

                    <h2>
                        <?= number_format((int) $applicationStats['pending']) ?>
                    </h2>

                    <small>Applications not yet finally decided</small>

                </article>

                <article class="dashboard-card">

                    <div class="card-icon">
                        <?= $icon('check') ?>
                    </div>

                    <p>Approved / Allocated</p>

                    <h2>
                        <?= number_format((int) $applicationStats['approved']) ?>
                    </h2>

                    <small>
                        Including recorded allocations and disbursements
                    </small>

                </article>

            </div>

        </section>


        <!-- QUICK ACCESS -->

        <section class="dashboard-section">

            <div class="section-heading">

                <h2>Quick Access</h2>

                <span class="status">
                    Student Services
                </span>

            </div>

            <div class="student-grid">

                <article class="dashboard-card student-card">

                    <div class="card-icon">
                        <?= $icon('applications') ?>
                    </div>

                    <h3>My Applications</h3>

                    <p>
                        View your bursary applications, check their
                        status and follow their progress.
                    </p>

                    <a href="/applications" class="card-link">
                        View Applications
                        <?= $icon('arrow') ?>
                    </a>

                </article>

                <article class="dashboard-card student-card">

                    <div class="card-icon">
                        <?= $icon('book') ?>
                    </div>

                    <h3>Find Bursaries</h3>

                    <p>
                        Explore County Government and NG-CDF bursary
                        opportunities and their requirements.
                    </p>

                    <a href="/programmes" class="card-link">
                        Explore Programmes
                        <?= $icon('arrow') ?>
                    </a>

                </article>

                <article class="dashboard-card student-card">

                    <div class="card-icon">
                        <?= $icon('user') ?>
                    </div>

                    <h3>My Profile</h3>

                    <p>
                        Review your account and educational details
                        used during the application process.
                    </p>

                    <a href="/profile" class="card-link">
                        View Profile
                        <?= $icon('arrow') ?>
                    </a>

                </article>

            </div>

        </section>


        <!-- RECENT APPLICATIONS -->

        <section class="dashboard-section">

            <div class="section-heading">

                <h2>Recent Applications</h2>

                <a href="/applications" class="card-link">
                    View All
                    <?= $icon('arrow') ?>
                </a>

            </div>

            <div class="dashboard-card">

                <?php if (empty($recentApplications)): ?>

                    <div class="empty-state">

                        <div class="empty-state-icon">
                            <?= $icon('applications') ?>
                        </div>

                        <h3>No applications yet</h3>

                        <p>
                            Your bursary applications will appear here
                            after you submit your first application.
                        </p>

                        <a
                            href="/programmes"
                            class="btn btn-primary"
                            style="margin-top: 18px;"
                        >
                            Explore Bursary Programmes
                        </a>

                    </div>

                <?php else: ?>

                    <div class="applications-list">

                        <?php foreach ($recentApplications as $application): ?>

                            <?php

                            $status = (string) $application['status'];

                            $statusLabel = $statusLabels[$status]
                                ?? ucfirst(str_replace('_', ' ', $status));

                            $statusClass = $statusClasses[$status] ?? '';

                            $programmeName = htmlspecialchars(
                                (string) $application['programme_name'],
                                ENT_QUOTES,
                                'UTF-8'
                            );

                            $applicationNumber = htmlspecialchars(
                                (string) $application['application_number'],
                                ENT_QUOTES,
                                'UTF-8'
                            );

                            $periodName = htmlspecialchars(
                                (string) $application['period_name'],
                                ENT_QUOTES,
                                'UTF-8'
                            );

                            ?>

                            <div class="application-row">

                                <div class="application-details">

                                    <div class="application-icon">
                                        <?= $icon('document') ?>
                                    </div>

                                    <div>

                                        <h4><?= $programmeName ?></h4>

                                        <p>
                                            <?= $applicationNumber ?>
                                            · <?= $periodName ?>
                                        </p>

                                    </div>

                                </div>

                                <div class="application-status">

                                    <span class="status <?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
                                    </span>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>

        </section>


        <!-- APPLICATION JOURNEY AND STUDENT GUIDANCE -->

        <section class="dashboard-section">

            <div class="section-heading">

                <h2>Your Bursary Journey</h2>

            </div>

            <div class="dashboard-two-column">

                <!-- APPLICATION PROCESS -->

                <article class="dashboard-card">

                    <h3>Application Process</h3>

                    <p style="margin-bottom: 13px;">
                        Understand the typical stages of a bursary
                        application.
                    </p>

                    <div class="journey-list">

                        <div class="journey-item">

                            <div class="journey-icon">
                                <?= $icon('book') ?>
                            </div>

                            <div>

                                <h4>01. Discover Opportunities</h4>

                                <p>
                                    Explore bursary programmes available
                                    within your eligible area.
                                </p>

                            </div>

                        </div>

                        <div class="journey-item">

                            <div class="journey-icon">
                                <?= $icon('document') ?>
                            </div>

                            <div>

                                <h4>02. Prepare Your Application</h4>

                                <p>
                                    Review programme requirements and
                                    prepare the requested documents.
                                </p>

                            </div>

                        </div>

                        <div class="journey-item">

                            <div class="journey-icon">
                                <?= $icon('applications') ?>
                            </div>

                            <div>

                                <h4>03. Submit Your Application</h4>

                                <p>
                                    Complete the application form and
                                    submit it before the deadline.
                                </p>

                            </div>

                        </div>

                        <div class="journey-item">

                            <div class="journey-icon">
                                <?= $icon('clock') ?>
                            </div>

                            <div>

                                <h4>04. Application Review</h4>

                                <p>
                                    Your application may undergo
                                    verification and assessment.
                                </p>

                            </div>

                        </div>

                        <div class="journey-item">

                            <div class="journey-icon">
                                <?= $icon('check') ?>
                            </div>

                            <div>

                                <h4>05. Decision and Allocation</h4>

                                <p>
                                    Follow the official decision and
                                    any allocation information recorded
                                    for your application.
                                </p>

                            </div>

                        </div>

                    </div>

                </article>


                <!-- STUDENT GUIDANCE -->

                <article class="dashboard-card">

                    <h3>Student Guidance</h3>

                    <p style="margin-bottom: 20px;">
                        A few important things to remember.
                    </p>

                    <div class="feature-list">

                        <div class="feature-item">

                            <div class="feature-icon">
                                <?= $icon('calendar') ?>
                            </div>

                            <div>

                                <strong>Check Deadlines</strong>

                                <small>
                                    Always confirm programme closing dates.
                                </small>

                            </div>

                        </div>

                        <div class="feature-item">

                            <div class="feature-icon">
                                <?= $icon('document') ?>
                            </div>

                            <div>

                                <strong>Prepare Documents</strong>

                                <small>
                                    Use the documents required by each
                                    programme.
                                </small>

                            </div>

                        </div>

                        <div class="feature-item">

                            <div class="feature-icon">
                                <?= $icon('bell') ?>
                            </div>

                            <div>

                                <strong>Check Notifications</strong>

                                <small>
                                    Watch for application updates and
                                    requests for additional information.
                                </small>

                            </div>

                        </div>

                        <div class="feature-item">

                            <div class="feature-icon">
                                <?= $icon('shield') ?>
                            </div>

                            <div>

                                <strong>Protect Your Account</strong>

                                <small>
                                    Keep your login credentials private.
                                </small>

                            </div>

                        </div>

                    </div>

                </article>

            </div>

        </section>


        <!-- PROGRAMME CATEGORIES -->

        <section class="dashboard-section">

            <div class="section-heading">

                <h2>Funding Programme Categories</h2>

            </div>

            <div class="student-grid">

                <article class="dashboard-card student-card">

                    <div class="card-icon">
                        <?= $icon('graduation') ?>
                    </div>

                    <h3>County Bursaries</h3>

                    <p>
                        Educational support programmes administered
                        through County Government bursary initiatives.
                    </p>

                    <a href="/programmes" class="card-link">
                        Explore Opportunities
                        <?= $icon('arrow') ?>
                    </a>

                </article>

                <article class="dashboard-card student-card">

                    <div class="card-icon">
                        <?= $icon('applications') ?>
                    </div>

                    <h3>NG-CDF Bursaries</h3>

                    <p>
                        Constituency-level bursary programmes supporting
                        eligible students through NG-CDF initiatives.
                    </p>

                    <a href="/programmes" class="card-link">
                        Explore Opportunities
                        <?= $icon('arrow') ?>
                    </a>

                </article>

                <article class="dashboard-card student-card">

                    <div class="card-icon">
                        <?= $icon('info') ?>
                    </div>

                    <h3>Application Information</h3>

                    <p>
                        Review eligibility requirements, application
                        periods and supporting-document requirements.
                    </p>

                    <a href="/programmes" class="card-link">
                        View Information
                        <?= $icon('arrow') ?>
                    </a>

                </article>

            </div>

        </section>


        <!-- IMPORTANT NOTICE -->

        <section class="dashboard-section">

            <div class="notice-box">

                <div class="notice-icon">
                    <?= $icon('info') ?>
                </div>

                <div>

                    <h4>Important Student Notice</h4>

                    <p>
                        Submitting an application does not guarantee
                        bursary approval or allocation. Each programme
                        follows its applicable eligibility requirements,
                        review process and available funding.
                    </p>

                </div>

            </div>

        </section>


        <!-- FOOTER -->

        <footer class="student-footer">

            <span>
                <strong>EBursary Management System</strong>
                · Student Workspace
            </span>

            <span>
                Electronic Bursary Application and Management Platform
            </span>

        </footer>

    </main>

</div>


<!-- STUDENT ACCOUNT DROPDOWN -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    const trigger = document.getElementById('accountTrigger');
    const menu = document.getElementById('accountMenu');
    const dropdown = document.getElementById('accountDropdown');

    if (!trigger || !menu || !dropdown) {
        return;
    }

    trigger.addEventListener('click', function (event) {

        event.preventDefault();
        event.stopPropagation();

        const isOpen =
            trigger.getAttribute('aria-expanded') === 'true';

        menu.hidden = isOpen;

        trigger.setAttribute(
            'aria-expanded',
            String(!isOpen)
        );

    });

    menu.addEventListener('click', function (event) {
        event.stopPropagation();
    });

    document.addEventListener('click', function () {

        menu.hidden = true;

        trigger.setAttribute('aria-expanded', 'false');

    });

    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {

            menu.hidden = true;

            trigger.setAttribute('aria-expanded', 'false');

            trigger.focus();

        }

    });

});

</script>

</body>
</html>
