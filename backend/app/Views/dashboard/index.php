<?php

declare(strict_types=1);

$totalCount = (int) ($totalCount ?? 0);
$openCount = (int) ($openCount ?? 0);
$inProgressCount = (int) ($inProgressCount ?? 0);
$resolvedCount = (int) ($resolvedCount ?? 0);
$closedCount = (int) ($closedCount ?? 0);

$recentTickets = is_array($recentTickets ?? null)
    ? $recentTickets
    : [];

// Display actual database counts, including zero when no tickets exist.
$statCards = [
    [
        'label' => 'Total Tickets',
        'value' => $totalCount,
        'description' => 'Tickets available to your account',
        'icon' => 'bi-ticket-detailed',
    ],
    [
        'label' => 'Open',
        'value' => $openCount,
        'description' => 'Waiting for attention',
        'icon' => 'bi-inbox',
    ],
    [
        'label' => 'In Progress',
        'value' => $inProgressCount,
        'description' => 'Currently being handled',
        'icon' => 'bi-arrow-repeat',
    ],
    [
        'label' => 'Resolved',
        'value' => $resolvedCount,
        'description' => 'Marked as resolved',
        'icon' => 'bi-check2-circle',
    ],
];

$queueItems = [
    'Open' => $openCount,
    'In Progress' => $inProgressCount,
    'Resolved' => $resolvedCount,
    'Closed' => $closedCount,
];

$statusClasses = [
    'Open' => 'status-open',
    'In Progress' => 'status-progress',
    'Resolved' => 'status-resolved',
    'Closed' => 'status-closed',
];

$priorityClasses = [
    'Low' => 'priority-low',
    'Medium' => 'priority-medium',
    'High' => 'priority-high',
    'Urgent' => 'priority-urgent',
];
?>

<div class="page-content">

    <div class="page-heading">
        <div>
            <div class="eyebrow">Support Workspace</div>
            <h1>Overview</h1>
            <p class="page-description">
                A summary of the tickets available to your account.
            </p>
        </div>

        <a href="/tickets/new" class="btn-brand">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Create Ticket</span>
        </a>
    </div>

    <?php if (is_string($flashSuccess ?? null) && $flashSuccess !== ''): ?>
        <div class="alert alert-success" role="status">
            <?= e($flashSuccess) ?>
        </div>
    <?php endif; ?>

    <!-- All figures below are derived from persisted ticket records. -->
    <section class="stats-grid" aria-label="Ticket statistics">

        <?php foreach ($statCards as $stat): ?>
            <article class="card stat-card">
                <div class="card-body">

                    <div class="stat-card-top">
                        <span class="stat-label">
                            <?= e($stat['label']) ?>
                        </span>

                        <span class="stat-icon">
                            <i
                                class="bi <?= e($stat['icon']) ?>"
                                aria-hidden="true"
                            ></i>
                        </span>
                    </div>

                    <div class="stat-value">
                        <?= (int) $stat['value'] ?>
                    </div>

                    <p class="stat-description mb-0">
                        <?= e($stat['description']) ?>
                    </p>

                </div>
            </article>
        <?php endforeach; ?>

    </section>

    <div class="dashboard-grid">

        <!-- Recent tickets from MySQL. -->
        <section class="panel">

            <div class="panel-heading">
                <div>
                    <h2>Recent Tickets</h2>
                    <p>
                        Showing <?= count($recentTickets) ?>
                        of <?= $totalCount ?> available tickets
                    </p>
                </div>

                <a href="/tickets" class="text-link">
                    View all
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>

            <div class="table-responsive">
                <table class="table app-table align-middle">

                    <thead>
                        <tr>
                            <th scope="col">Ticket</th>
                            <th scope="col">Requester</th>
                            <th scope="col">Priority</th>
                            <th scope="col">Status</th>
                            <th scope="col">Updated</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($recentTickets === []): ?>
                            <tr>
                                <td colspan="5">
                                    <div class="table-empty-state">
                                        <i class="bi bi-inbox" aria-hidden="true"></i>

                                        <strong>No tickets yet</strong>

                                        <span>
                                            Tickets created in the system will appear here.
                                        </span>

                                        <a href="/tickets/new" class="text-link mt-2">
                                            Create your first ticket
                                            <i
                                                class="bi bi-arrow-right"
                                                aria-hidden="true"
                                            ></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>

                            <?php foreach ($recentTickets as $ticket): ?>
                                <?php
                                $status = (string) ($ticket['status'] ?? '');
                                $priority = (string) ($ticket['priority'] ?? '');

                                $statusClass = $statusClasses[$status]
                                    ?? 'status-default';

                                $priorityClass = $priorityClasses[$priority]
                                    ?? 'priority-medium';
                                ?>

                                <tr>
                                    <td>
                                        <div class="ticket-cell">
                                            <span class="ticket-number">
                                                <?= e($ticket['ticket_number'] ?? '') ?>
                                            </span>

                                            <a
                                                href="/tickets/<?= e($ticket['ticket_number'] ?? '') ?>"
                                                class="ticket-subject"
                                            >
                                                <?= e($ticket['subject'] ?? '') ?>
                                            </a>
                                        </div>
                                    </td>

                                    <td>
                                        <span>
                                            <?= e($ticket['requester'] ?? '') ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="priority-badge <?= e($priorityClass) ?>">
                                            <?= e($priority) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="status-badge <?= e($statusClass) ?>">
                                            <?= e($status) ?>
                                        </span>
                                    </td>

                                    <td class="muted-cell">
                                       <?= e(formatDateTime($ticket['updated_at'] ?? null)) ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>
            </div>

        </section>

        <!-- Queue breakdown from the same real records. -->
        <aside class="panel queue-panel">

            <div class="panel-heading">
                <div>
                    <h2>Ticket Breakdown</h2>
                    <p>Current status distribution</p>
                </div>
            </div>

            <div class="queue-total">
                <span class="queue-total-value">
                    <?= $totalCount ?>
                </span>

                <span class="queue-total-label">
                    Total available tickets
                </span>
            </div>

            <div class="queue-breakdown">

                <?php foreach ($queueItems as $status => $count): ?>
                    <?php
                    $percentage = $totalCount > 0
                        ? (int) round(($count / $totalCount) * 100)
                        : 0;
                    ?>

                    <div>
                        <div class="queue-item-heading">
                            <span><?= e($status) ?></span>
                            <strong><?= $count ?></strong>
                        </div>

                        <div
                            class="progress queue-progress"
                            role="progressbar"
                            aria-label="<?= e($status) ?>"
                            aria-valuenow="<?= $percentage ?>"
                            aria-valuemin="0"
                            aria-valuemax="100"
                        >
                            <div
                                class="progress-bar"
                                style="width: <?= $percentage ?>%;"
                            ></div>
                        </div>

                        <div class="text-secondary small mt-1">
                            <?= $percentage ?>%
                        </div>
                    </div>

                <?php endforeach; ?>

            </div>

            <a href="/tickets" class="queue-footer-link">
                Open ticket workspace
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>

        </aside>

    </div>

</div>