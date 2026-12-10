<?php

declare(strict_types=1);

require_once APP_ROOT . '/Core/Database.php';
require_once APP_ROOT . '/Core/Auth.php';
require_once APP_ROOT . '/Models/TicketAttachmentService.php';

class TicketAttachmentController
{
    private TicketAttachmentService $attachmentService;

    public function __construct()
    {
        $this->attachmentService = new TicketAttachmentService(
            Database::connection()
        );
    }

    /**
     * Download an attachment only when the signed-in user can access
     * its active ticket.
     */
    public function download(int $attachmentId): void
    {
        Auth::requireLogin();

        $user = Auth::currentUser();

        if ($user === null) {
            header('Location: /login', true, 303);
            exit;
        }

        if ($attachmentId < 1) {
            http_response_code(404);
            echo 'Attachment not found.';
            return;
        }

        $attachment = $this->attachmentService->findForDownload(
            $attachmentId,
            $user
        );

        if ($attachment === null) {
            http_response_code(404);
            echo 'Attachment not found.';
            return;
        }

        $path = $this->attachmentService->storagePath(
            (string) $attachment['stored_name']
        );

        $storageRoot = realpath('/var/www/uploads/ticket-attachments');
        $realPath = $path !== null ? realpath($path) : false;

        // Prevent path traversal and reject missing files.
        if (
            $storageRoot === false
            || $realPath === false
            || dirname($realPath) !== $storageRoot
            || !is_file($realPath)
            || !is_readable($realPath)
        ) {
            error_log(
                'Ticket attachment missing or inaccessible: '
                . $attachmentId
            );

            http_response_code(404);
            echo 'Attachment not found.';
            return;
        }

        $originalName = (string) $attachment['original_name'];
        $fallbackName = preg_replace(
            '/[^A-Za-z0-9._-]/',
            '_',
            $originalName
        ) ?: 'attachment';

        header('Content-Type: application/octet-stream');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header(
            'Content-Disposition: attachment; filename="'
            . $fallbackName
            . '"; filename*=UTF-8\'\''
            . rawurlencode($originalName)
        );

        $size = filesize($realPath);

        if ($size !== false) {
            header('Content-Length: ' . $size);
        }

        readfile($realPath);
        exit;
    }
}
