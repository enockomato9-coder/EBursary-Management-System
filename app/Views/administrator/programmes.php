<?php
declare(strict_types=1);

$sidebarLabel = 'Administration';
$sidebarRole = 'Administrator';
$sidebarShowAccount = true;
$sidebarItems = [
    ['label' => 'Overview', 'href' => '/dashboard', 'icon' => 'home'],
    ['label' => 'Applications', 'href' => '/admin/applications', 'icon' => 'applications'],
    ['label' => 'Bursary Programmes', 'href' => '/admin/programmes', 'icon' => 'book'],
    ['label' => 'Reviewer assignments', 'href' => '/admin/reviewers', 'icon' => 'users'],
    ['label' => 'Allocations', 'href' => '/admin/allocations', 'icon' => 'allocation'],
    ['label' => 'Reports', 'href' => '/admin/reports', 'icon' => 'reports'],
];
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bursary Programmes | EPay Administration</title>
    <script src="/assets/js/dashboard.js"></script>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="page-heading">
                <h1>Bursary Programmes and Periods</h1>
                <p>Create geographical programmes and application periods with budgets and deadlines.</p>
            </div>
        </header>

        <?php if (isset($_GET['created'])): ?><p class="status success" role="status">Programme created.</p><?php endif; ?>
        <?php if (isset($_GET['period_created'])): ?><p class="status success" role="status">Application period created.</p><?php endif; ?>

        <section class="dashboard-grid">
            <form action="/admin/programmes/save" method="POST" class="dashboard-card profile-form">
                <h2>Create programme</h2>
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <div class="form-group">
                    <label for="programme-name">Programme name</label>
                    <input id="programme-name" name="name" maxlength="200" required>
                </div>
                <div class="form-group">
                    <label for="programme-type">Programme type</label>
                    <select id="programme-type" name="programme_type" required>
                        <option value="county">County bursary</option>
                        <option value="ng_cdf">NG-CDF bursary</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="county-id">County (county programmes)</label>
                    <select id="county-id" name="county_id">
                        <option value="">Select county</option>
                        <?php foreach ($counties as $county): ?>
                            <option value="<?= (int) $county['id'] ?>"><?= $escape($county['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="constituency-id">Constituency (NG-CDF programmes)</label>
                    <select id="constituency-id" name="constituency_id">
                        <option value="">Select constituency</option>
                        <?php foreach ($constituencies as $constituency): ?>
                            <option value="<?= (int) $constituency['id'] ?>"><?= $escape($constituency['name']) ?> — <?= $escape($constituency['county_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" maxlength="5000"></textarea>
                </div>
                <div class="form-group">
                    <label for="eligibility">Eligibility criteria</label>
                    <textarea id="eligibility" name="eligibility_criteria" maxlength="5000"></textarea>
                </div>
                <div class="form-group">
                    <label for="budget">Programme budget (KSh)</label>
                    <input id="budget" name="budget_amount" inputmode="decimal" pattern="[0-9]+(?:\.[0-9]{1,2})?" placeholder="0.00">
                </div>
                <input type="hidden" name="is_active" value="1">
                <button type="submit" class="btn btn-primary">Create programme</button>
            </form>

            <form action="/admin/programmes/period/save" method="POST" class="dashboard-card profile-form">
                <h2>Create application period</h2>
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <div class="form-group">
                    <label for="period-programme">Programme</label>
                    <select id="period-programme" name="programme_id" required>
                        <option value="">Select programme</option>
                        <?php foreach ($programmes as $programme): ?>
                            <?php if ((bool) $programme['is_active']): ?>
                                <option value="<?= (int) $programme['id'] ?>"><?= $escape($programme['name']) ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="period-name">Period name</label>
                    <input id="period-name" name="period_name" maxlength="150" required>
                </div>
                <div class="form-group">
                    <label for="opening-date">Opening date</label>
                    <input id="opening-date" type="date" name="opening_date" required>
                </div>
                <div class="form-group">
                    <label for="closing-date">Closing date</label>
                    <input id="closing-date" type="date" name="closing_date" required>
                </div>
                <div class="form-group">
                    <label for="period-budget">Period budget (KSh)</label>
                    <input id="period-budget" name="period_budget" inputmode="decimal" pattern="[0-9]+(?:\.[0-9]{1,2})?" placeholder="0.00">
                </div>
                <button type="submit" class="btn btn-primary">Create period</button>
            </form>
        </section>

        <section class="applications-panel" style="margin-top:24px">
            <h2>Configured programmes</h2>
            <div class="applications-table-wrapper">
                <table class="applications-table">
                    <thead><tr><th>Programme</th><th>Scope</th><th>Budget</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($programmes as $programme): ?>
                        <tr>
                            <td><?= $escape($programme['name']) ?></td>
                            <td><?= $programme['programme_type'] === 'county' ? 'County: ' . $escape($programme['county_name']) : 'NG-CDF: ' . $escape($programme['constituency_name']) ?></td>
                            <td><?= $programme['budget_amount'] !== null ? 'KSh ' . number_format((float) $programme['budget_amount'], 2) : '—' ?></td>
                            <td><?= (bool) $programme['is_active'] ? 'Active' : 'Inactive' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="applications-panel" style="margin-top:24px">
            <h2>Application periods</h2>
            <div class="applications-table-wrapper">
                <table class="applications-table">
                    <thead><tr><th>Programme</th><th>Period</th><th>Dates</th><th>Budget</th></tr></thead>
                    <tbody>
                    <?php foreach ($periods as $period): ?>
                        <tr>
                            <td><?= $escape($period['programme_name']) ?></td>
                            <td><?= $escape($period['period_name']) ?></td>
                            <td><?= $escape($period['opening_date']) ?> to <?= $escape($period['closing_date']) ?></td>
                            <td><?= $period['period_budget'] !== null ? 'KSh ' . number_format((float) $period['period_budget'], 2) : '—' ?></td>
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
