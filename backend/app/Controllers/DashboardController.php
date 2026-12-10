<?php

declare(strict_types=1);

require_once APP_ROOT . '/Core/Database.php';
require_once APP_ROOT . '/Core/Auth.php';
require_once APP_ROOT . '/Models/Ticket.php';

/**
 * Dashboard controller.
 *
 * The dashboard is based on real database tickets rather than
 * the hard-coded development dataset.
 */
class DashboardController
{
    private Ticket $ticketModel;

    public function __construct()
    {
        $this->ticketModel = new Ticket(Database::connection());
    }

    /**
     * Display a database-backed dashboard.
     */
    public function index(): void
    {
        Auth::requireLogin();

        $user = Auth::currentUser();

        if ($user === null) {
            header('Location: /login', true, 303);
            exit;
        }

        // Ticket::listForUser applies the same visibility rules as
        // the ticket list: requesters see their own tickets, while
        // agents and administrators see the shared support queue.
        $allTickets = $this->ticketModel->listForUser($user);

        // Begin with zero counts. These become real database counts
        // as we process the tickets returned by the model.
        $statusCounts = [
            'Open' => 0,
            'In Progress' => 0,
            'Resolved' => 0,
            'Closed' => 0,
        ];

        foreach ($allTickets as $ticket) {
            $status = $ticket['status'] ?? '';

            if (array_key_exists($status, $statusCounts)) {
                $statusCounts[$status]++;
            }
        }

        // The model orders tickets by most recently updated first.
        $recentTickets = array_slice($allTickets, 0, 5);

        // Display a one-time success message if one is present.
        $flashSuccess = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_success']);

        View::render('dashboard/index', [
            'pageTitle' => 'Overview',
            'currentUser' => $user,

            'totalCount' => count($allTickets),
            'openCount' => $statusCounts['Open'],
            'inProgressCount' => $statusCounts['In Progress'],
            'resolvedCount' => $statusCounts['Resolved'],
            'closedCount' => $statusCounts['Closed'],

            'recentTickets' => $recentTickets,
            'flashSuccess' => is_string($flashSuccess)
                ? $flashSuccess
                : null,
        ]);
    }
}