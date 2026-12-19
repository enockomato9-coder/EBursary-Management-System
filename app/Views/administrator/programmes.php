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
    <title>Bursary Programmes | EBursary Administration</title>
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
        <?php if (isset($_GET['updated'])): ?><p class="status success" role="status">Programme updated.</p><?php endif; ?>
        <?php if (isset($_GET['period_created'])): ?><p class="status success" role="status">Application period created.</p><?php endif; ?>
        <?php if (isset($_GET['period_updated'])): ?><p class="status success" role="status">Application period updated.</p><?php endif; ?>
        <?php if (isset($_GET['requirements_updated'])): ?><p class="status success" role="status">Document requirements saved.</p><?php endif; ?>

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
                    <thead><tr><th>Programme</th><th>Scope</th><th>Budget</th><th>Status</th><th>Configuration</th></tr></thead>
                    <tbody>
                    <?php foreach ($programmes as $programme): ?>
                        <tr>
                            <td><?= $escape($programme['name']) ?></td>
                            <td><?= $programme['programme_type'] === 'county' ? 'County: ' . $escape($programme['county_name']) : 'NG-CDF: ' . $escape($programme['constituency_name']) ?></td>
                            <td><?= $programme['budget_amount'] !== null ? 'KSh ' . number_format((float) $programme['budget_amount'], 2) : '—' ?></td>
                            <td><?= (bool) $programme['is_active'] ? 'Active' : 'Inactive' ?></td>
                            <td>
                                <details>
                                    <summary>Edit programme</summary>
                                    <form action="/admin/programmes/save" method="POST" class="profile-form">
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                        <input type="hidden" name="programme_id" value="<?= (int) $programme['id'] ?>">
                                        <div class="form-group">
                                            <label for="programme-name-<?= (int) $programme['id'] ?>">Name</label>
                                            <input id="programme-name-<?= (int) $programme['id'] ?>" name="name" maxlength="200" value="<?= $escape($programme['name']) ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="programme-type-<?= (int) $programme['id'] ?>">Type</label>
                                            <select id="programme-type-<?= (int) $programme['id'] ?>" name="programme_type" required>
                                                <option value="county"<?= $programme['programme_type'] === 'county' ? ' selected' : '' ?>>County</option>
                                                <option value="ng_cdf"<?= $programme['programme_type'] === 'ng_cdf' ? ' selected' : '' ?>>NG-CDF</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label for="county-<?= (int) $programme['id'] ?>">County</label>
                                            <select id="county-<?= (int) $programme['id'] ?>" name="county_id">
                                                <option value="">Select county</option>
                                                <?php foreach ($counties as $county): ?>
                                                    <option value="<?= (int) $county['id'] ?>"<?= (int) $county['id'] === (int) $programme['county_id'] ? ' selected' : '' ?>><?= $escape($county['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label for="constituency-<?= (int) $programme['id'] ?>">Constituency</label>
                                            <select id="constituency-<?= (int) $programme['id'] ?>" name="constituency_id">
                                                <option value="">Select constituency</option>
                                                <?php foreach ($constituencies as $constituency): ?>
                                                    <option value="<?= (int) $constituency['id'] ?>"<?= (int) $constituency['id'] === (int) $programme['constituency_id'] ? ' selected' : '' ?>><?= $escape($constituency['name']) ?> — <?= $escape($constituency['county_name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label for="description-<?= (int) $programme['id'] ?>">Description</label>
                                            <textarea id="description-<?= (int) $programme['id'] ?>" name="description" maxlength="5000"><?= $escape($programme['description']) ?></textarea>
                                        </div>
                                        <div class="form-group">
                                            <label for="eligibility-<?= (int) $programme['id'] ?>">Eligibility criteria</label>
                                            <textarea id="eligibility-<?= (int) $programme['id'] ?>" name="eligibility_criteria" maxlength="5000"><?= $escape($programme['eligibility_criteria']) ?></textarea>
                                        </div>
                                        <div class="form-group">
                                            <label for="budget-<?= (int) $programme['id'] ?>">Programme budget (KSh)</label>
                                            <input id="budget-<?= (int) $programme['id'] ?>" name="budget_amount" value="<?= $escape($programme['budget_amount']) ?>" inputmode="decimal" pattern="[0-9]+(?:\.[0-9]{1,2})?">
                                        </div>
                                        <div class="form-group">
                                            <label for="active-<?= (int) $programme['id'] ?>">Status</label>
                                            <select id="active-<?= (int) $programme['id'] ?>" name="is_active">
                                                <option value="1"<?= (bool) $programme['is_active'] ? ' selected' : '' ?>>Active</option>
                                                <option value="0"<?= !(bool) $programme['is_active'] ? ' selected' : '' ?>>Inactive</option>
                                            </select>
                                        </div>
                                        <button class="btn btn-primary" type="submit">Save programme</button>
                                    </form>
                                </details>
                            </td>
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
                    <thead><tr><th>Programme</th><th>Period</th><th>Dates</th><th>Budget</th><th>Configuration</th></tr></thead>
                    <tbody>
                    <?php foreach ($periods as $period): ?>
                        <tr>
                            <td><?= $escape($period['programme_name']) ?></td>
                            <td><?= $escape($period['period_name']) ?></td>
                            <td><?= $escape($period['opening_date']) ?> to <?= $escape($period['closing_date']) ?></td>
                            <td><?= $period['period_budget'] !== null ? 'KSh ' . number_format((float) $period['period_budget'], 2) : '—' ?></td>
                            <td>
                                <details>
                                    <summary>Edit period</summary>
                                    <form action="/admin/programmes/period/save" method="POST" class="profile-form">
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                        <input type="hidden" name="period_id" value="<?= (int) $period['id'] ?>">
                                        <div class="form-group">
                                            <label for="period-programme-<?= (int) $period['id'] ?>">Programme</label>
                                            <select id="period-programme-<?= (int) $period['id'] ?>" name="programme_id" required>
                                                <?php foreach ($programmes as $programme): ?>
                                                        <option value="<?= (int) $programme['id'] ?>"<?= (int) $programme['id'] === (int) $period['programme_id'] ? ' selected' : '' ?>><?= $escape($programme['name']) ?><?= !(bool) $programme['is_active'] ? ' (inactive)' : '' ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label for="period-name-<?= (int) $period['id'] ?>">Period name</label>
                                            <input id="period-name-<?= (int) $period['id'] ?>" name="period_name" maxlength="150" value="<?= $escape($period['period_name']) ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="opening-date-<?= (int) $period['id'] ?>">Opening date</label>
                                            <input id="opening-date-<?= (int) $period['id'] ?>" type="date" name="opening_date" value="<?= $escape($period['opening_date']) ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="closing-date-<?= (int) $period['id'] ?>">Closing date</label>
                                            <input id="closing-date-<?= (int) $period['id'] ?>" type="date" name="closing_date" value="<?= $escape($period['closing_date']) ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="period-budget-<?= (int) $period['id'] ?>">Period budget (KSh)</label>
                                            <input id="period-budget-<?= (int) $period['id'] ?>" name="period_budget" value="<?= $escape($period['period_budget']) ?>" inputmode="decimal" pattern="[0-9]+(?:\.[0-9]{1,2})?">
                                        </div>
                                        <button class="btn btn-primary" type="submit">Save period</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="applications-panel" style="margin-top:24px">
            <h2>Required documents</h2>
            <form action="/admin/programmes/requirements/save" method="POST" class="dashboard-card profile-form">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <h3>Add document requirement</h3>
                <div class="form-group">
                    <label for="requirement-programme">Programme</label>
                    <select id="requirement-programme" name="programme_id" required>
                        <option value="">Select programme</option>
                        <?php foreach ($programmes as $programme): ?>
                            <?php if ((bool) $programme['is_active']): ?>
                                <option value="<?= (int) $programme['id'] ?>"><?= $escape($programme['name']) ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="requirement-name">Document name</label>
                    <input id="requirement-name" name="document_name" maxlength="150" required>
                </div>
                <div class="form-group">
                    <label for="requirement-description">Description</label>
                    <textarea id="requirement-description" name="description" maxlength="5000"></textarea>
                </div>
                <div class="form-group">
                    <label for="requirement-formats">Allowed formats (comma separated)</label>
                    <input id="requirement-formats" name="allowed_formats" value="pdf,jpg,jpeg,png" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label for="requirement-size">Maximum file size (MB)</label>
                    <input id="requirement-size" type="number" name="max_size_mb" min="1" max="50" value="5" required>
                </div>
                <div class="form-group">
                    <label for="requirement-mandatory">Requirement</label>
                    <select id="requirement-mandatory" name="is_mandatory">
                        <option value="1">Mandatory</option>
                        <option value="0">Optional</option>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit">Add requirement</button>
            </form>
            <div class="applications-table-wrapper">
                <table class="applications-table">
                    <thead><tr><th>Programme</th><th>Document</th><th>Requirement</th><th>Formats and size</th><th>Edit</th></tr></thead>
                    <tbody>
                    <?php foreach ($requirements as $requirement): ?>
                        <tr>
                            <td><?= $escape($requirement['programme_name']) ?></td>
                            <td><?= $escape($requirement['document_name']) ?></td>
                            <td><?= (bool) $requirement['is_mandatory'] ? 'Mandatory' : 'Optional' ?></td>
                            <td><?= $escape($requirement['allowed_formats']) ?> · <?= (int) $requirement['max_size_mb'] ?> MB</td>
                            <td>
                                <details>
                                    <summary>Edit</summary>
                                    <form action="/admin/programmes/requirements/save" method="POST" class="profile-form">
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                        <input type="hidden" name="requirement_id" value="<?= (int) $requirement['id'] ?>">
                                        <input type="hidden" name="programme_id" value="<?= (int) $requirement['programme_id'] ?>">
                                        <div class="form-group">
                                            <label for="requirement-name-<?= (int) $requirement['id'] ?>">Document name</label>
                                            <input id="requirement-name-<?= (int) $requirement['id'] ?>" name="document_name" maxlength="150" value="<?= $escape($requirement['document_name']) ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="requirement-description-<?= (int) $requirement['id'] ?>">Description</label>
                                            <textarea id="requirement-description-<?= (int) $requirement['id'] ?>" name="description" maxlength="5000"><?= $escape($requirement['description']) ?></textarea>
                                        </div>
                                        <div class="form-group">
                                            <label for="requirement-formats-<?= (int) $requirement['id'] ?>">Allowed formats</label>
                                            <input id="requirement-formats-<?= (int) $requirement['id'] ?>" name="allowed_formats" maxlength="100" value="<?= $escape($requirement['allowed_formats']) ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="requirement-size-<?= (int) $requirement['id'] ?>">Maximum size (MB)</label>
                                            <input id="requirement-size-<?= (int) $requirement['id'] ?>" type="number" name="max_size_mb" min="1" max="50" value="<?= (int) $requirement['max_size_mb'] ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="requirement-mandatory-<?= (int) $requirement['id'] ?>">Requirement</label>
                                            <select id="requirement-mandatory-<?= (int) $requirement['id'] ?>" name="is_mandatory">
                                                <option value="1"<?= (bool) $requirement['is_mandatory'] ? ' selected' : '' ?>>Mandatory</option>
                                                <option value="0"<?= !(bool) $requirement['is_mandatory'] ? ' selected' : '' ?>>Optional</option>
                                            </select>
                                        </div>
                                        <button class="btn btn-primary" type="submit">Save requirement</button>
                                    </form>
                                </details>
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
