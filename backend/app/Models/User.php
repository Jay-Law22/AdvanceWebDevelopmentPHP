<?php

declare(strict_types=1);

class User
{
    public function __construct(
        private PDO $connection
    ) {
    }

    // Find an account by email for authentication and duplicate checks.
    public function findByEmail(string $email): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT id, name, email, password_hash, role, status
             FROM users
             WHERE email = :email
             LIMIT 1'
        );

        $statement->execute([
            'email' => strtolower(trim($email)),
        ]);

        $user = $statement->fetch();

        return $user ?: null;
    }

    // Retrieve an active user by ID.
    public function findActiveById(int $id): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT id, name, email, role, status
             FROM users
             WHERE id = :id AND status = :status
             LIMIT 1'
        );

        $statement->execute([
            'id' => $id,
            'status' => 'active',
        ]);

        $user = $statement->fetch();

        return $user ?: null;
    }

    // Create an account with a secure password hash.
    public function create(
        string $name,
        string $email,
        string $password,
        string $role = 'requester'
    ): int {
        $allowedRoles = ['requester', 'agent', 'admin'];

        if (!in_array($role, $allowedRoles, true)) {
            throw new InvalidArgumentException('Invalid account role.');
        }

        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        if ($passwordHash === false) {
            throw new RuntimeException('Unable to hash the password.');
        }

        $statement = $this->connection->prepare(
            'INSERT INTO users (
                name,
                email,
                password_hash,
                role,
                status
            ) VALUES (
                :name,
                :email,
                :password_hash,
                :role,
                :status
            )'
        );

        $statement->execute([
            'name' => trim($name),
            'email' => strtolower(trim($email)),
            'password_hash' => $passwordHash,
            'role' => $role,
            'status' => 'active',
        ]);

        return (int) $this->connection->lastInsertId();
    }

    /**
 * Retrieve account details for the administrator's user-management page.
 *
 * Password hashes are deliberately excluded from the result.
 */
public function listAll(): array
{
    $statement = $this->connection->query("
        SELECT
            id,
            name,
            email,
            role,
            status,
            created_at
        FROM users
        ORDER BY
            CASE role
                WHEN 'admin' THEN 1
                WHEN 'agent' THEN 2
                ELSE 3
            END,
            name ASC
    ");

    return $statement->fetchAll();
}




    /**
     * Activate or deactivate an account and record the action.
     *
     * Account records are retained so existing tickets and comments
     * keep their historical user references.
     */
    public function changeStatus(
        int $targetUserId,
        int $actorUserId,
        string $newStatus
    ): void {
        if (!in_array($newStatus, ['active', 'inactive'], true)) {
            throw new InvalidArgumentException('Invalid account status.');
        }

        if ($targetUserId < 1 || $actorUserId < 1) {
            throw new InvalidArgumentException('Invalid account identifier.');
        }

        if ($targetUserId === $actorUserId && $newStatus === 'inactive') {
            throw new DomainException(
                'You cannot deactivate your own account.'
            );
        }

        $this->connection->beginTransaction();

        try {
            // Lock the target account while checking its current status.
            $targetStatement = $this->connection->prepare(
                'SELECT id, role, status
                 FROM users
                 WHERE id = :id
                 FOR UPDATE'
            );

            $targetStatement->execute(['id' => $targetUserId]);
            $target = $targetStatement->fetch();

            if ($target === false) {
                throw new DomainException('The account was not found.');
            }

            $oldStatus = (string) $target['status'];

            // Treat an unchanged status as a successful no-op.
            if ($oldStatus === $newStatus) {
                $this->connection->commit();
                return;
            }

            if (
                $newStatus === 'inactive'
                && $target['role'] === 'admin'
                && $oldStatus === 'active'
            ) {
                // Lock the active administrator rows before counting them.
                $adminStatement = $this->connection->query(
                    "SELECT id
                     FROM users
                     WHERE role = 'admin'
                       AND status = 'active'
                     FOR UPDATE"
                );

                $activeAdminIds = $adminStatement->fetchAll(PDO::FETCH_COLUMN);

                if (count($activeAdminIds) <= 1) {
                    throw new DomainException(
                        'The last active administrator cannot be deactivated.'
                    );
                }
            }

            $update = $this->connection->prepare(
                'UPDATE users
                 SET status = :status
                 WHERE id = :id'
            );

            $update->execute([
                'status' => $newStatus,
                'id' => $targetUserId,
            ]);

            // The audit record and status change must succeed together.
            $audit = $this->connection->prepare(
                'INSERT INTO admin_audit_logs (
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
                )'
            );

            $audit->execute([
                'actor_user_id' => $actorUserId,
                'action' => $newStatus === 'inactive'
                    ? 'user_deactivated'
                    : 'user_reactivated',
                'entity_type' => 'user',
                'entity_id' => (string) $targetUserId,
                'reason' => sprintf(
                    'Account status changed from %s to %s.',
                    $oldStatus,
                    $newStatus
                ),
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
     * Check whether an administrator account already exists.
     *
     * The role is checked regardless of active/inactive status.
     * Setup must not create another first administrator simply
     * because an existing administrator account is inactive.
     */
    public function hasAdministrator(): bool
    {
    $statement = $this->connection->query("
        SELECT EXISTS (
            SELECT 1
            FROM users
            WHERE role = 'admin'
        )
    ");

    return (bool) $statement->fetchColumn();
    }
}