<div class="table-responsive">
    <table class="table app-table align-middle mb-0">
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
            <?php if (empty($tickets)): ?>
                <tr>
                    <td colspan="5">
                        <div class="table-empty-state">
                            <i class="bi bi-inbox" aria-hidden="true"></i>
                            <strong>No tickets found</strong>
                            <span>Try changing your search or filters.</span>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($tickets as $ticket): ?>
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