<?php

declare(strict_types=1);

// Keep the filters safe and predictable.
$query = is_string($query ?? null) ? $query : '';

$statusFilter = is_string($statusFilter ?? null)
    ? $statusFilter
    : '';

$tickets = is_array($tickets ?? null) ? $tickets : [];

$statuses = [
    'Open',
    'In Progress',
    'Resolved',
    'Closed',
];

// Map status values to the CSS classes already used by the application.
$statusClasses = [
    'Open' => 'status-open',
    'In Progress' => 'status-progress',
    'Resolved' => 'status-resolved',
    'Closed' => 'status-closed',
];

// Map priority values to the existing priority badge classes.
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
            <h1>All Tickets</h1>
            <p class="page-description">
                Search and review support requests.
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

    <section class="panel">

        <div class="panel-heading">
            <div>
                <h2>Ticket Records</h2>
                <p>
                    <?= count($tickets) ?>
                    <?= count($tickets) === 1 ? 'ticket' : 'tickets' ?>
                    found
                </p>
            </div>
        </div>

        <form action="/tickets" method="get" class="px-3 pb-3">
            <div class="row g-2 align-items-end">

                <div class="col-12 col-md">
                    <label for="ticket-search" class="form-label">
                        Search tickets
                    </label>

                    <input
                        type="search"
                        id="ticket-search"
                        name="q"
                        class="form-control"
                        value="<?= e($query) ?>"
                        placeholder="Ticket number, subject, requester..."
                    >
                </div>

                <div class="col-12 col-md-3">
                    <label for="ticket-status" class="form-label">
                        Status
                    </label>

                    <select
                        id="ticket-status"
                        name="status"
                        class="form-select"
                    >
                        <option value="">All statuses</option>

                        <?php foreach ($statuses as $status): ?>
                            <option
                                value="<?= e($status) ?>"
                                <?= $statusFilter === $status ? 'selected' : '' ?>
                            >
                                <?= e($status) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-outline-secondary">
                        <i class="bi bi-search me-1" aria-hidden="true"></i>
                        Search
                    </button>

                    <a href="/tickets" class="btn btn-outline-secondary">
                        Clear
                    </a>
                </div>

            </div>
        </form>

        <div class="table-responsive">
            <table class="table app-table align-middle">

                <thead>
                    <tr>
                        <th scope="col">Ticket</th>
                        <th scope="col">Requester</th>
                        <th scope="col">Category</th>
                        <th scope="col">Priority</th>
                        <th scope="col">Status</th>
                        <th scope="col">Last Updated</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($tickets === []): ?>
                        <tr>
                            <td colspan="6">
                                <div class="table-empty-state">
                                    <i class="bi bi-inbox" aria-hidden="true"></i>
                                    <strong>No tickets found</strong>
                                    <span>
                                        Try a different search or create a new ticket.
                                    </span>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>

                        <?php foreach ($tickets as $ticket): ?>
                            <?php
                            $status = $ticket['status'] ?? '';
                            $priority = $ticket['priority'] ?? '';

                            $statusClass = $statusClasses[$status]
                                ?? 'status-default';

                            $priorityClass = $priorityClasses[$priority]
                                ?? 'priority-medium';
                            ?>

                            <tr>
                                <td>
                                    <div class="ticket-cell">
                                        <span class="ticket-number">
                                            <?= e($ticket['ticket_number'] ?? $ticket['id'] ?? '') ?>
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
                                    <div class="d-flex flex-column gap-1">
                                        <span>
                                            <?= e($ticket['requester'] ?? '') ?>
                                        </span>
                                        <span class="requester-name">
                                            <?= e($ticket['email'] ?? '') ?>
                                        </span>
                                    </div>
                                </td>

                                <td class="muted-cell">
                                    <?= e($ticket['category'] ?? '') ?>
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
</div>