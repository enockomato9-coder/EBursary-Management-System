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
    <title>My Profile | EBursary</title>
    <script src="/assets/js/dashboard.js" defer></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>My Profile</h1>
                <p>Update the name shown in your EBursary account.</p>
            </div>
        </header>
        <section class="dashboard-card profile-form">

            <?php if (!empty($_SESSION['success'])): ?>
                <p class="status success" role="status"><?= $escape($_SESSION['success']) ?></p>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            <?php foreach ($errors as $error): ?>
                <p class="status danger" role="alert"><?= $escape($error) ?></p>
            <?php endforeach; ?>

            <form method="POST" action="/account/profile" style="max-width:680px;">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <div class="form-group">
                    <label for="full_name">Full name</label>
                    <input id="full_name" name="full_name" maxlength="150" value="<?= $escape($user['full_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input id="email" value="<?= $escape($user['email']) ?>" readonly>
                </div>
                <p>Role: <?= $escape(ucwords(str_replace('_', ' ', $user['role']))) ?></p>
                <button class="btn btn-primary" type="submit">Save Profile</button>
                <a class="btn btn-outline" href="/account/password/change">Account Settings</a>
            </form>
        </section>
    </main>
</div>
</body>
</html>
