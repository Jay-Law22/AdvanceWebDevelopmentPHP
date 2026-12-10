<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($pageTitle) ?></title>

    <!-- Apply the saved theme before rendering the page to reduce flashing. -->
    <script>
        try {
            const theme = localStorage.getItem("helpdesk-theme");
            document.documentElement.dataset.theme =
                theme === "dark" ? "dark" : "light";
        } catch {
            document.documentElement.dataset.theme = "light";
        }
    </script>

    <!-- Bootstrap supplies the responsive grid and standard UI components. -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
        crossorigin="anonymous"
    >

    <!-- Bootstrap Icons for consistent interface icons. -->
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

<body>
    <div class="app-shell" data-app-shell>

        <?php
        View::partial('partials/sidebar', [
            'currentPath' => $currentPath,
        ]);
        ?>

        <button
            type="button"
            class="sidebar-backdrop"
            data-sidebar-backdrop
            aria-label="Close navigation"
        ></button>

        <div class="app-main">
            <?php View::partial('partials/header'); ?>

            <main class="page-content" id="main-content">
                <?= $content ?>
            </main>
        </div>
    </div>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"
    ></script>

    <script src="/assets/js/app.js"></script>
</body>
</html>