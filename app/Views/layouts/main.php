<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#10233f">
    <title><?= e($pageTitle ?? 'EBursary Management System') ?></title>
    <link rel="stylesheet" href="/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-content">
            <a class="brand" href="/" aria-label="EBursary Management System home">
                <span class="brand-mark" aria-hidden="true">E</span>
                <span class="brand-name">EBursary <span>Management System</span></span>
            </a>
            <span class="project-label">Academic demonstration</span>
        </div>
    </header>

    <main>
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="container footer-content">
            <span>EBursary Management System</span>
            <span>National Electronic Bursary Application and Management Platform</span>
        </div>
    </footer>
</body>
</html>
