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
    <title>System Settings | EBursary</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>System Settings</h1>
                <p>Update existing non-secret values stored in the system settings table.</p>
            </div>
        </header>
        <?php if (isset($_GET['updated'])): ?><p class="status success" role="status">Setting updated.</p><?php endif; ?>
        <form action="/system/settings/add" method="POST" class="dashboard-card profile-form">
            <h2>Add non-secret setting</h2>
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="form-group">
                <label for="setting_key">Key</label>
                <input id="setting_key" name="setting_key" pattern="[a-z][a-z0-9._-]{1,149}" maxlength="150" required>
            </div>
            <div class="form-group">
                <label for="setting_value_new">Value</label>
                <textarea id="setting_value_new" name="setting_value" rows="3" maxlength="5000"></textarea>
            </div>
            <div class="form-group">
                <label for="setting_description">Description</label>
                <input id="setting_description" name="description" maxlength="255">
            </div>
            <button type="submit" class="btn btn-primary">Add setting</button>
        </form>
        <?php if ($settings === []): ?>
            <section class="empty-state" style="margin-top: 20px;"><h2>No non-secret settings configured</h2><p>Secret-like setting keys are intentionally omitted from this interface.</p></section>
        <?php else: ?>
            <section class="dashboard-grid">
                <?php foreach ($settings as $setting): ?>
                    <form action="/system/settings/update" method="POST" class="dashboard-card">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <input type="hidden" name="setting_id" value="<?= (int) $setting['id'] ?>">
                        <h2><?= $escape($setting['setting_key']) ?></h2>
                        <?php if ($setting['description']): ?><p><?= $escape($setting['description']) ?></p><?php endif; ?>
                        <div class="form-group">
                            <label for="setting-<?= (int) $setting['id'] ?>">Value</label>
                            <textarea id="setting-<?= (int) $setting['id'] ?>" name="setting_value" rows="4" maxlength="5000"><?= $escape($setting['setting_value']) ?></textarea>
                        </div>
                        <button class="btn btn-primary" type="submit">Save setting</button>
                    </form>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
