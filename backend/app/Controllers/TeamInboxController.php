<?php

declare(strict_types=1);

require_once APP_ROOT . '/Core/Database.php';
require_once APP_ROOT . '/Models/Ticket.php';

class TeamInboxController
{
    public function index(): void
    {
        // Enforce access in the backend, not only in the navigation.
        Auth::requireRole(['agent', 'admin']);

        $currentUser = Auth::currentUser();

        if ($currentUser === null) {
            header('Location: /login', true, 302);
            exit;
        }

        $connection = Database::connection();
        $ticketModel = new Ticket($connection);

        // Load real database tickets instead of sample data.
        $allTickets = $ticketModel->listForUser($currentUser);

        // Ensure tickets without an assignee have a consistent label.
        $allTickets = array_map(
            static function (array $ticket): array {
                $assignee = trim((string) ($ticket['assignee'] ?? ''));

                $ticket['assignee'] = $assignee !== ''
                    ? $assignee
                    : 'Unassigned';

                return $ticket;
            },
            $allTickets
        );

        $query = trim((string) ($_GET['q'] ?? ''));
        $queue = (string) ($_GET['queue'] ?? 'all');
        $status = (string) ($_GET['status'] ?? '');
        $priority = (string) ($_GET['priority'] ?? '');
        $assignee = (string) ($_GET['assignee'] ?? '');

        $validQueues = ['all', 'unassigned', 'assigned'];
        $validStatuses = [
            '',
            'Open',
            'In Progress',
            'Resolved',
            'Closed',
        ];
        $validPriorities = [
            '',
            'Low',
            'Medium',
            'High',
            'Urgent',
        ];

        if (!in_array($queue, $validQueues, true)) {
            $queue = 'all';
        }

        if (!in_array($status, $validStatuses, true)) {
            $status = '';
        }

        if (!in_array($priority, $validPriorities, true)) {
            $priority = '';
        }

        $assignees = array_values(array_unique(array_map(
            static fn (array $ticket): string => $ticket['assignee'],
            $allTickets
        )));

        $assignees[] = 'Unassigned';
        $assignees = array_values(array_unique($assignees));

        sort($assignees, SORT_NATURAL | SORT_FLAG_CASE);

        if ($assignee !== '' && !in_array($assignee, $assignees, true)) {
            $assignee = '';
        }

        // Statistics are calculated from the complete ticket dataset.
        $stats = [
            [
                'label' => 'Total tickets',
                'value' => count($allTickets),
                'description' => 'Across all queues',
                'icon' => 'bi-ticket-detailed',
            ],
            [
                'label' => 'Unassigned',
                'value' => count(array_filter(
                    $allTickets,
                    static fn (array $ticket): bool =>
                        $ticket['assignee'] === 'Unassigned'
                )),
                'description' => 'Awaiting assignment',
                'icon' => 'bi-person-exclamation',
            ],
            [
                'label' => 'In progress',
                'value' => count(array_filter(
                    $allTickets,
                    static fn (array $ticket): bool =>
                        ($ticket['status'] ?? '') === 'In Progress'
                )),
                'description' => 'Being worked on',
                'icon' => 'bi-arrow-repeat',
            ],
            [
                'label' => 'Urgent',
                'value' => count(array_filter(
                    $allTickets,
                    static fn (array $ticket): bool =>
                        ($ticket['priority'] ?? '') === 'Urgent'
                        && !in_array(
                            $ticket['status'] ?? '',
                            ['Resolved', 'Closed'],
                            true
                        )
                )),
                'description' => 'Urgent unresolved tickets',
                'icon' => 'bi-exclamation-triangle',
            ],
        ];

        // Apply search and filters to the live ticket records.
        $filteredTickets = array_filter(
            $allTickets,
            static function (array $ticket) use (
                $query,
                $queue,
                $status,
                $priority,
                $assignee
            ): bool {
                $ticketAssignee = $ticket['assignee'];

                $searchText = strtolower(implode(' ', [
                    (string) ($ticket['ticket_number'] ?? $ticket['id'] ?? ''),
                    (string) ($ticket['subject'] ?? ''),
                    (string) ($ticket['requester'] ?? ''),
                    (string) ($ticket['category'] ?? ''),
                    $ticketAssignee,
                ]));

                $matchesQuery = $query === ''
                    || str_contains($searchText, strtolower($query));

                $matchesQueue = match ($queue) {
                    'unassigned' => $ticketAssignee === 'Unassigned',
                    'assigned' => $ticketAssignee !== 'Unassigned',
                    default => true,
                };

                $matchesStatus = $status === ''
                    || ($ticket['status'] ?? '') === $status;

                $matchesPriority = $priority === ''
                    || ($ticket['priority'] ?? '') === $priority;

                $matchesAssignee = $assignee === ''
                    || $ticketAssignee === $assignee;

                return $matchesQuery
                    && $matchesQueue
                    && $matchesStatus
                    && $matchesPriority
                    && $matchesAssignee;
            }
        );

        View::render('team/index', [
            'pageTitle' => 'Team Inbox | HelpDesk Lite',
            'currentPath' => '/team',
            'stats' => $stats,
            'tickets' => array_values($filteredTickets),
            'query' => $query,
            'queue' => $queue,
            'status' => $status,
            'priority' => $priority,
            'assignee' => $assignee,
            'assignees' => $assignees,
        ]);
    }
}

