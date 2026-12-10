<header class="app-header">
    <div class="header-left">
        <button
            type="button"
            class="icon-button sidebar-toggle"
            data-sidebar-toggle
            aria-label="Toggle navigation"
        >
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>

        <form action="/tickets" method="get" class="header-search">
            <i class="bi bi-search" aria-hidden="true"></i>

            <input
                type="search"
                name="q"
                placeholder="Search tickets..."
                aria-label="Search tickets"
            >

            <kbd>Enter</kbd>
        </form>
    </div>

    <div class="header-actions">

        <a
        href="http://localhost:8081/"
        class="icon-button"
        data-documentation-link
        aria-label="Open project documentation"
        title="Project documentation"
        target="_blank"
        rel="noopener noreferrer"
        >
        <i class="bi bi-book" aria-hidden="true"></i>
        </a>

        <button
            type="button"
            class="icon-button"
            data-theme-toggle
            aria-label="Toggle light or dark theme"
            title="Toggle theme"
        >
            <i class="bi bi-moon-stars" aria-hidden="true"></i>
        </button>

        <a href="/tickets/new" class="btn btn-brand">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>New ticket</span>
        </a>

                <?php
        // Get the authenticated user for the header.
        $headerUser = $currentUser
            ?? (class_exists('Auth') ? Auth::currentUser() : null);

        // Convert internal role values to user-friendly labels.
        $roleLabels = [
            'requester' => 'Requester',
            'agent' => 'Support Agent',
            'admin' => 'Administrator',
        ];

        $headerRole = is_array($headerUser)
            ? ($roleLabels[$headerUser['role'] ?? ''] ?? 'User')
            : 'Guest';
        ?>

        <?php if (is_array($headerUser)): ?>
            <div class="header-user-summary">
                <div class="header-user-copy">
                    <span class="header-user-name">
                        <?= e($headerUser['name'] ?? 'User') ?>
                    </span>

                    <span class="header-user-role">
                        <?= e($headerRole) ?>
                    </span>
                </div>

                <span
                    class="header-role-indicator"
                    title="<?= e($headerRole) ?>"
                    aria-label="<?= e($headerRole) ?>"
                >
                    <?php if (($headerUser['role'] ?? '') === 'admin'): ?>
                        <i class="bi bi-shield-check" aria-hidden="true"></i>
                    <?php elseif (($headerUser['role'] ?? '') === 'agent'): ?>
                        <i class="bi bi-headset" aria-hidden="true"></i>
                    <?php else: ?>
                        <i class="bi bi-person" aria-hidden="true"></i>
                    <?php endif; ?>
                </span>
            </div>
        <?php endif; ?>

        <form action="/logout" method="post" class="header-logout-form">
        <input
        type="hidden"
        name="_csrf_token"
        value="<?= e(csrfToken()) ?>"
        >

        <button
        type="submit"
        class="icon-button"
        aria-label="Sign out"
        title="Sign out"
        >
        <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
        </button>
        </form>
    </div>
</header>