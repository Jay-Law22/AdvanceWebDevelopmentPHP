<?php

$navigation = [
    [
        'label' => 'Overview',
        'href' => '/dashboard',
        'icon' => 'bi-grid-1x2',
    ],
    [
        'label' => 'All tickets',
        'href' => '/tickets',
        'icon' => 'bi-ticket-perforated',
    ],
    [
        'label' => 'Create ticket',
        'href' => '/tickets/new',
        'icon' => 'bi-plus-square',
    ],
    [
        'label' => 'Team inbox',
        'href' => '/team',
        'icon' => 'bi-people',
    ],
];
?>

<aside class="app-sidebar" aria-label="Main navigation">
    <a href="/dashboard" class="sidebar-brand">
        <span class="brand-mark">
            <i class="bi bi-life-preserver" aria-hidden="true"></i>
        </span>

        <span class="brand-copy">
            <span class="brand-name">HelpDesk Lite</span>
            <span class="brand-subtitle">Support workspace</span>
        </span>
    </a>

    <div class="sidebar-section-label">Workspace</div>

    <nav class="sidebar-navigation">
        <?php foreach ($navigation as $item): ?>
            <?php
            $isActive = $currentPath === $item['href'];

            // Ticket details should still highlight All Tickets.
            if (
                $item['href'] === '/tickets' &&
                str_starts_with($currentPath, '/tickets/') &&
                $currentPath !== '/tickets/new'
            ) {
                $isActive = true;
            }
            ?>

            <a
                href="<?= e($item['href']) ?>"
                class="sidebar-link <?= $isActive ? 'active' : '' ?>"
                <?= $isActive ? 'aria-current="page"' : '' ?>
            >
                <i class="bi <?= e($item['icon']) ?>" aria-hidden="true"></i>
                <span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>

                <?php
        $sidebarUser = $currentUser
            ?? (class_exists('Auth') ? Auth::currentUser() : null);

        $currentSidebarPath = parse_url(
            $_SERVER['REQUEST_URI'] ?? '/',
            PHP_URL_PATH
        );
        ?>

        <?php if (($sidebarUser['role'] ?? '') === 'admin'): ?>
            <a
                href="/admin/users"
                class="sidebar-link <?= $currentSidebarPath === '/admin/users' ? 'active' : '' ?>"
            >
                <i class="bi bi-people" aria-hidden="true"></i>
                <span>Manage Users</span>
            </a>
            <a href="/admin/tickets" class="sidebar-link">
            <i class="bi bi-ticket-detailed" aria-hidden="true"></i>
            <span>Manage Tickets</span>
            </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-bottom">
        <div class="workspace-indicator">
            <span class="workspace-dot"></span>
            <span>
                <strong>HelpDesk Lite</strong>
                <small>Support workspace</small>
            </span>
        </div>
    </div>
</aside>