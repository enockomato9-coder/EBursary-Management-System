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
    <title>Sign In | EPay Management System</title>

    <link rel="stylesheet" href="/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>

<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <h2 class="mb-2">Welcome Back</h2>
                    <p class="text-muted mb-4">
                        Sign in to your EPay account.
                    </p>

                    <?php if (!empty($_SESSION['success'])): ?>
                        <div class="alert alert-success">
                            <?= e((string) $_SESSION['success']) ?>
                        </div>
                        <?php unset($_SESSION['success']); ?>
                    <?php endif; ?>

                    <?php foreach ($errors as $error): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= e((string) $error) ?>
                        </div>
                    <?php endforeach; ?>

                    <form method="POST" action="/login" id="loginForm">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e($csrfToken) ?>"
                        >

                        <div class="mb-3">
                            <label for="identifier" class="form-label">
                                Email or Username
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="identifier"
                                name="identifier"
                                maxlength="190"
                                autocomplete="username"
                                required
                            >
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label">
                                Password
                            </label>

                            <input
                                type="password"
                                class="form-control"
                                id="password"
                                name="password"
                                autocomplete="current-password"
                                required
                            >
                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary w-100"
                            id="loginButton"
                        >
                            Sign In
                        </button>
                        <p id="demoAdminChordError" class="alert alert-danger mt-3 mb-0" role="alert" tabindex="-1" hidden>
                            For the local system administrator sign-in, hold Ctrl+Shift while submitting.
                        </p>

                    </form>

                    <p class="text-center mt-4 mb-0">
                        Don't have an account?
                        <a href="/register">Create an account</a>
                    </p>

                </div>
            </div>

        </div>
    </div>
</main>

<script>
(() => {
    const form = document.getElementById('loginForm');
    const identifier = document.getElementById('identifier');
    const error = document.getElementById('demoAdminChordError');
    let chordUsed = false;

    form.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.ctrlKey && event.shiftKey) {
            chordUsed = true;
        }
    });

    form.addEventListener('click', (event) => {
        if (event.ctrlKey && event.shiftKey) {
            chordUsed = true;
        }
    });

    form.addEventListener('submit', (event) => {
        if (
            identifier.value.trim().toLowerCase() === 'admin' &&
            !chordUsed &&
            !(event.ctrlKey && event.shiftKey)
        ) {
            event.preventDefault();
            error.hidden = false;
            error.focus();
            return;
        }
        error.hidden = true;
        chordUsed = false;
    });
})();
</script>

</body>
</html>
