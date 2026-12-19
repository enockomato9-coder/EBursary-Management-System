<?php

declare(strict_types=1);

$sidebarLabel = 'Student workspace';
$sidebarRole = 'Student';
$sidebarShowAccount = true;
$sidebarItems = [
    ['label' => 'Overview', 'href' => '/dashboard', 'icon' => 'home'],
    ['label' => 'My Applications', 'href' => '/applications', 'icon' => 'applications'],
    ['label' => 'Bursary Programmes', 'href' => '/programmes', 'icon' => 'book'],
    ['label' => 'My Profile', 'href' => '/profile', 'icon' => 'user'],
];
$escape = static fn ($value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
$selected = static fn ($value, $current): string =>
    (string) $value === (string) $current ? ' selected' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Student Profile | EBursary</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <style>
        .profile-form { max-width: 760px; }
        .profile-form .form-group { margin: 0 0 18px; }
        .profile-form label { display: block; margin-bottom: 6px; font-weight: 650; }
        .profile-form input, .profile-form select {
            width: 100%; min-height: 44px; padding: 10px 12px;
            border: 1px solid var(--ebursary-border); border-radius: 9px;
            background: #fff; color: var(--ebursary-text);
        }
        .profile-form input:focus, .profile-form select:focus {
            outline: 3px solid rgba(113, 56, 200, .2); border-color: var(--ebursary-teal);
        }
    </style>
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>My Student Profile</h1>
                <p>Keep your education and location details current for bursary eligibility matching.</p>
            </div>
        </header>

        <?php if (isset($_GET['updated'])): ?>
            <p class="status success" role="status">Your profile was updated.</p>
        <?php endif; ?>
        <?php if ($errors !== []): ?>
            <div class="empty-state" role="alert">
                <h2>Review your profile details</h2>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= $escape($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="/profile" method="POST" class="dashboard-card profile-form">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="form-group">
                <label for="institution_name">Institution</label>
                <input id="institution_name" name="institution_name" maxlength="200" value="<?= $escape($old['institution_name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="course">Course or programme of study</label>
                <input id="course" name="course" maxlength="150" value="<?= $escape($old['course'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="study_level">Study level</label>
                <input id="study_level" name="study_level" maxlength="100" value="<?= $escape($old['study_level'] ?? '') ?>" placeholder="For example: Diploma, Undergraduate">
            </div>
            <div class="form-group">
                <label for="year_of_study">Year of study</label>
                <input id="year_of_study" name="year_of_study" type="number" min="1" max="255" value="<?= $escape($old['year_of_study'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="phone">Phone number (optional)</label>
                <input id="phone" name="phone" type="tel" maxlength="30" value="<?= $escape($old['phone'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="county_id">County</label>
                <select id="county_id" name="county_id" required>
                    <option value="">Select county</option>
                    <?php foreach ($counties as $county): ?>
                        <option value="<?= (int) $county['id'] ?>"<?= $selected($county['id'], $old['county_id'] ?? '') ?>>
                            <?= $escape($county['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="constituency_id">Electoral constituency (optional)</label>
                <select id="constituency_id" name="constituency_id">
                    <option value="">Select constituency</option>
                    <?php foreach ($constituencies as $constituency): ?>
                        <option value="<?= (int) $constituency['id'] ?>" data-county-id="<?= (int) $constituency['county_id'] ?>"<?= $selected($constituency['id'], $old['constituency_id'] ?? '') ?>>
                            <?= $escape($constituency['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="ward_id">County Assembly ward (optional)</label>
                <select id="ward_id" name="ward_id">
                    <option value="">Select ward</option>
                    <?php foreach ($wards as $ward): ?>
                        <option value="<?= (int) $ward['id'] ?>" data-constituency-id="<?= (int) $ward['constituency_id'] ?>"<?= $selected($ward['id'], $old['ward_id'] ?? '') ?>>
                            <?= $escape($ward['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Save profile</button>
        </form>
    </main>
</div>
<script>
(() => {
    const county = document.getElementById('county_id');
    const constituency = document.getElementById('constituency_id');
    const ward = document.getElementById('ward_id');
    const filterOptions = (select, attribute, parentId) => {
        Array.from(select.options).forEach((option, index) => {
            if (index === 0) return;
            option.hidden = option.dataset[attribute] !== parentId;
        });
        if (select.selectedOptions[0] && select.selectedOptions[0].hidden) {
            select.value = '';
        }
    };
    county.addEventListener('change', () => {
        filterOptions(constituency, 'countyId', county.value);
        filterOptions(ward, 'constituencyId', constituency.value);
    });
    constituency.addEventListener('change', () => {
        filterOptions(ward, 'constituencyId', constituency.value);
    });
    filterOptions(constituency, 'countyId', county.value);
    filterOptions(ward, 'constituencyId', constituency.value);
})();
</script>
</body>
</html>
