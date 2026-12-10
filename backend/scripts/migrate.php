<?php

declare(strict_types=1);

/**
 * This script must only be executed from the command line.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only run from the command line.\n");
}

define('APP_ROOT', dirname(__DIR__) . '/app');

require_once APP_ROOT . '/Core/Database.php';

try {
    $pdo = Database::connection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS schema_migrations (
            version VARCHAR(190) NOT NULL PRIMARY KEY,
            applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $tableExists = static function (PDO $pdo, string $table): bool {
        $statement = $pdo->prepare(
            'SELECT COUNT(*)
             FROM information_schema.tables
             WHERE table_schema = DATABASE()
               AND table_name = :table_name'
        );

        $statement->execute(['table_name' => $table]);

        return (int) $statement->fetchColumn() > 0;
    };

    if (!$tableExists($pdo, 'users') || !$tableExists($pdo, 'tickets')) {
        throw new RuntimeException(
            'The base database schema is missing. Initialize database/schema.sql first.'
        );
    }

    $columnExists = static function (
        PDO $pdo,
        string $table,
        string $column
    ): bool {
        $statement = $pdo->prepare(
            'SELECT COUNT(*)
             FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = :table_name
               AND column_name = :column_name'
        );

        $statement->execute([
            'table_name' => $table,
            'column_name' => $column,
        ]);

        return (int) $statement->fetchColumn() > 0;
    };

    $ticketColumns = [
        'deleted_at' => 'DATETIME NULL DEFAULT NULL',
        'deleted_by' => 'BIGINT UNSIGNED NULL DEFAULT NULL',
        'deletion_reason' => 'VARCHAR(500) NULL DEFAULT NULL',
    ];

    foreach ($ticketColumns as $column => $definition) {
        if (!$columnExists($pdo, 'tickets', $column)) {
            $pdo->exec(
                "ALTER TABLE tickets ADD COLUMN {$column} {$definition}"
            );

            echo "Added tickets.{$column}\n";
        }
    }

    $indexCheck = $pdo->prepare(
        'SELECT COUNT(*)
         FROM information_schema.statistics
         WHERE table_schema = DATABASE()
           AND table_name = :table_name
           AND index_name = :index_name'
    );

    $indexCheck->execute([
        'table_name' => 'tickets',
        'index_name' => 'idx_tickets_deleted_at',
    ]);

    if ((int) $indexCheck->fetchColumn() === 0) {
        $pdo->exec(
            'CREATE INDEX idx_tickets_deleted_at ON tickets (deleted_at)'
        );
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS admin_audit_logs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            actor_user_id BIGINT UNSIGNED NOT NULL,
            action VARCHAR(100) NOT NULL,
            entity_type VARCHAR(40) NOT NULL,
            entity_id VARCHAR(100) NOT NULL,
            reason VARCHAR(500) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_admin_audit_actor (actor_user_id),
            INDEX idx_admin_audit_entity (entity_type, entity_id),
            INDEX idx_admin_audit_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS ticket_attachments (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            ticket_id BIGINT UNSIGNED NOT NULL,
            uploaded_by BIGINT UNSIGNED NOT NULL,
            original_name VARCHAR(255) NOT NULL,
            stored_name VARCHAR(255) NOT NULL,
            mime_type VARCHAR(100) NOT NULL,
            file_size BIGINT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

            UNIQUE KEY uq_ticket_attachments_stored_name (stored_name),
            INDEX idx_ticket_attachments_ticket (ticket_id),
            INDEX idx_ticket_attachments_uploader (uploaded_by),

            CONSTRAINT fk_ticket_attachments_ticket
                FOREIGN KEY (ticket_id) REFERENCES tickets(id)
                ON DELETE RESTRICT,

            CONSTRAINT fk_ticket_attachments_uploader
                FOREIGN KEY (uploaded_by) REFERENCES users(id)
                ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $recordMigration = $pdo->prepare(
        'INSERT IGNORE INTO schema_migrations (version) VALUES (:version)'
    );

    foreach ([
        '20261026_001_admin_record_controls',
        '20261027_001_ticket_attachments',
    ] as $version) {
        $recordMigration->execute(['version' => $version]);
    }

    echo "HelpDesk Lite database schema is ready.\n";
} catch (Throwable $exception) {
    error_log(
        'HelpDesk Lite migration failed: ' . $exception->getMessage()
    );

    fwrite(
        STDERR,
        'Database migration failed. Check the backend logs.' . PHP_EOL
    );

    exit(1);
}
