<?php

declare(strict_types=1);

/**
 * Ticket model.
 *
 * All ticket-related SQL is kept here rather than in the views.
 */
class Ticket
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    /**
     * Return tickets visible to the current user.
     *
     * Requesters see their own tickets.
     * Agents and administrators can see all tickets.
     */
    public function listForUser(array $user, array $filters = []): array
    {
        $conditions = ['t.deleted_at IS NULL'];
        $parameters = [];

        $canViewAll = in_array(
            $user['role'] ?? '',
            ['agent', 'admin'],
            true
        );

        // Restrict non-support roles to their own tickets.
        if (!$canViewAll) {
            $conditions[] = 't.requester_id = :requester_id';
            $parameters['requester_id'] = (int) $user['id'];
        }

        // Accept only known status values.
        $allowedStatuses = [
            'Open',
            'In Progress',
            'Resolved',
            'Closed',
        ];

        $status = $filters['status'] ?? '';

        if (
            is_string($status)
            && in_array($status, $allowedStatuses, true)
        ) {
            $conditions[] = 't.status = :status';
            $parameters['status'] = $status;
        }

        // Search supported ticket fields using prepared parameters.
        $query = trim((string) ($filters['query'] ?? ''));

        if ($query !== '') {
            $search = '%' . $query . '%';

            $conditions[] = '(
                t.ticket_number LIKE :search_number
                OR t.subject LIKE :search_subject
                OR requester.name LIKE :search_name
                OR requester.email LIKE :search_email
                OR t.category LIKE :search_category
            )';

            $parameters['search_number'] = $search;
            $parameters['search_subject'] = $search;
            $parameters['search_name'] = $search;
            $parameters['search_email'] = $search;
            $parameters['search_category'] = $search;
        }

        $whereClause = $conditions !== []
            ? 'WHERE ' . implode(' AND ', $conditions)
            : '';

        $sql = "
            SELECT
                t.id AS database_id,
                t.ticket_number AS id,
                t.ticket_number,
                t.subject,
                t.description,
                t.category,
                t.priority,
                t.status,
                requester.name AS requester,
                requester.email AS email,
                COALESCE(assignee.name, 'Unassigned') AS assignee,
                DATE_FORMAT(t.updated_at, '%b %e, %Y') AS updated_at,
                t.created_at
            FROM tickets AS t
            INNER JOIN users AS requester
                ON requester.id = t.requester_id
            LEFT JOIN users AS assignee
                ON assignee.id = t.assigned_to
            {$whereClause}
            ORDER BY t.updated_at DESC, t.id DESC
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    /**
     * Find one ticket that the current user is allowed to view.
     *
     * Returning null for an inaccessible ticket avoids exposing
     * another requester's ticket details.
     */
    public function findByNumberForUser(
        string $ticketNumber,
        array $user
    ): ?array {
        $sql = "
            SELECT
                t.id AS database_id,
                t.ticket_number,
                t.requester_id,
                t.assigned_to,
                t.subject,
                t.description,
                t.category,
                t.priority,
                t.status,
                t.created_at,
                t.updated_at,
                requester.name AS requester,
                requester.email AS email,
                COALESCE(assignee.name, 'Unassigned') AS assignee
            FROM tickets AS t
            INNER JOIN users AS requester
                ON requester.id = t.requester_id
            LEFT JOIN users AS assignee
                ON assignee.id = t.assigned_to
            WHERE t.ticket_number = :ticket_number
            AND t.deleted_at IS NULL
        ";

        $parameters = [
            'ticket_number' => $ticketNumber,
        ];

        $canViewAll = in_array(
            $user['role'] ?? '',
            ['agent', 'admin'],
            true
        );

        if (!$canViewAll) {
            $sql .= ' AND t.requester_id = :requester_id';
            $parameters['requester_id'] = (int) $user['id'];
        }

        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);

        $ticket = $statement->fetch();

        return $ticket === false ? null : $ticket;
    }

    /**
     * Create a ticket and return its public ticket number.
     */
    public function create(
        int $requesterId,
        string $subject,
        string $description,
        string $category,
        string $priority
    ): string {
        $this->connection->beginTransaction();

        try {
            // Generate a unique temporary ticket number.
            $temporaryNumber = 'TMP-' . strtoupper(
                bin2hex(random_bytes(8))
            );

            $insert = $this->connection->prepare("
                INSERT INTO tickets (
                    ticket_number,
                    requester_id,
                    subject,
                    description,
                    category,
                    priority,
                    status
                ) VALUES (
                    :ticket_number,
                    :requester_id,
                    :subject,
                    :description,
                    :category,
                    :priority,
                    'Open'
                )
            ");

            $insert->execute([
                'ticket_number' => $temporaryNumber,
                'requester_id' => $requesterId,
                'subject' => $subject,
                'description' => $description,
                'category' => $category,
                'priority' => $priority,
            ]);

            $ticketId = (int) $this->connection->lastInsertId();

            // Derive the public reference from the database-generated ID.
            $ticketNumber = 'HD-' . str_pad(
                (string) $ticketId,
                6,
                '0',
                STR_PAD_LEFT
            );

            $update = $this->connection->prepare("
                UPDATE tickets
                SET ticket_number = :ticket_number
                WHERE id = :id
            ");

            $update->execute([
                'ticket_number' => $ticketNumber,
                'id' => $ticketId,
            ]);

            $this->connection->commit();

            return $ticketNumber;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Update status and priority, and record the change.
     *
     * Call this method only after the controller has confirmed that
     * the current user has permission to manage tickets.
     */
    public function updateStatusAndPriority(
        string $ticketNumber,
        int $actorUserId,
        string $status,
        string $priority
    ): bool {
        $this->connection->beginTransaction();

        try {
            // Lock the row while checking and applying the update.
            $find = $this->connection->prepare("
                SELECT id, status, priority
                FROM tickets
                WHERE ticket_number = :ticket_number
                AND deleted_at IS NULL
                FOR UPDATE
            ");

            $find->execute([
                'ticket_number' => $ticketNumber,
            ]);

            $currentTicket = $find->fetch();

            if ($currentTicket === false) {
                $this->connection->rollBack();
                return false;
            }

            $changes = [];

            if ($currentTicket['status'] !== $status) {
                $changes[] = sprintf(
                    'Status changed from %s to %s',
                    $currentTicket['status'],
                    $status
                );
            }

            if ($currentTicket['priority'] !== $priority) {
                $changes[] = sprintf(
                    'Priority changed from %s to %s',
                    $currentTicket['priority'],
                    $priority
                );
            }

            // Nothing changed, so there is no activity to record.
            if ($changes === []) {
                $this->connection->commit();
                return true;
            }

            $update = $this->connection->prepare("
                UPDATE tickets
                SET status = :status,
                    priority = :priority
                WHERE id = :id
            ");

            $update->execute([
                'status' => $status,
                'priority' => $priority,
                'id' => (int) $currentTicket['id'],
            ]);

            // Record what changed for authorized review.
            $log = $this->connection->prepare("
                INSERT INTO activity_logs (
                    actor_user_id,
                    ticket_id,
                    action_type,
                    details
                ) VALUES (
                    :actor_user_id,
                    :ticket_id,
                    :action_type,
                    :details
                )
            ");

            $log->execute([
                'actor_user_id' => $actorUserId,
                'ticket_id' => (int) $currentTicket['id'],
                'action_type' => 'ticket_updated',
                'details' => implode('; ', $changes),
            ]);

            // Save the ticket update and activity log together.
            $this->connection->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

        /**
     * Retrieve comments for a ticket.
     *
     * Requesters cannot see internal support notes.
     */
    public function listCommentsForTicket(
        int $ticketId,
        array $user
    ): array {
        $sql = "
            SELECT
                c.id,
                c.body,
                c.is_internal,
                c.created_at,
                u.id AS author_id,
                u.name AS author,
                u.role AS author_role
            FROM ticket_comments AS c
            INNER JOIN users AS u
                ON u.id = c.user_id
            INNER JOIN tickets AS t
            ON t.id = c.ticket_id
            WHERE c.ticket_id = :ticket_id
            AND t.deleted_at IS NULL
        ";

        // Only authorized support roles can see internal notes.
        $canViewInternal = in_array(
            $user['role'] ?? '',
            ['agent', 'admin'],
            true
        );

        if (!$canViewInternal) {
            $sql .= ' AND c.is_internal = 0';
        }

        $sql .= ' ORDER BY c.created_at ASC, c.id ASC';

        $statement = $this->connection->prepare($sql);
        $statement->execute([
            'ticket_id' => $ticketId,
        ]);

        return $statement->fetchAll();
    }

    /**
     * Add a public comment or internal note.
     *
     * The controller must verify ticket access and decide whether
     * the current user is allowed to create an internal note.
     */
    public function addComment(
        int $ticketId,
        int $authorUserId,
        string $body,
        bool $isInternal
    ): void {
        $this->connection->beginTransaction();

        $ticketCheck = $this->connection->prepare("
        SELECT id
        FROM tickets
        WHERE id = :ticket_id
        AND deleted_at IS NULL
        FOR UPDATE
        ");

        $ticketCheck->execute([
        'ticket_id' => $ticketId,
        ]);

        if ($ticketCheck->fetchColumn() === false) {
        throw new DomainException(
        'This ticket is unavailable for comments.'
        );
        }

        try {
            $comment = $this->connection->prepare("
                INSERT INTO ticket_comments (
                    ticket_id,
                    user_id,
                    body,
                    is_internal
                ) VALUES (
                    :ticket_id,
                    :user_id,
                    :body,
                    :is_internal
                )
            ");

            $comment->execute([
                'ticket_id' => $ticketId,
                'user_id' => $authorUserId,
                'body' => $body,
                'is_internal' => $isInternal ? 1 : 0,
            ]);

            // Record the event without copying the entire comment
            // into the activity log.
            $log = $this->connection->prepare("
                INSERT INTO activity_logs (
                    actor_user_id,
                    ticket_id,
                    action_type,
                    details
                ) VALUES (
                    :actor_user_id,
                    :ticket_id,
                    :action_type,
                    :details
                )
            ");

            $log->execute([
                'actor_user_id' => $authorUserId,
                'ticket_id' => $ticketId,
                'action_type' => $isInternal
                    ? 'internal_note_added'
                    : 'public_comment_added',
                'details' => $isInternal
                    ? 'An internal note was added.'
                    : 'A public comment was added.',
            ]);

            $this->connection->commit();
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Get active users who can receive ticket assignments.
     */
    public function getAssignableUsers(): array
    {
        $statement = $this->connection->query("
            SELECT id, name, email, role
            FROM users
            WHERE status = 'active'
              AND role IN ('agent', 'admin')
            ORDER BY name ASC
        ");

        return $statement->fetchAll();
    }

    /**
     * Assign a ticket to an active support user, or unassign it.
     *
     * Pass null as the assignee ID to remove an assignment.
     */
    public function assignTo(
        string $ticketNumber,
        int $actorUserId,
        ?int $assigneeId
    ): bool {
        $this->connection->beginTransaction();

        try {
            // Lock the ticket row while this operation is in progress.
            $find = $this->connection->prepare("
                SELECT id, assigned_to
                FROM tickets
                WHERE ticket_number = :ticket_number
                AND deleted_at IS NULL
                FOR UPDATE
            ");

            $find->execute([
                'ticket_number' => $ticketNumber,
            ]);

            $ticket = $find->fetch();

            if ($ticket === false) {
                $this->connection->rollBack();
                return false;
            }

            // An assignee must be an active agent or administrator.
            if ($assigneeId !== null) {
                $findAssignee = $this->connection->prepare("
                    SELECT id, name, role, status
                    FROM users
                    WHERE id = :id
                ");

                $findAssignee->execute([
                    'id' => $assigneeId,
                ]);

                $assignee = $findAssignee->fetch();

                if (
                    $assignee === false
                    || $assignee['status'] !== 'active'
                    || !in_array(
                        $assignee['role'],
                        ['agent', 'admin'],
                        true
                    )
                ) {
                    throw new InvalidArgumentException(
                        'Select an active agent or administrator.'
                    );
                }
            }

            $previousAssignee = $ticket['assigned_to'] !== null
                ? (int) $ticket['assigned_to']
                : null;

            if ($previousAssignee === $assigneeId) {
                $this->connection->commit();
                return true;
            }

            $update = $this->connection->prepare("
                UPDATE tickets
                SET assigned_to = :assigned_to
                WHERE id = :id
            ");

            $update->execute([
                'assigned_to' => $assigneeId,
                'id' => (int) $ticket['id'],
            ]);

            $details = $assigneeId === null
                ? 'Ticket assignment removed.'
                : "Ticket assigned to user ID {$assigneeId}.";

            $log = $this->connection->prepare("
                INSERT INTO activity_logs (
                    actor_user_id,
                    ticket_id,
                    action_type,
                    details
                ) VALUES (
                    :actor_user_id,
                    :ticket_id,
                    'ticket_assigned',
                    :details
                )
            ");

            $log->execute([
                'actor_user_id' => $actorUserId,
                'ticket_id' => (int) $ticket['id'],
                'details' => $details,
            ]);

            $this->connection->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    
    /**
     * Return deleted tickets for the administrator's archive.
     * Normal ticket views must use listForUser() instead.
     */
    public function listDeletedForAdmin(): array
    {
        $statement = $this->connection->query("
            SELECT
                t.id AS database_id,
                t.ticket_number,
                t.subject,
                t.status,
                t.priority,
                t.category,
                t.deleted_at,
                t.deleted_by,
                t.deletion_reason,
                requester.name AS requester
            FROM tickets AS t
            INNER JOIN users AS requester
                ON requester.id = t.requester_id
            WHERE t.deleted_at IS NOT NULL
            ORDER BY t.deleted_at DESC, t.id DESC
        ");

        return $statement->fetchAll();
    }

    /**
     * Soft-delete a ticket and record the action in the audit log.
     */
    public function softDelete(
        string $ticketNumber,
        int $actorUserId,
        string $reason
    ): void {
        $ticketNumber = trim($ticketNumber);
        $reason = trim($reason);

        if ($ticketNumber === '') {
            throw new InvalidArgumentException('A ticket number is required.');
        }

        if ($actorUserId < 1) {
            throw new InvalidArgumentException('Invalid administrator account.');
        }

        $reasonLength = preg_match_all('/./us', $reason, $matches);

        if (
            $reason === ''
            || $reasonLength === false
            || $reasonLength > 500
        ) {
            throw new InvalidArgumentException(
                'Enter a deletion reason of no more than 500 characters.'
            );
        }

        $this->connection->beginTransaction();

        try {
            $find = $this->connection->prepare("
                SELECT id, deleted_at
                FROM tickets
                WHERE ticket_number = :ticket_number
                FOR UPDATE
            ");

            $find->execute([
                'ticket_number' => $ticketNumber,
            ]);

            $ticket = $find->fetch();

            if ($ticket === false) {
                throw new DomainException('The ticket was not found.');
            }

            if ($ticket['deleted_at'] !== null) {
                throw new DomainException(
                    'This ticket has already been deleted.'
                );
            }

            $update = $this->connection->prepare("
                UPDATE tickets
                SET deleted_at = CURRENT_TIMESTAMP,
                    deleted_by = :deleted_by,
                    deletion_reason = :deletion_reason
                WHERE id = :id
                  AND deleted_at IS NULL
            ");

            $update->execute([
                'deleted_by' => $actorUserId,
                'deletion_reason' => $reason,
                'id' => (int) $ticket['id'],
            ]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException(
                    'The ticket could not be marked as deleted.'
                );
            }

            $audit = $this->connection->prepare("
                INSERT INTO admin_audit_logs (
                    actor_user_id,
                    action,
                    entity_type,
                    entity_id,
                    reason
                ) VALUES (
                    :actor_user_id,
                    :action,
                    :entity_type,
                    :entity_id,
                    :reason
                )
            ");

            $audit->execute([
                'actor_user_id' => $actorUserId,
                'action' => 'ticket_soft_deleted',
                'entity_type' => 'ticket',
                'entity_id' => $ticketNumber,
                'reason' => $reason,
            ]);

            $this->connection->commit();
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Restore a soft-deleted ticket and record the action.
     */
    public function restoreDeleted(
        string $ticketNumber,
        int $actorUserId
    ): void {
        $ticketNumber = trim($ticketNumber);

        if ($ticketNumber === '' || $actorUserId < 1) {
            throw new InvalidArgumentException(
                'A valid ticket and administrator are required.'
            );
        }

        $this->connection->beginTransaction();

        try {
            $find = $this->connection->prepare("
                SELECT id
                FROM tickets
                WHERE ticket_number = :ticket_number
                  AND deleted_at IS NOT NULL
                FOR UPDATE
            ");

            $find->execute([
                'ticket_number' => $ticketNumber,
            ]);

            $ticket = $find->fetch();

            if ($ticket === false) {
                throw new DomainException(
                    'The deleted ticket was not found in the archive.'
                );
            }

            $update = $this->connection->prepare("
                UPDATE tickets
                SET deleted_at = NULL,
                    deleted_by = NULL,
                    deletion_reason = NULL
                WHERE id = :id
                  AND deleted_at IS NOT NULL
            ");

            $update->execute([
                'id' => (int) $ticket['id'],
            ]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException(
                    'The ticket could not be restored.'
                );
            }

            $audit = $this->connection->prepare("
                INSERT INTO admin_audit_logs (
                    actor_user_id,
                    action,
                    entity_type,
                    entity_id,
                    reason
                ) VALUES (
                    :actor_user_id,
                    :action,
                    :entity_type,
                    :entity_id,
                    :reason
                )
            ");

            $audit->execute([
                'actor_user_id' => $actorUserId,
                'action' => 'ticket_restored',
                'entity_type' => 'ticket',
                'entity_id' => $ticketNumber,
                'reason' => 'Ticket restored from the deleted-ticket archive.',
            ]);

            $this->connection->commit();
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

}
