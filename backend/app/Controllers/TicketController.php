<?php

declare(strict_types=1);

// Load the database, authentication, and ticket model classes.
require_once APP_ROOT . '/Core/Database.php';
require_once APP_ROOT . '/Core/Auth.php';
require_once APP_ROOT . '/Models/Ticket.php';

class TicketController
{
    private Ticket $ticketModel;

    public function __construct()
    {
        $this->ticketModel = new Ticket(Database::connection());
    }

    /**
     * Display the ticket list using records from MySQL.
     */
    public function index(): void
    {
        Auth::requireLogin();

        $currentUser = Auth::currentUser();

        if ($currentUser === null) {
            header('Location: /login', true, 303);
            exit;
        }

        // Read optional search and status filters from the URL.
        $query = $_GET['q'] ?? '';
        $statusFilter = $_GET['status'] ?? '';

        // Do not accept unexpected array values from query parameters.
        $query = is_string($query) ? trim($query) : '';
        $statusFilter = is_string($statusFilter)
            ? $statusFilter
            : '';

        // Retrieve only tickets this account is allowed to view.
        $tickets = $this->ticketModel->listForUser(
            $currentUser,
            [
                'query' => $query,
                'status' => $statusFilter,
            ]
        );

        // Read and immediately remove the one-time success message.
        $flashSuccess = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_success']);

        View::render('tickets/index', [
            'pageTitle' => 'All Tickets',
            'currentUser' => $currentUser,
            'tickets' => $tickets,
            'query' => $query,
            'search' => $query,
            'statusFilter' => $statusFilter,
            'flashSuccess' => $flashSuccess,
        ]);
    }
}