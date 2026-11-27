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
        <section class="applications-panel">
            <div class="applications-table-wrapper">
                <table class="applications-table">
                    <thead><tr><th>User</th><th>Email</th><th>Created</th><th>Role and state</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $account): ?>
                        <tr>
                            <td><?= $escape($account['full_name']) ?></td>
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
