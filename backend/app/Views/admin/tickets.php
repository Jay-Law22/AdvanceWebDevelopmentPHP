<?php

declare(strict_types=1);

$tickets = is_array($tickets ?? null) ? $tickets : [];
$deletedTickets = is_array($deletedTickets ?? null) ? $deletedTickets : [];
?>

<div class="page-content">

    <div class="page-heading">
        <div>
            <p class="eyebrow">ADMINISTRATION</p>
            <h1>Manage Tickets</h1>
            <p class="page-description">
                Review active tickets and manage the deleted-ticket archive.
                Deleted tickets retain their comments and audit history.
            </p>
        </div>
    </div>

    <?php if (is_string($flashSuccess ?? null) && $flashSuccess !== ''): ?>
        <div class="alert alert-success" role="status">
            <?= e($flashSuccess) ?>
        </div>
    <?php endif; ?>

    <?php if (is_string($flashError ?? null) && $flashError !== ''): ?>
        <div class="alert alert-danger" role="alert">
            <?= e($flashError) ?>
        </div>
    <?php endif; ?>

    <section class="panel mb-4">
        <div class="panel-heading">
            <div>
                <h2>Active Tickets</h2>
                <p>
                    <?= count($tickets) ?>
                    <?= count($tickets) === 1 ? 'ticket' : 'tickets' ?>
                </p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table app-table align-middle">
                <thead>
                    <tr>
                        <th scope="col">Ticket</th>
                        <th scope="col">Requester</th>
                        <th scope="col">Status</th>
                        <th scope="col">Priority</th>
                        <th scope="col">Updated</th>
                        <th scope="col">Administrative Action</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($tickets === []): ?>
                    <tr>
                        <td colspan="6">
                            <div class="table-empty-state">
                                <strong>No active tickets</strong>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tickets as $ticket): ?>
                        <?php
                        $number = (string) ($ticket['ticket_number'] ?? $ticket['id'] ?? '');
                        ?>

                        <tr>
                            <td>
                                <div class="d-flex flex-column gap-1">
                                    <a
                                        class="ticket-number"
                                        href="/tickets/<?= rawurlencode($number) ?>"
                                    >
                                        <?= e($number) ?>
                                    </a>
                                    <span><?= e($ticket['subject'] ?? '') ?></span>
                                </div>
                            </td>

                            <td><?= e($ticket['requester'] ?? '') ?></td>
                            <td><?= e($ticket['status'] ?? '') ?></td>
                            <td><?= e($ticket['priority'] ?? '') ?></td>
                            <td>
                                <?= e($ticket['updated_at'] ?? '—') ?>
                            </td>

                            <td>
                                <form
                                    action="/admin/tickets/delete"
                                    method="post"
                                    onsubmit="return confirm('Move this ticket to the deleted-ticket archive?');"
                                >
                                    <input
                                        type="hidden"
                                        name="_csrf_token"
                                        value="<?= e(csrfToken()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="ticket_number"
                                        value="<?= e($number) ?>"
                                    >

                                    <label
                                        class="form-label small"
                                        for="reason-<?= e($number) ?>"
                                    >
                                        Deletion reason
                                    </label>

                                    <input
                                        type="text"
                                        id="reason-<?= e($number) ?>"
                                        name="reason"
                                        class="form-control form-control-sm mb-2"
                                        maxlength="500"
                                        placeholder="Reason required"
                                        required
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-sm btn-outline-danger"
                                    >
                                        Soft-delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>Deleted-Ticket Archive</h2>
                <p>
                    <?= count($deletedTickets) ?>
                    <?= count($deletedTickets) === 1 ? 'ticket' : 'tickets' ?>
                </p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table app-table align-middle">
                <thead>
                    <tr>
                        <th scope="col">Ticket</th>
                        <th scope="col">Requester</th>
                        <th scope="col">Deleted At</th>
                        <th scope="col">Reason</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($deletedTickets === []): ?>
                    <tr>
                        <td colspan="5">
                            <div class="table-empty-state">
                                <strong>No deleted tickets</strong>
                                <span>Tickets moved to the archive will appear here.</span>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($deletedTickets as $deleted): ?>
                        <?php
                        $number = (string) $deleted['ticket_number'];
                        ?>

                        <tr>
                            <td>
                                <div class="d-flex flex-column gap-1">
                                    <strong><?= e($number) ?></strong>
                                    <span><?= e($deleted['subject'] ?? '') ?></span>
                                </div>
                            </td>

                            <td><?= e($deleted['requester'] ?? '') ?></td>

                            <td>
                                <?= e(formatDateTime($deleted['deleted_at'] ?? null)) ?>
                            </td>

                            <td>
                                <?= e($deleted['deletion_reason'] ?? '') ?>
                            </td>

                            <td>
                                <form
                                    action="/admin/tickets/restore"
                                    method="post"
                                    onsubmit="return confirm('Restore this ticket to the active queue?');"
                                >
                                    <input
                                        type="hidden"
                                        name="_csrf_token"
                                        value="<?= e(csrfToken()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="ticket_number"
                                        value="<?= e($number) ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-sm btn-outline-primary"
                                    >
                                        Restore
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</div>
