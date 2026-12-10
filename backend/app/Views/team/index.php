<section class="page-heading">
    <div>
        <p class="eyebrow">SUPPORT OPERATIONS</p>
        <h1>Team inbox</h1>
        <p class="page-description">
            Review support requests, identify unassigned work, and monitor the team queue.
        </p>
    </div>

    <a href="/tickets/new" class="btn btn-brand">
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
        Create ticket
    </a>
</section>

<section class="stats-grid team-stats" aria-label="Team queue statistics">
    <?php foreach ($stats as $stat): ?>
        <?php
        View::partial('components/stat-card', [
            'label' => $stat['label'],
            'value' => $stat['value'],
            'description' => $stat['description'],
            'icon' => $stat['icon'],
        ]);
        ?>
    <?php endforeach; ?>
</section>

<section class="panel team-inbox-panel">
    <div class="panel-heading team-panel-heading">
        <div>
            <h2>Ticket queue</h2>
            <p>
                <?= count($tickets) ?> matching
                <?= count($tickets) === 1 ? 'ticket' : 'tickets' ?>
            </p>
        </div>

    <span class="demo-indicator">
        <span></span>
        Live data
    </span>
    </div>

    <nav class="queue-tabs" aria-label="Ticket queue">
        <?php
        $queueTabs = [
            'all' => 'All tickets',
            'unassigned' => 'Unassigned',
            'assigned' => 'Assigned',
        ];
        ?>

        <?php foreach ($queueTabs as $value => $label): ?>
            <a
                href="/team?<?= e(http_build_query([
                    'queue' => $value,
                    'q' => $query,
                    'status' => $status,
                    'priority' => $priority,
                    'assignee' => $assignee,
                ])) ?>"
                class="queue-tab <?= $queue === $value ? 'active' : '' ?>"
                <?= $queue === $value ? 'aria-current="page"' : '' ?>
            >
                <?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <form method="get" action="/team" class="team-filter-form">
        <input type="hidden" name="queue" value="<?= e($queue) ?>">

        <div class="team-filter-search">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input
                type="search"
                name="q"
                value="<?= e($query) ?>"
                placeholder="Search tickets or requesters..."
                aria-label="Search team tickets"
            >
        </div>

        <select name="status" class="form-select" aria-label="Filter by status">
            <?php
            $statusOptions = [
                '' => 'All statuses',
                'Open' => 'Open',
                'In Progress' => 'In progress',
                'Resolved' => 'Resolved',
                'Closed' => 'Closed',
            ];
            ?>

            <?php foreach ($statusOptions as $value => $label): ?>
                <option
                    value="<?= e($value) ?>"
                    <?= $status === $value ? 'selected' : '' ?>
                >
                    <?= e($label) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="priority" class="form-select" aria-label="Filter by priority">
            <?php
            $priorityOptions = [
                '' => 'All priorities',
                'Low' => 'Low',
                'Medium' => 'Medium',
                'High' => 'High',
                'Urgent' => 'Urgent',
            ];
            ?>

            <?php foreach ($priorityOptions as $value => $label): ?>
                <option
                    value="<?= e($value) ?>"
                    <?= $priority === $value ? 'selected' : '' ?>
                >
                    <?= e($label) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="assignee" class="form-select" aria-label="Filter by assignee">
            <option value="">All assignees</option>

            <?php foreach ($assignees as $name): ?>
                <option
                    value="<?= e($name) ?>"
                    <?= $assignee === $name ? 'selected' : '' ?>
                >
                    <?= e($name) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <div class="team-filter-actions">
            <button type="submit" class="btn btn-brand">
                <i class="bi bi-funnel" aria-hidden="true"></i>
                Filter
            </button>

            <a href="/team" class="btn btn-outline-secondary">Clear</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table app-table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">Ticket</th>
                    <th scope="col">Requester</th>
                    <th scope="col">Assignee</th>
                    <th scope="col">Priority</th>
                    <th scope="col">Status</th>
                    <th scope="col">Updated</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($tickets === []): ?>
                    <tr>
                        <td colspan="6">
                            <div class="table-empty-state">
                                <i class="bi bi-inbox" aria-hidden="true"></i>
                                <strong>No matching tickets</strong>
                                <span>Change your filters or search terms.</span>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tickets as $ticket): ?>
                        <?php $ticketAssignee = $ticket['assignee'] ?? 'Unassigned'; ?>

                        <tr>
                            <td>
                                <div class="ticket-cell">
                                    <a
                                        href="/tickets/<?= rawurlencode($ticket['id']) ?>"
                                        class="ticket-number"
                                    >
                                        <?= e($ticket['id']) ?>
                                    </a>

                                    <a
                                        href="/tickets/<?= rawurlencode($ticket['id']) ?>"
                                        class="ticket-subject"
                                    >
                                        <?= e($ticket['subject']) ?>
                                    </a>
                                </div>
                            </td>

                            <td>
                                <span class="requester-name">
                                    <?= e($ticket['requester']) ?>
                                </span>
                            </td>

                            <td>
                                <span class="assignee-label <?= $ticketAssignee === 'Unassigned' ? 'assignee-unassigned' : '' ?>">
                                    <?php if ($ticketAssignee === 'Unassigned'): ?>
                                        <i class="bi bi-person-dash" aria-hidden="true"></i>
                                    <?php else: ?>
                                        <i class="bi bi-person" aria-hidden="true"></i>
                                    <?php endif; ?>

                                    <?= e($ticketAssignee) ?>
                                </span>
                            </td>

                            <td>
                                <?php
                                View::partial('components/priority-badge', [
                                    'priority' => $ticket['priority'],
                                ]);
                                ?>
                            </td>

                            <td>
                                <?php
                                View::partial('components/status-badge', [
                                    'status' => $ticket['status'],
                                ]);
                                ?>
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

    <div class="team-panel-footer">
    <span>Showing <?= count($tickets) ?> matching tickets</span>
    <span>Open a ticket to view its details and available actions</span>
    </div>
</section>