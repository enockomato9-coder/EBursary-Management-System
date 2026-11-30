<?php

declare(strict_types=1);

$sidebarLabel = $sidebarLabel ?? 'Workspace';
$sidebarRole = $sidebarRole ?? 'EPay User';
$sidebarName = trim((string) ($user['full_name'] ?? 'EPay User'));
$sidebarEmail = (string) ($user['email'] ?? '');
$sidebarRoleKey = (string) ($user['role'] ?? '');

if ($sidebarRoleKey === '') {
    $sidebarRoleKey = match ($sidebarRole) {
        'Student' => 'student',
        'Application Reviewer' => 'reviewer',
        'Administrator' => 'administrator',
        'System Administrator' => 'system_admin',
        default => '',
    };
}

$sidebarInitials = '';

foreach (preg_split('/\s+/', $sidebarName) ?: [] as $part) {
    if ($part !== '') {
        $sidebarInitials .= strtoupper(substr($part, 0, 1));
    }
}

$sidebarInitials = substr($sidebarInitials, 0, 2);

$sidebarEscape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$sidebarIcons = [
    'home' => '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
    'applications' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
    'document' => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
    'book' => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 1 4 16.5z"/><path d="M4 16.5A2.5 2.5 0 0 1 6.5 14H20"/>',
    'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>',
    'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
    'review' => '<path d="M4 4h16v16H4z"/><path d="M8 9h8M8 13h8M8 17h5"/>',
    'history' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2M3 4v5h5"/>',
    'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
    'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    'shield' => '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="m9 12 2 2 4-4"/>',
    'settings' => '<circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.6a8 8 0 0 1-1.7 1l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.7-1l-1.7.6-1.4-2.4 1.4-1.1a7 7 0 0 1 0-2l-1.4-1.1 1.4-2.4 1.7.6a8 8 0 0 1 1.7-1l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.7 1l1.7-.6 1.4 2.4-1.4 1.1a7 7 0 0 1 0 2z"/>',
    'reports' => '<path d="M4 19V5M4 19h17"/><path d="M8 15v-4M13 15V7M18 15V9"/>',
    'allocation' => '<path d="M12 2 3 7l9 5 9-5-9-5z"/><path d="m3 12 9 5 9-5M3 17l9 5 9-5"/>',
    'audit' => '<path d="M8 3h8l4 4v14H4V3z"/><path d="M8 11h8M8 15h8M8 7h3"/>',
    'logout' => '<path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>',
    'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
    'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
    'support' => '<circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01"/>',
    'key' => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M16 7l2 2M19 4l2 2"/>',
    'shield' => '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="m9 12 2 2 4-4"/>',
];

$sidebarNavigation = [
    'student' => [
        ['label' => 'Overview', 'href' => '/dashboard', 'icon' => 'home'],
        ['label' => 'Find Bursaries', 'href' => '/programmes', 'icon' => 'search'],
        ['label' => 'My Applications', 'href' => '/applications', 'icon' => 'applications'],
        ['label' => 'Eligibility Checker', 'href' => '/eligibility', 'icon' => 'shield'],
        ['label' => 'My Documents', 'href' => '/applications', 'icon' => 'document'],
        ['label' => 'Application Deadlines', 'href' => '/deadlines', 'icon' => 'calendar'],
        ['label' => 'Application History', 'href' => '/applications?history=1', 'active_query' => 'history=1', 'icon' => 'history'],
        ['label' => 'Messages', 'href' => '/messages', 'icon' => 'support'],
        ['label' => 'Notifications', 'href' => '/notifications', 'icon' => 'bell'],
        ['label' => 'Complaints & Appeals', 'href' => '/cases', 'icon' => 'support'],
        ['label' => 'Help & Support', 'href' => '/messages?type=support', 'active_query' => 'type=support', 'icon' => 'info'],
        ['label' => 'My Profile', 'href' => '/profile', 'icon' => 'user'],
        ['label' => 'Account Settings', 'href' => '/account/password/change', 'icon' => 'settings'],
    ],
    'reviewer' => [
        ['label' => 'Overview', 'href' => '/dashboard', 'icon' => 'home'],
        ['label' => 'Assigned Applications', 'href' => '/review/assigned', 'icon' => 'applications'],
        ['label' => 'Pending Reviews', 'href' => '/review/pending', 'icon' => 'calendar'],
        ['label' => 'In Progress', 'href' => '/review/in-progress', 'icon' => 'review'],
        ['label' => 'Completed Reviews', 'href' => '/review/completed', 'icon' => 'check'],
        ['label' => 'Review History', 'href' => '/review/history', 'icon' => 'history'],
        ['label' => 'Messages', 'href' => '/messages', 'icon' => 'support'],
        ['label' => 'Notifications', 'href' => '/notifications', 'icon' => 'bell'],
        ['label' => 'Review Guidelines', 'href' => '/review/assigned', 'icon' => 'info'],
        ['label' => 'My Profile', 'href' => '/account/profile', 'icon' => 'user'],
        ['label' => 'Account Settings', 'href' => '/account/password/change', 'icon' => 'settings'],
    ],
    'administrator' => [
        ['label' => 'Overview', 'href' => '/dashboard', 'icon' => 'home'],
        ['label' => 'Bursary Programmes', 'href' => '/admin/programmes', 'icon' => 'book'],
        ['label' => 'Application Periods', 'href' => '/admin/programmes', 'icon' => 'calendar'],
        ['label' => 'All Applications', 'href' => '/admin/applications', 'icon' => 'applications'],
        ['label' => 'Application Reviews', 'href' => '/admin/applications', 'icon' => 'review'],
        ['label' => 'Reviewer Assignments', 'href' => '/admin/reviewers', 'icon' => 'users'],
        ['label' => 'Allocations', 'href' => '/admin/allocations', 'icon' => 'allocation'],
        ['label' => 'Reports & Analytics', 'href' => '/admin/reports', 'icon' => 'reports'],
        ['label' => 'Messages', 'href' => '/messages', 'icon' => 'support'],
        ['label' => 'Complaints & Appeals', 'href' => '/admin/cases', 'icon' => 'info'],
        ['label' => 'Notifications', 'href' => '/notifications', 'icon' => 'bell'],
        ['label' => 'My Profile', 'href' => '/account/profile', 'icon' => 'user'],
        ['label' => 'Account Settings', 'href' => '/account/password/change', 'icon' => 'settings'],
    ],
    'system_admin' => [
        ['label' => 'Overview', 'href' => '/dashboard', 'icon' => 'home'],
        ['label' => 'User Management', 'group' => true],
        ['label' => 'All Users', 'href' => '/system/users', 'icon' => 'users'],
        ['label' => 'Students', 'href' => '/system/users?role=student', 'active_query' => 'role=student', 'icon' => 'user'],
        ['label' => 'Administrators', 'href' => '/system/users?role=administrator', 'active_query' => 'role=administrator', 'icon' => 'shield'],
        ['label' => 'Reviewers', 'href' => '/system/users?role=reviewer', 'active_query' => 'role=reviewer', 'icon' => 'review'],
        ['label' => 'Create Account', 'href' => '/system/users?create=1', 'active_query' => 'create=1', 'icon' => 'user'],
        ['label' => 'Roles & Permissions', 'href' => '/system/roles', 'icon' => 'shield'],
        ['label' => 'Programme Configuration', 'href' => '/admin/programmes', 'icon' => 'settings'],
        ['label' => 'Reviewer Assignments', 'href' => '/admin/reviewers', 'icon' => 'users'],
        ['label' => 'Application Oversight', 'href' => '/system/application-oversight', 'icon' => 'applications'],
        ['label' => 'Complaints & Appeals', 'href' => '/system/cases', 'icon' => 'info'],
        ['label' => 'Audit Logs', 'href' => '/system/audit-logs', 'icon' => 'audit'],
        ['label' => 'Messages', 'href' => '/messages', 'icon' => 'support'],
        ['label' => 'Notifications', 'href' => '/notifications', 'icon' => 'bell'],
        ['label' => 'Announcements', 'href' => '/system/announcements', 'icon' => 'info'],
        ['label' => 'System Settings', 'href' => '/system/settings', 'icon' => 'settings'],
        ['label' => 'Security Centre', 'href' => '/system/security', 'icon' => 'shield'],
        ['label' => 'My Profile', 'href' => '/account/profile', 'icon' => 'user'],
        ['label' => 'Change Password', 'href' => '/account/password/change', 'icon' => 'key'],
    ],
];

$sidebarItems = $sidebarNavigation[$sidebarRoleKey] ?? [];
$sidebarCurrentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$sidebarCurrentQuery = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_QUERY) ?? '';
?>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<button
    type="button"
    class="sidebar-menu-button"
    id="sidebarMenuButton"
    aria-label="Open navigation menu"
    aria-controls="dashboardSidebar"
    aria-expanded="false"
    title="Open navigation menu"
>
    <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M4 6h16M4 12h16M4 18h16"/>
    </svg>
</button>

<aside
    class="dashboard-sidebar"
    id="dashboardSidebar"
    aria-label="<?= $sidebarEscape($sidebarLabel) ?>"
>

    <div class="sidebar-brand-row">

        <a href="/dashboard" class="brand" aria-label="EPay Dashboard">

            <img
                class="brand-logo"
                src="/assets/images/EPay%20logo.png"
                alt="EPay Bursary Management"
            >

        </a>

        <button
            type="button"
            class="sidebar-toggle"
            id="sidebarToggle"
            aria-label="Collapse sidebar"
            aria-controls="dashboardSidebar"
            aria-expanded="true"
            title="Collapse sidebar"
        >
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="m15 18-6-6 6-6"/>
            </svg>
        </button>

    </div>

    <p class="sidebar-label">
        <?= $sidebarEscape($sidebarLabel) ?>
    </p>

    <nav class="sidebar-nav" aria-label="Main navigation">

        <?php foreach ($sidebarItems as $item): ?>

            <?php
            $href = (string) ($item['href'] ?? '#');
            $iconName = (string) ($item['icon'] ?? 'info');
            $label = (string) ($item['label'] ?? 'Navigation');
            $itemPath = parse_url($href, PHP_URL_PATH);
            $activeQuery = (string) ($item['active_query'] ?? '');
            $isActive = isset($item['href']) &&
                $sidebarCurrentPath === $itemPath &&
                ($activeQuery === '' ? $sidebarCurrentQuery === '' : $sidebarCurrentQuery === $activeQuery);
            ?>

            <?php if (!empty($item['group'])): ?>
                <p class="sidebar-group-label"><?= $sidebarEscape($label) ?></p>
            <?php elseif (!empty($item['disabled'])): ?>
                <span
                    class="sidebar-link sidebar-link-disabled"
                    data-tooltip="<?= $sidebarEscape($label . ' — unavailable') ?>"
                    aria-disabled="true"
                    title="<?= $sidebarEscape($label . ' is not available yet') ?>"
                >
                    <span class="sidebar-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <?= $sidebarIcons[$iconName] ?? $sidebarIcons['info'] ?>
                        </svg>
                    </span>
                    <span class="sidebar-link-text"><?= $sidebarEscape($label) ?></span>
                </span>
            <?php else: ?>
                <a
                    href="<?= $sidebarEscape($href) ?>"
                    class="sidebar-link<?= $isActive ? ' active' : '' ?>"
                    data-tooltip="<?= $sidebarEscape($label) ?>"
                    <?= $isActive ? 'aria-current="page"' : '' ?>
                    title="<?= $sidebarEscape($label) ?>"
                >

                    <span class="sidebar-icon">
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <?= $sidebarIcons[$iconName] ?? $sidebarIcons['info'] ?>
                        </svg>
                    </span>

                    <span class="sidebar-link-text">
                        <?= $sidebarEscape($label) ?>
                    </span>

                </a>
            <?php endif; ?>

        <?php endforeach; ?>

    </nav>

    <div class="sidebar-bottom">
        <form action="/logout" method="POST" class="sidebar-logout-form">
            <input type="hidden" name="csrf_token" value="<?= $sidebarEscape($_SESSION['csrf_token'] ?? '') ?>">
            <button type="submit" class="sidebar-link" data-tooltip="Sign Out" aria-label="Sign Out">
                <span class="sidebar-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <?= $sidebarIcons['logout'] ?>
                    </svg>
                </span>
                <span class="sidebar-link-text">Sign Out</span>
            </button>
        </form>
    </div>

</aside>

<?php if ($sidebarRoleKey !== 'student' || $sidebarCurrentPath !== '/dashboard'): ?>
<div class="dashboard-account" id="dashboardAccount">
    <button
        type="button"
        class="dashboard-account-trigger"
        id="dashboardAccountTrigger"
        aria-expanded="false"
        aria-controls="dashboardAccountMenu"
        aria-label="Open account menu for <?= $sidebarEscape($sidebarName) ?>"
    >
        <span class="dashboard-account-avatar"><?= $sidebarEscape($sidebarInitials) ?></span>
        <span class="dashboard-account-name"><?= $sidebarEscape($sidebarName) ?></span>
        <span class="dashboard-account-chevron" aria-hidden="true">⌄</span>
    </button>
    <div class="dashboard-account-menu" id="dashboardAccountMenu" hidden>
        <div class="dashboard-account-menu-header">
            <strong><?= $sidebarEscape($sidebarName) ?></strong>
            <?php if ($sidebarEmail !== ''): ?><small><?= $sidebarEscape($sidebarEmail) ?></small><?php endif; ?>
            <small><?= $sidebarEscape($sidebarRole) ?></small>
        </div>
        <a href="/account/profile" class="dashboard-account-menu-item">My Profile</a>
        <a href="/account/password/change" class="dashboard-account-menu-item">Account Settings / Change Password</a>
        <form action="/logout" method="POST">
            <input type="hidden" name="csrf_token" value="<?= $sidebarEscape($_SESSION['csrf_token'] ?? '') ?>">
            <button type="submit" class="dashboard-account-menu-item logout-item">Sign Out</button>
        </form>
    </div>
</div>
<?php endif; ?>
