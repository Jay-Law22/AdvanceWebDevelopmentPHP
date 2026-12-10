<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($pageTitle) ?></title>

    <script>
        try {
            const savedTheme = localStorage.getItem("helpdesk-theme");
            document.documentElement.dataset.theme =
                savedTheme === "dark" ? "dark" : "light";
        } catch {
            document.documentElement.dataset.theme = "light";
        }
    </script>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Geist:wght@100..900&display=swap"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="/assets/css/app.css">
</head>

<body class="auth-page">
    <main class="auth-container">
        <a href="/login" class="auth-brand">
            <span class="brand-mark">
                <i class="bi bi-life-preserver" aria-hidden="true"></i>
            </span>

            <span>
                <strong>HelpDesk Lite</strong>
                <small>Support workspace</small>
            </span>
        </a>

        <?= $content ?>

        <p class="auth-footer">
            HelpDesk Lite
        </p>
    </main>
</body>
</html>