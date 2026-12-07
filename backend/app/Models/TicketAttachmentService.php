<?php

declare(strict_types=1);

final class TicketAttachmentService
{
    private const STORAGE_DIRECTORY = '/var/www/uploads/ticket-attachments';
    private const MAX_FILES = 5;
    private const MAX_FILE_SIZE = 5 * 1024 * 1024;

    private const ALLOWED_TYPES = [
        'pdf' => ['application/pdf'],
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'txt' => ['text/plain'],
    ];

    public function __construct(private PDO $connection)
    {
    }

    /**
     * Validate all uploaded files before creating the ticket.
     *
     * Returns human-readable errors. An empty array means valid.
     */
    public function validateUploads(?array $files): array
    {
        if ($files === null) {
            return [];
        }

        try {
            $entries = $this->entries($files);
        } catch (InvalidArgumentException $exception) {
            return [$exception->getMessage()];
        }

        $selected = array_filter(
            $entries,
            static fn (array $file): bool =>
                $file['error'] !== UPLOAD_ERR_NO_FILE
        );

        if (count($selected) > self::MAX_FILES) {
            return ['Attach no more than five files to one ticket.'];
        }

        $errors = [];
        $finfo = new finfo(FILEINFO_MIME_TYPE);

        foreach ($selected as $file) {
            $name = $file['name'];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = $this->uploadErrorMessage(
                    $file['error'],
                    $name
                );
                continue;
            }

            $temporaryPath = $file['tmp_name'];

            if (
                $temporaryPath === ''
                || !is_uploaded_file($temporaryPath)
                || !is_file($temporaryPath)
            ) {
                $errors[] = "The upload for {$name} could not be verified.";
                continue;
            }

            $actualSize = filesize($temporaryPath);

            if ($actualSize === false || $actualSize < 1) {
                $errors[] = "The file {$name} is empty or could not be read.";
                continue;
            }

            if ($actualSize > self::MAX_FILE_SIZE) {
                $errors[] = "The file {$name} exceeds the 5 MB limit.";
                continue;
            }

            $extension = strtolower(
                pathinfo(str_replace('\\', '/', $name), PATHINFO_EXTENSION)
            );

            if (!isset(self::ALLOWED_TYPES[$extension])) {
                $errors[] =
                    "The file {$name} has an unsupported type. "
                    . 'Allowed types: PDF, PNG, JPG, JPEG and TXT.';
                continue;
            }

            $mimeType = $finfo->file($temporaryPath);

            if (
                !is_string($mimeType)
                || !in_array(
                    $mimeType,
                    self::ALLOWED_TYPES[$extension],
                    true
                )
            ) {
                $errors[] =
                    "The contents of {$name} do not match its file extension.";
            }
        }

        return $errors;
    }

    /**
     * Store validated files and their metadata for a new ticket.
     *
     * If a file or database insert fails, already-moved files are removed
     * and attachment metadata is rolled back.
     */
    public function storeForTicketNumber(
        string $ticketNumber,
        int $uploadedBy,
        ?array $files
    ): int {
        if ($files === null) {
            return 0;
        }

        $errors = $this->validateUploads($files);

        if ($errors !== []) {
            throw new InvalidArgumentException(implode(' ', $errors));
        }

        $entries = array_values(array_filter(
            $this->entries($files),
            static fn (array $file): bool =>
                $file['error'] !== UPLOAD_ERR_NO_FILE
        ));

        if ($entries === []) {
            return 0;
        }

        $ticketQuery = $this->connection->prepare(
            'SELECT id
             FROM tickets
             WHERE ticket_number = :ticket_number
               AND requester_id = :requester_id
               AND deleted_at IS NULL
             LIMIT 1'
        );

        $ticketQuery->execute([
            'ticket_number' => $ticketNumber,
            'requester_id' => $uploadedBy,
        ]);

        $ticketId = $ticketQuery->fetchColumn();

        if ($ticketId === false) {
            throw new RuntimeException(
                'The ticket could not be found for attachment storage.'
            );
        }

        if (
            !is_dir(self::STORAGE_DIRECTORY)
            && !mkdir(self::STORAGE_DIRECTORY, 0750, true)
            && !is_dir(self::STORAGE_DIRECTORY)
        ) {
            throw new RuntimeException('Attachment storage is unavailable.');
        }

        if (!is_writable(self::STORAGE_DIRECTORY)) {
            throw new RuntimeException(
                'Attachment storage is not writable by PHP.'
            );
        }

        $movedPaths = [];
        $this->connection->beginTransaction();

        try {
            $insert = $this->connection->prepare(
                'INSERT INTO ticket_attachments (
                    ticket_id,
                    uploaded_by,
                    original_name,
                    stored_name,
                    mime_type,
                    file_size
                ) VALUES (
                    :ticket_id,
                    :uploaded_by,
                    :original_name,
                    :stored_name,
                    :mime_type,
                    :file_size
                )'
            );

            $finfo = new finfo(FILEINFO_MIME_TYPE);

            foreach ($entries as $file) {
                $source = $file['tmp_name'];

                if (!is_uploaded_file($source)) {
                    throw new RuntimeException(
                        'An uploaded file could not be verified during storage.'
                    );
                }

                $extension = strtolower(
                    pathinfo(
                        str_replace('\\', '/', $file['name']),
                        PATHINFO_EXTENSION
                    )
                );

                $mimeType = $finfo->file($source);

                if (
                    !isset(self::ALLOWED_TYPES[$extension])
                    || !is_string($mimeType)
                    || !in_array(
                        $mimeType,
                        self::ALLOWED_TYPES[$extension],
                        true
                    )
                ) {
                    throw new RuntimeException(
                        'An uploaded file failed its storage validation.'
                    );
                }

                $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
                $destination = self::STORAGE_DIRECTORY . '/' . $storedName;

                if (!move_uploaded_file($source, $destination)) {
                    throw new RuntimeException(
                        'An uploaded file could not be moved into private storage.'
                    );
                }

                $movedPaths[] = $destination;
                chmod($destination, 0640);

                $fileSize = filesize($destination);

                if ($fileSize === false) {
                    throw new RuntimeException(
                        'The stored attachment size could not be determined.'
                    );
                }

                $originalName = $this->safeOriginalName($file['name']);

                $insert->execute([
                    'ticket_id' => (int) $ticketId,
                    'uploaded_by' => $uploadedBy,
                    'original_name' => $originalName,
                    'stored_name' => $storedName,
                    'mime_type' => $mimeType,
                    'file_size' => $fileSize,
                ]);
            }

            $this->connection->commit();

            return count($entries);
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            foreach ($movedPaths as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }

            throw $exception;
        }
    }

    /**
     * Retrieve attachments for an active ticket.
     */
    public function listForTicket(int $ticketId): array
    {
        $statement = $this->connection->prepare(
            'SELECT
                a.id,
                a.original_name,
                a.mime_type,
                a.file_size,
                a.created_at
             FROM ticket_attachments AS a
             INNER JOIN tickets AS t ON t.id = a.ticket_id
             WHERE a.ticket_id = :ticket_id
               AND t.deleted_at IS NULL
             ORDER BY a.created_at ASC, a.id ASC'
        );

        $statement->execute(['ticket_id' => $ticketId]);

        return $statement->fetchAll();
    }

    /**
     * Find an attachment only if the user can access its active ticket.
     */
    public function findForDownload(
        int $attachmentId,
        array $user
    ): ?array {
        $sql = '
            SELECT
                a.id,
                a.ticket_id,
                a.uploaded_by,
                a.original_name,
                a.stored_name,
                a.mime_type,
                a.file_size,
                t.ticket_number,
                t.requester_id
            FROM ticket_attachments AS a
            INNER JOIN tickets AS t ON t.id = a.ticket_id
            WHERE a.id = :attachment_id
              AND t.deleted_at IS NULL';

        $parameters = ['attachment_id' => $attachmentId];

        if (!in_array($user['role'] ?? '', ['agent', 'admin'], true)) {
            $sql .= ' AND t.requester_id = :requester_id';
            $parameters['requester_id'] = (int) $user['id'];
        }

        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);

        $attachment = $statement->fetch();

        return $attachment === false ? null : $attachment;
    }

    /**
     * Resolve only generated filenames within the private storage directory.
     */
    public function storagePath(string $storedName): ?string
    {
        if (
            preg_match(
                '/^[a-f0-9]{32}\.(pdf|png|jpe?g|txt)$/i',
                $storedName
            ) !== 1
        ) {
            return null;
        }

        return self::STORAGE_DIRECTORY . '/' . $storedName;
    }

    private function entries(array $files): array
    {
        foreach (['name', 'tmp_name', 'error', 'size'] as $key) {
            if (!array_key_exists($key, $files)) {
                throw new InvalidArgumentException(
                    'Attachment upload data is incomplete.'
                );
            }
        }

        if (!is_array($files['name'])) {
            $files = [
                'name' => [$files['name']],
                'tmp_name' => [$files['tmp_name']],
                'error' => [$files['error']],
                'size' => [$files['size']],
            ];
        }

        foreach (['tmp_name', 'error', 'size'] as $key) {
            if (!is_array($files[$key])) {
                throw new InvalidArgumentException(
                    'Attachment upload data is invalid.'
                );
            }
        }

        $entries = [];

        foreach ($files['name'] as $index => $name) {
            $error = $files['error'][$index] ?? UPLOAD_ERR_NO_FILE;

            if (!is_string($name) || !is_numeric($error)) {
                throw new InvalidArgumentException(
                    'Attachment upload data is invalid.'
                );
            }

            $temporaryPath = $files['tmp_name'][$index] ?? '';
            $size = $files['size'][$index] ?? 0;

            $entries[] = [
                'name' => $name,
                'tmp_name' => is_string($temporaryPath) ? $temporaryPath : '',
                'error' => (int) $error,
                'size' => is_numeric($size) ? (int) $size : 0,
            ];
        }

        return $entries;
    }

    private function safeOriginalName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';
        $name = trim($name);

        if ($name === '') {
            return 'attachment';
        }

        return substr($name, 0, 255);
    }

    private function uploadErrorMessage(int $error, string $name): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE,
            UPLOAD_ERR_FORM_SIZE => "The file {$name} is too large.",
            UPLOAD_ERR_PARTIAL => "The file {$name} was only partially uploaded.",
            UPLOAD_ERR_NO_TMP_DIR => 'The server temporary upload directory is missing.',
            UPLOAD_ERR_CANT_WRITE => 'The server could not write an uploaded file.',
            UPLOAD_ERR_EXTENSION => 'A server extension stopped an upload.',
            default => "The file {$name} could not be uploaded.",
        };
    }
}
