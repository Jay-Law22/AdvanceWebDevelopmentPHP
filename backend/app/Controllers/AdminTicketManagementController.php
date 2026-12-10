<?php

declare(strict_types=1);

require_once APP_ROOT . '/Core/Database.php';
require_once APP_ROOT . '/Core/Auth.php';
require_once APP_ROOT . '/Models/Ticket.php';

class AdminTicketManagementController
{
    private Ticket $ticketModel;

    public function __construct()
    {
        $this->ticketModel = new Ticket(Database::connection());
    }

    private function requireAdministrator(): array
    {
        Auth::requireRole(['admin']);

        $admin = Auth::currentUser();

        if ($admin === null) {
            header('Location: /login', true, 303);
            exit;
        }

        return $admin;
    }

    /**
     * Display active tickets and the deleted-ticket archive.
     */
    public function index(): void
    {
        $admin = $this->requireAdministrator();

        $success = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;

        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        $activeTickets = $this->ticketModel->listForUser($admin);
        $deletedTickets = $this->ticketModel->listDeletedForAdmin();

        View::render('admin/tickets', [
            'pageTitle' => 'Manage Tickets',
            'currentPath' => '/admin/tickets',
            'currentUser' => $admin,
            'tickets' => $activeTickets,
            'deletedTickets' => $deletedTickets,
            'flashSuccess' => is_string($success) ? $success : null,
            'flashError' => is_string($flashError) ? $flashError : null,
        ]);
    }

    /**
     * Soft-delete an active ticket.
     */
    public function delete(): void
    {
        $admin = $this->requireAdministrator();

        if (!verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            $_SESSION['flash_error'] =
                'Security validation failed. Refresh the page and try again.';

            header('Location: /admin/tickets', true, 303);
            exit;
        }

        $numberValue = $_POST['ticket_number'] ?? '';
        $reasonValue = $_POST['reason'] ?? '';

        $ticketNumber = is_string($numberValue)
            ? trim($numberValue)
            : '';

        $reason = is_string($reasonValue)
            ? trim($reasonValue)
            : '';

        // Use PCRE to count Unicode characters without requiring mbstring.
        $reasonLength = preg_match_all('/./us', $reason, $matches);

        if (
            $ticketNumber === ''
            || strlen($ticketNumber) > 20
            || $reason === ''
            || $reasonLength === false
            || $reasonLength > 500
        ) {
            $_SESSION['flash_error'] =
                'Provide a valid ticket number and a deletion reason '
                . 'of no more than 500 characters.';

            header('Location: /admin/tickets', true, 303);
            exit;
        }

        try {
            $this->ticketModel->softDelete(
                $ticketNumber,
                (int) $admin['id'],
                $reason
            );

            $_SESSION['flash_success'] =
                "Ticket {$ticketNumber} was moved to the deleted-ticket archive.";
        } catch (DomainException | InvalidArgumentException $exception) {
            $_SESSION['flash_error'] = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log(
                'Administrator ticket deletion failed: '
                . $exception->getMessage()
            );

            $_SESSION['flash_error'] =
                'The ticket could not be deleted. Please try again.';
        }

        header('Location: /admin/tickets', true, 303);
        exit;
    }

    /**
     * Restore a ticket from the deleted-ticket archive.
     */
    public function restore(): void
    {
        $admin = $this->requireAdministrator();

        if (!verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            $_SESSION['flash_error'] =
                'Security validation failed. Refresh the page and try again.';

            header('Location: /admin/tickets', true, 303);
            exit;
        }

        $numberValue = $_POST['ticket_number'] ?? '';

        $ticketNumber = is_string($numberValue)
            ? trim($numberValue)
            : '';

        if ($ticketNumber === '' || strlen($ticketNumber) > 20) {
            $_SESSION['flash_error'] = 'Invalid ticket number.';
            header('Location: /admin/tickets', true, 303);
            exit;
        }

        try {
            $this->ticketModel->restoreDeleted(
                $ticketNumber,
                (int) $admin['id']
            );

            $_SESSION['flash_success'] =
                "Ticket {$ticketNumber} was restored successfully.";
        } catch (DomainException | InvalidArgumentException $exception) {
            $_SESSION['flash_error'] = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log(
                'Administrator ticket restoration failed: '
                . $exception->getMessage()
            );

            $_SESSION['flash_error'] =
                'The ticket could not be restored. Please try again.';
        }

        header('Location: /admin/tickets', true, 303);
        exit;
    }
}
