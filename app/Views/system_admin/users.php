<?php

declare(strict_types=1);

$sidebarLabel = 'System control';
$sidebarRole = 'System Administrator';
$sidebarShowAccount = true;
$sidebarItems = [
    ['label' => 'Overview', 'href' => '/dashboard', 'icon' => 'home'],
    ['label' => 'User accounts and roles', 'href' => '/system/users', 'icon' => 'users'],
    ['label' => 'Audit logs', 'href' => '/system/audit-logs', 'icon' => 'audit'],
    ['label' => 'System settings', 'href' => '/system/settings', 'icon' => 'settings'],
    ['label' => 'Security activity', 'href' => '/system/security', 'icon' => 'shield'],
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
    <title>User Accounts and Roles | EPay</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>User Accounts and Roles</h1>
                <p>Manage account activation and the existing system role for each user. Passwords are never displayed.</p>
            </div>
        </header>
        <?php if (isset($_GET['updated'])): ?><p class="status success" role="status">Account updated.</p><?php endif; ?>
        <?php if (isset($_GET['created'])): ?><p class="status success" role="status">Account created.</p><?php endif; ?>
        <?php if (!empty($temporaryPassword) && !empty($temporaryAccount)): ?>
            <section class="applications-panel" style="margin-bottom:20px">
                <h2>One-time temporary password</h2>
                <p>Share this password securely with <strong><?= $escape($temporaryAccount) ?></strong>. The recipient will be required to change it at first login. It is shown once.</p>
                <code style="display:block;padding:12px;background:#f7f5fa;border-radius:8px;overflow-wrap:anywhere"><?= $escape($temporaryPassword) ?></code>
            </section>
        <?php endif; ?>
        <section class="applications-panel" style="margin-bottom:20px">
            <form method="GET" action="/system/users" class="inline-form">
                <label for="user-search">Search</label>
                <input id="user-search" type="search" name="q" value="<?= $escape($_GET['q'] ?? '') ?>" maxlength="120" placeholder="Name, email, or username">
                <label for="role-filter">Role</label>
                <select id="role-filter" name="role">
                    <option value="">All roles</option>
                    <?php foreach (['student', 'reviewer', 'administrator', 'system_admin'] as $role): ?>
                        <option value="<?= $escape($role) ?>"<?= ($_GET['role'] ?? '') === $role ? ' selected' : '' ?>><?= $escape(ucwords(str_replace('_', ' ', $role))) ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="status-filter">Status</label>
                <select id="status-filter" name="status">
                    <option value="">All statuses</option>
                    <option value="active"<?= ($_GET['status'] ?? '') === 'active' ? ' selected' : '' ?>>Active</option>
                    <option value="inactive"<?= ($_GET['status'] ?? '') === 'inactive' ? ' selected' : '' ?>>Inactive</option>
                </select>
                <button class="btn btn-primary" type="submit">Apply</button>
            </form>
        </section>
        <?php if (isset($_GET['create'])): ?>
            <section class="applications-panel" style="margin-bottom:20px">
                <h2>Create Reviewer or Administrator Account</h2>
                <form action="/system/users/create" method="POST" class="profile-form">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <div class="form-group"><label for="create-full-name">Full name</label><input id="create-full-name" name="full_name" maxlength="150" required></div>
                    <div class="form-group"><label for="create-email">Email</label><input id="create-email" type="email" name="email" maxlength="190" required></div>
                    <div class="form-group"><label for="create-username">Username</label><input id="create-username" name="username" minlength="3" maxlength="80" pattern="[a-z0-9][a-z0-9._-]{2,79}" required></div>
                    <div class="form-group"><label for="create-role">Role</label><select id="create-role" name="role" required><option value="reviewer">Reviewer</option><option value="administrator">Administrator</option></select></div>
                    <div class="form-group"><label for="create-status">Status</label><select id="create-status" name="is_active"><option value="1">Active</option><option value="0">Inactive</option></select></div>
                    <button class="btn btn-primary" type="submit">Create account</button>
                </form>
            </section>
        <?php endif; ?>
        <section class="applications-panel">
            <div class="applications-table-wrapper">
                <table class="applications-table">
                    <thead><tr><th>User</th><th>Email</th><th>Created</th><th>Role and state</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $account): ?>
                        <tr>
                            <td><a href="/system/users/view?id=<?= (int) $account['id'] ?>"><?= $escape($account['full_name']) ?></a></td>
                            <td><?= $escape($account['email']) ?></td>
                            <td><?= $escape(date('d M Y', strtotime($account['created_at']))) ?></td>
                            <td>
                                <?php if ((int) $account['id'] === (int) $user['id']): ?>
                                    <?= $escape($account['role']) ?> · Active (current account cannot edit itself)
                                <?php else: ?>
                                    <form action="/system/users/update" method="POST" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                        <input type="hidden" name="user_id" value="<?= (int) $account['id'] ?>">
                                        <label class="sr-only" for="role-<?= (int) $account['id'] ?>">Role</label>
                                        <select id="role-<?= (int) $account['id'] ?>" name="role">
                                            <?php foreach (['student', 'reviewer', 'administrator', 'system_admin'] as $role): ?>
                                                <option value="<?= $escape($role) ?>"<?= $role === $account['role'] ? ' selected' : '' ?>><?= $escape(ucwords(str_replace('_', ' ', $role))) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <label class="sr-only" for="active-<?= (int) $account['id'] ?>">Account status</label>
                                        <select id="active-<?= (int) $account['id'] ?>" name="is_active">
                                            <option value="1"<?= (bool) $account['is_active'] ? ' selected' : '' ?>>Active</option>
                                            <option value="0"<?= !(bool) $account['is_active'] ? ' selected' : '' ?>>Inactive</option>
                                        </select>
                                        <button class="btn btn-primary" type="submit">Save</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
</body>
</html>
