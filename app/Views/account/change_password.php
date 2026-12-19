<?php

declare(strict_types=1);

$escape = static fn ($value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Change Password | EBursary</title>
    <script src="/assets/js/dashboard.js" defer></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>Change Password</h1>
                <p>Choose a strong password that you have not used elsewhere.</p>
            </div>
        </header>
        <section class="dashboard-card profile-form" style="max-width:680px;">
                    <?php if ($required): ?>
                        <p class="status warning" role="status">A password change is required before you can continue.</p>
                    <?php endif; ?>

                    <?php foreach ($errors as $error): ?>
                        <div class="alert alert-danger" role="alert"><?= $escape($error) ?></div>
                    <?php endforeach; ?>

                    <form method="POST" action="/account/password/change">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <div class="form-group">
                            <label for="current_password">Current password</label>
                            <input id="current_password" name="current_password" type="password" maxlength="72" autocomplete="current-password" required>
                        </div>
                        <div class="form-group">
                            <label for="new_password">New password</label>
                            <input id="new_password" name="new_password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required>
                            <small>Use at least 12 characters.</small>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirm new password</label>
                            <input id="confirm_password" name="confirm_password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required>
                        </div>
                        <button class="btn btn-primary" type="submit">Update Password</button>
                    </form>
        </section>
    </main>
</div>
</body>
</html>
