<?php
declare(strict_types=1);

$errors = $errors ?? [];
$csrfToken = $csrfToken ?? '';
$counties = $counties ?? [];
$constituencies = $constituencies ?? [];
$wards = $wards ?? [];
$old = $old ?? [];
$selected = static fn ($value, $current): string =>
    (string) $value === (string) $current ? ' selected' : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration | EBursary</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <link rel="stylesheet" href="/assets/css/auth.css">
</head>
<body class="auth-page">

<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">

            <div class="card shadow-sm border-0">
                <div class="card-body p-4">

                    <h2 class="mb-2">Create Account</h2>
                    <p class="text-muted mb-4">
                        Public registration creates a student account. Reviewer and administrator accounts are created by the System Administrator.
                    </p>

                    <?php foreach ($errors as $error): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= e((string) $error) ?>
                        </div>
                    <?php endforeach; ?>

                    <form method="POST" action="/register">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e($csrfToken) ?>"
                        >

                        <div class="mb-3">
                            <label class="form-label" for="full_name">
                                Full Name
                            </label>
                            <input
                                class="form-control"
                                type="text"
                                id="full_name"
                                name="full_name"
                                maxlength="150"
                                autocomplete="name"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="email">
                                Email Address
                            </label>
                            <input
                                class="form-control"
                                type="email"
                                id="email"
                                name="email"
                                maxlength="190"
                                autocomplete="email"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="institution_name">
                                Institution Name
                            </label>
                            <input
                                class="form-control"
                                type="text"
                                id="institution_name"
                                name="institution_name"
                                maxlength="200"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="county_id">County</label>
                            <select class="form-select" id="county_id" name="county_id" required>
                                <option value="">Select county</option>
                                <?php foreach ($counties as $county): ?>
                                    <option value="<?= (int) $county['id'] ?>"<?= $selected($county['id'], $old['county_id'] ?? '') ?>>
                                        <?= e((string) $county['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="constituency_id">Electoral constituency (optional)</label>
                            <select class="form-select" id="constituency_id" name="constituency_id">
                                <option value="">Select constituency</option>
                                <?php foreach ($constituencies as $constituency): ?>
                                    <option value="<?= (int) $constituency['id'] ?>" data-county-id="<?= (int) $constituency['county_id'] ?>"<?= $selected($constituency['id'], $old['constituency_id'] ?? '') ?>>
                                        <?= e((string) $constituency['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="ward_id">County Assembly ward (optional)</label>
                            <select class="form-select" id="ward_id" name="ward_id">
                                <option value="">Select ward</option>
                                <?php foreach ($wards as $ward): ?>
                                    <option value="<?= (int) $ward['id'] ?>" data-constituency-id="<?= (int) $ward['constituency_id'] ?>"<?= $selected($ward['id'], $old['ward_id'] ?? '') ?>>
                                        <?= e((string) $ward['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="password">
                                Password
                            </label>
                            <input
                                class="form-control"
                                type="password"
                                id="password"
                                name="password"
                                minlength="12"
                                maxlength="72"
                                autocomplete="new-password"
                                required
                            >
                            <small class="text-muted">
                                Use at least 12 characters.
                            </small>
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="confirm_password">
                                Confirm Password
                            </label>
                            <input
                                class="form-control"
                                type="password"
                                id="confirm_password"
                                name="confirm_password"
                                minlength="12"
                                maxlength="72"
                                autocomplete="new-password"
                                required
                            >
                        </div>

                        <button class="btn btn-primary w-100" type="submit">
                            Create Account
                        </button>
                    </form>

                    <p class="text-center mt-4 mb-0">
                        Already registered?
                        <a href="/login">Sign in</a>
                    </p>

                </div>
            </div>

        </div>
    </div>
</main>

<script>
(() => {
    const county = document.getElementById('county_id');
    const constituency = document.getElementById('constituency_id');
    const ward = document.getElementById('ward_id');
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
