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
    <title>Applications | EBursary Administration</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>Applications</h1>
                <p>Review submitted applications and record administrative decisions.</p>
            </div>
        </header>
        <form action="/admin/applications" method="GET" class="dashboard-card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;align-items:end;margin-bottom:20px">
            <div class="form-group">
                <label for="filter-county">County</label>
                <select id="filter-county" name="county_id">
                    <option value="">All counties</option>
                    <?php foreach ($counties as $county): ?>
                        <option value="<?= (int) $county['id'] ?>"<?= $selected($county['id'], $filters['county_id']) ?>><?= $escape($county['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="filter-constituency">Constituency</label>
                <select id="filter-constituency" name="constituency_id">
                    <option value="">All constituencies</option>
                    <?php foreach ($constituencies as $constituency): ?>
                        <option value="<?= (int) $constituency['id'] ?>" data-county-id="<?= (int) $constituency['county_id'] ?>"<?= $selected($constituency['id'], $filters['constituency_id']) ?>><?= $escape($constituency['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="filter-ward">County Assembly ward</label>
                <select id="filter-ward" name="ward_id">
                    <option value="">All wards</option>
                    <?php foreach ($wards as $ward): ?>
                        <option value="<?= (int) $ward['id'] ?>" data-constituency-id="<?= (int) $ward['constituency_id'] ?>"<?= $selected($ward['id'], $filters['ward_id']) ?>><?= $escape($ward['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="display:flex;gap:8px">
                <button class="btn btn-primary" type="submit">Filter applications</button>
                <a class="btn btn-outline" href="/admin/applications">Clear</a>
            </div>
        </form>
        <section class="applications-panel">
            <?php if ($applications === []): ?>
                <div class="empty-state"><h2>No applications found</h2><p>Submitted applications will appear here.</p></div>
            <?php else: ?>
                <div class="applications-table-wrapper">
                    <table class="applications-table">
                        <thead><tr><th>Reference</th><th>Student</th><th>Programme</th><th>Residence</th><th>Requested</th><th>Status</th><th>Decision</th></tr></thead>
                        <tbody>
                        <?php foreach ($applications as $application): ?>
                            <tr>
                                <td><?= $escape($application['application_number']) ?></td>
                                <td><?= $escape($application['student_name']) ?></td>
                                <td><?= $escape($application['programme_name']) ?><br><small><?= $escape($application['period_name']) ?></small></td>
                                <td>
                                    <?= $escape($application['residence_ward'] ?: '—') ?><br>
                                    <small>
                                        <?= $escape($application['residence_constituency'] ?: '—') ?>,
                                        <?= $escape($application['residence_county'] ?: '—') ?>
                                    </small>
                                </td>
                                <td>KSh <?= number_format((float) $application['requested_amount'], 2) ?></td>
                                <td><span class="status warning"><?= $escape(ucwords(str_replace('_', ' ', $application['status']))) ?></span></td>
                                <td>
                                    <?php if (in_array($application['status'], ['verified', 'recommended'], true)): ?>
                                        <form action="/admin/applications/decision" method="POST" class="inline-form">
                                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                            <input type="hidden" name="application_id" value="<?= (int) $application['id'] ?>">
                                            <button class="btn btn-primary" type="submit" name="decision" value="approved">Approve</button>
                                            <button class="btn btn-outline" type="submit" name="decision" value="rejected">Reject</button>
                                        </form>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</div>
<script>
(() => {
    const county = document.getElementById('filter-county');
    const constituency = document.getElementById('filter-constituency');
    const ward = document.getElementById('filter-ward');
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
