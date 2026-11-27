<?php
declare(strict_types=1);

$errors = $errors ?? [];
$csrfToken = $csrfToken ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration | EPay</title>
    <link rel="stylesheet" href="/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>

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

</body>
</html>
