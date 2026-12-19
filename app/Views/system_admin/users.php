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

$currentUserId = (int) ($user['id'] ?? 0);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Accounts and Roles | EBursary</title>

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
                <p>
                    Manage user accounts, account activation and system roles.
                    Passwords are never displayed.
                </p>
            </div>
        </header>

        <?php if (isset($_GET['updated'])): ?>
            <p class="status success" role="status">
                Account updated successfully.
            </p>
        <?php endif; ?>

        <?php if (isset($_GET['created'])): ?>
            <p class="status success" role="status">
                Account created successfully.
            </p>
        <?php endif; ?>

        <?php if (isset($_GET['deleted'])): ?>
            <p class="status success" role="status">
                Account deleted successfully. Historical records have been preserved.
            </p>
        <?php endif; ?>

        <?php if (!empty($temporaryPassword) && !empty($temporaryAccount)): ?>

            <section class="applications-panel" style="margin-bottom:20px">

                <h2>One-time temporary password</h2>

                <p>
                    Share this password securely with
                    <strong><?= $escape($temporaryAccount) ?></strong>.
                    The recipient must change it at first login.
                    This password is shown only once.
                </p>

                <code style="
                    display:block;
                    padding:12px;
                    background:#f7f5fa;
                    border-radius:8px;
                    overflow-wrap:anywhere;
                "><?= $escape($temporaryPassword) ?></code>

            </section>

        <?php endif; ?>

        <section class="applications-panel" style="margin-bottom:20px">

            <form method="GET" action="/system/users" class="inline-form">

                <label for="user-search">Search</label>

                <input
                    id="user-search"
                    type="search"
                    name="q"
                    value="<?= $escape($_GET['q'] ?? '') ?>"
                    maxlength="120"
                    placeholder="Name, email, or username"
                >

                <label for="role-filter">Role</label>

                <select id="role-filter" name="role">

                    <option value="">All roles</option>

                    <?php foreach (
                        ['student', 'reviewer', 'administrator', 'system_admin']
                        as $role
                    ): ?>

                        <option
                            value="<?= $escape($role) ?>"
                            <?= ($_GET['role'] ?? '') === $role ? 'selected' : '' ?>
                        >
                            <?= $escape(ucwords(str_replace('_', ' ', $role))) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <label for="status-filter">Status</label>

                <select id="status-filter" name="status">

                    <option value="">All statuses</option>

                    <option
                        value="active"
                        <?= ($_GET['status'] ?? '') === 'active' ? 'selected' : '' ?>
                    >
                        Active
                    </option>

                    <option
                        value="inactive"
                        <?= ($_GET['status'] ?? '') === 'inactive' ? 'selected' : '' ?>
                    >
                        Inactive
                    </option>

                </select>

                <button class="btn btn-primary" type="submit">
                    Apply
                </button>

            </form>

        </section>

        <?php if (isset($_GET['create'])): ?>

            <section class="applications-panel" style="margin-bottom:20px">

                <h2>Create Reviewer or Administrator Account</h2>

                <form
                    action="/system/users/create"
                    method="POST"
                    class="profile-form"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= $escape($csrfToken) ?>"
                    >

                    <div class="form-group">
                        <label for="create-full-name">Full name</label>
                        <input
                            id="create-full-name"
                            name="full_name"
                            maxlength="150"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="create-email">Email</label>
                        <input
                            id="create-email"
                            type="email"
                            name="email"
                            maxlength="190"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="create-username">Username</label>
                        <input
                            id="create-username"
                            name="username"
                            minlength="3"
                            maxlength="80"
                            pattern="[a-z0-9][a-z0-9._-]{2,79}"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="create-role">Role</label>

                        <select id="create-role" name="role" required>
                            <option value="reviewer">Reviewer</option>
                            <option value="administrator">Administrator</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="create-status">Status</label>

                        <select id="create-status" name="is_active">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>

                    <button class="btn btn-primary" type="submit">
                        Create account
                    </button>

                </form>

            </section>

        <?php endif; ?>

        <section class="applications-panel">

            <div class="applications-table-wrapper">

                <table class="applications-table">

                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Created</th>
                            <th>Role and state</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($users)): ?>

                        <tr>
                            <td colspan="4">
                                No user accounts found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($users as $account): ?>

                            <?php
                            $accountId = (int) $account['id'];
                            $isCurrentUser = $accountId === $currentUserId;
                            ?>

                            <tr>

                                <td>
                                    <a href="/system/users/view?id=<?= $accountId ?>">
                                        <?= $escape($account['full_name']) ?>
                                    </a>
                                </td>

                                <td>
                                    <?= $escape($account['email']) ?>
                                </td>

                                <td>
                                    <?= $escape(
                                        date(
                                            'd M Y',
                                            strtotime($account['created_at'])
                                        )
                                    ) ?>
                                </td>

                                <td>

                                    <?php if ($isCurrentUser): ?>

                                        <?= $escape($account['role']) ?>
                                        · Active (current account)

                                    <?php else: ?>

                                        <div style="
                                            display:flex;
                                            flex-wrap:wrap;
                                            align-items:center;
                                            gap:8px;
                                        ">

                                            <form
                                                action="/system/users/update"
                                                method="POST"
                                                class="inline-form"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= $escape($csrfToken) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="user_id"
                                                    value="<?= $accountId ?>"
                                                >

                                                <label
                                                    class="sr-only"
                                                    for="role-<?= $accountId ?>"
                                                >
                                                    Role
                                                </label>

                                                <select
                                                    id="role-<?= $accountId ?>"
                                                    name="role"
                                                >

                                                    <?php foreach (
                                                        ['student', 'reviewer', 'administrator', 'system_admin']
                                                        as $role
                                                    ): ?>

                                                        <option
                                                            value="<?= $escape($role) ?>"
                                                            <?= $role === $account['role'] ? 'selected' : '' ?>
                                                        >
                                                            <?= $escape(
                                                                ucwords(
                                                                    str_replace('_', ' ', $role)
                                                                )
                                                            ) ?>
                                                        </option>

                                                    <?php endforeach; ?>

                                                </select>

                                                <label
                                                    class="sr-only"
                                                    for="active-<?= $accountId ?>"
                                                >
                                                    Account status
                                                </label>

                                                <select
                                                    id="active-<?= $accountId ?>"
                                                    name="is_active"
                                                >

                                                    <option
                                                        value="1"
                                                        <?= (bool) $account['is_active'] ? 'selected' : '' ?>
                                                    >
                                                        Active
                                                    </option>

                                                    <option
                                                        value="0"
                                                        <?= !(bool) $account['is_active'] ? 'selected' : '' ?>
                                                    >
                                                        Inactive
                                                    </option>

                                                </select>

                                                <button
                                                    class="btn btn-primary"
                                                    type="submit"
                                                >
                                                    Save
                                                </button>

                                            </form>

                                            <form
                                                action="/system/users/delete"
                                                method="POST"
                                                class="inline-form"
                                                onsubmit="return confirm(
                                                    'Are you sure you want to delete this account? The user will lose access to EBursary, but historical records will be preserved.'
                                                );"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= $escape($csrfToken) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="user_id"
                                                    value="<?= $accountId ?>"
                                                >

                                                <button
                                                    class="btn btn-danger"
                                                    type="submit"
                                                >
                                                    Delete
                                                </button>

                                            </form>

                                        </div>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>