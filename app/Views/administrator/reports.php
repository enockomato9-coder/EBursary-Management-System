<?php

declare(strict_types=1);

$sidebarLabel = 'Administration';
$sidebarRole = 'Administrator';
$sidebarShowAccount = true;
$sidebarItems = [
    ['label' => 'Overview', 'href' => '/dashboard', 'icon' => 'home'],
    ['label' => 'Applications', 'href' => '/admin/applications', 'icon' => 'applications'],
    ['label' => 'Reviewer assignments', 'href' => '/admin/reviewers', 'icon' => 'users'],
    ['label' => 'Allocations', 'href' => '/admin/allocations', 'icon' => 'allocation'],
    ['label' => 'Reports', 'href' => '/admin/reports', 'icon' => 'reports'],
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
    <title>Application Reports | EBursary</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>Application Reports</h1>
                <p>Counts are calculated from current application records and can be filtered by electoral location.</p>
            </div>
        </header>
        <form action="/admin/reports" method="GET" class="dashboard-card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;align-items:end;margin-bottom:20px">
            <div class="form-group">
                <label for="report-county">County</label>
                <select id="report-county" name="county_id">
                    <option value="">All counties</option>
                    <?php foreach ($counties as $county): ?>
                        <option value="<?= (int) $county['id'] ?>"<?= $selected($county['id'], $filters['county_id']) ?>><?= $escape($county['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="report-constituency">Constituency</label>
                <select id="report-constituency" name="constituency_id">
                    <option value="">All constituencies</option>
                    <?php foreach ($constituencies as $constituency): ?>
                        <option value="<?= (int) $constituency['id'] ?>" data-county-id="<?= (int) $constituency['county_id'] ?>"<?= $selected($constituency['id'], $filters['constituency_id']) ?>><?= $escape($constituency['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="report-ward">County Assembly ward</label>
                <select id="report-ward" name="ward_id">
                    <option value="">All wards</option>
                    <?php foreach ($wards as $ward): ?>
                        <option value="<?= (int) $ward['id'] ?>" data-constituency-id="<?= (int) $ward['constituency_id'] ?>"<?= $selected($ward['id'], $filters['ward_id']) ?>><?= $escape($ward['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="display:flex;gap:8px">
                <button class="btn btn-primary" type="submit">Apply filters</button>
                <a class="btn btn-outline" href="/admin/reports">Clear</a>
            </div>
        </form>
        <section class="dashboard-grid">
            <article class="dashboard-card">
                <h2>By status</h2>
                <?php if ($summary === []): ?>
                    <p>No application records exist.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($summary as $row): ?>
                            <li><?= $escape(ucwords(str_replace('_', ' ', $row['status']))) ?>: <?= (int) $row['application_count'] ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </article>
            <article class="dashboard-card">
                <h2>By programme</h2>
                <?php if ($byProgramme === []): ?>
                    <p>No bursary programmes are configured.</p>
                <?php else: ?>
                    <div class="applications-table-wrapper">
                        <table class="applications-table">
                            <thead><tr><th>Programme</th><th>Applications</th><th>Approved/allocated</th></tr></thead>
                            <tbody>
                            <?php foreach ($byProgramme as $row): ?>
                                <tr>
                                    <td><?= $escape($row['programme_name']) ?></td>
                                    <td><?= (int) $row['application_count'] ?></td>
                                    <td><?= (int) $row['successful_count'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </article>
            <article class="dashboard-card">
                <h2>By county, constituency and ward</h2>
                <?php if ($byGeography === []): ?>
                    <p>No applications match this location filter.</p>
                <?php else: ?>
                    <div class="applications-table-wrapper">
                        <table class="applications-table">
                            <thead><tr><th>County</th><th>Constituency</th><th>Ward</th><th>Applications</th></tr></thead>
                            <tbody>
                            <?php foreach ($byGeography as $row): ?>
                                <tr>
                                    <td><?= $escape($row['county_name'] ?? 'Not recorded') ?></td>
                                    <td><?= $escape($row['constituency_name'] ?? 'Not recorded') ?></td>
                                    <td><?= $escape($row['ward_name'] ?? 'Not recorded') ?></td>
                                    <td><?= (int) $row['application_count'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </article>
        </section>
    </main>
</div>
<script>
(() => {
    const county = document.getElementById('report-county');
    const constituency = document.getElementById('report-constituency');
    const ward = document.getElementById('report-ward');
    const filterOptions = (select, attribute, parentId) => {
        Array.from(select.options).forEach((option, index) => {
            if (index > 0) option.hidden = option.dataset[attribute] !== parentId;
        });
        if (select.selectedOptions[0]?.hidden) select.value = '';
    };
    county.addEventListener('change', () => {
        constituency.value = '';
        ward.value = '';
        filterOptions(constituency, 'countyId', county.value);
        filterOptions(ward, 'constituencyId', '');
    });
    constituency.addEventListener('change', () => {
        ward.value = '';
        filterOptions(ward, 'constituencyId', constituency.value);
    });
    filterOptions(constituency, 'countyId', county.value);
    filterOptions(ward, 'constituencyId', constituency.value);
})();
</script>
</body>
</html>
