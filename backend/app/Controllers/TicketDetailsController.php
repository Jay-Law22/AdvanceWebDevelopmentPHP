<?php

declare(strict_types=1);

require_once APP_ROOT . '/Core/Database.php';
require_once APP_ROOT . '/Core/Auth.php';
require_once APP_ROOT . '/Models/Ticket.php';
require_once APP_ROOT . '/Models/TicketAttachmentService.php';

class TicketDetailController
{
    private Ticket $ticketModel;
    private TicketAttachmentService $attachmentService;

    public function __construct()
    {
        $connection = Database::connection();

        $this->ticketModel = new Ticket($connection);
        $this->attachmentService = new TicketAttachmentService($connection);
    }

    /**
     * Load the authenticated user or redirect to login.
     */
    private function currentUser(): array
    {
        Auth::requireLogin();

        $user = Auth::currentUser();

        if ($user === null) {
            header('Location: /login', true, 303);
            exit;
        }

        return $user;
    }

    /**
     * Determine whether this account has support permissions.
     */
    private function canManageTickets(array $user): bool
    {
        return in_array(
            $user['role'] ?? '',
            ['agent', 'admin'],
            true
        );
    }

    /**
     * Show one ticket and its visible comments.
     */
    public function show(string $ticketNumber): void
    {
        $user = $this->currentUser();

        $ticket = $this->ticketModel->findByNumberForUser(
            $ticketNumber,
            $user
        );

        if ($ticket === null) {
            http_response_code(404);

            $this->renderPage(
                $user,
                null,
                [],
                [],
                null,
                'Ticket not found or you do not have permission to view it.'
            );

            return;
        }

        // Read one-time messages and remove them from the session.
        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;

        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        $this->renderPage(
            $user,
            $ticket,
            [],
            [],
            is_string($success) ? $success : null,
            is_string($error) ? $error : null
        );
    }

    /**
     * Update ticket status and priority.
     */
    public function update(string $ticketNumber): void
    {
        $user = $this->currentUser();

        $ticket = $this->ticketModel->findByNumberForUser(
            $ticketNumber,
            $user
        );

        if ($ticket === null) {
            http_response_code(404);
            $this->renderPage($user, null, [], [], null,
                'Ticket not found or you do not have permission to view it.');
            return;
        }

        if (!$this->canManageTickets($user)) {
            $_SESSION['flash_error'] =
                'You do not have permission to update this ticket.';

            header('Location: /tickets/' . rawurlencode($ticketNumber), true, 303);
            exit;
        }

        if (!verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            http_response_code(403);

            $this->renderPage(
                $user,
                $ticket,
                ['_form' => 'Security validation failed. Refresh and try again.']
            );

            return;
        }

        $statusValue = $_POST['status'] ?? '';
        $priorityValue = $_POST['priority'] ?? '';

        $formData = [
            'status' => is_string($statusValue) ? $statusValue : '',
            'priority' => is_string($priorityValue) ? $priorityValue : '',
        ];

        $errors = [];

        if (!in_array(
            $formData['status'],
            ['Open', 'In Progress', 'Resolved', 'Closed'],
            true
        )) {
            $errors['status'] = 'Select a valid status.';
        }

        if (!in_array(
            $formData['priority'],
            ['Low', 'Medium', 'High', 'Urgent'],
            true
        )) {
            $errors['priority'] = 'Select a valid priority.';
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->renderPage($user, $ticket, $errors, $formData);
            return;
        }

        $updated = $this->ticketModel->updateStatusAndPriority(
            $ticketNumber,
            (int) $user['id'],
            $formData['status'],
            $formData['priority']
        );

        if (!$updated) {
            http_response_code(404);
            $this->renderPage($user, null, [], [], null,
                'The ticket could not be found.');
            return;
        }

        $_SESSION['flash_success'] =
            "Ticket {$ticketNumber} was updated successfully.";

        header('Location: /tickets/' . rawurlencode($ticketNumber), true, 303);
        exit;
    }

    /**
     * Add a public comment or a support-only internal note.
     */
    public function addComment(string $ticketNumber): void
    {
        $user = $this->currentUser();

        $ticket = $this->ticketModel->findByNumberForUser(
            $ticketNumber,
            $user
        );

        if ($ticket === null) {
            http_response_code(404);
            $this->renderPage($user, null, [], [], null,
                'Ticket not found or you do not have permission to view it.');
            return;
        }

        $redirectUrl = '/tickets/' . rawurlencode($ticketNumber);

        if (!verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            $_SESSION['flash_error'] =
                'Security validation failed. Refresh the page and try again.';

            header('Location: ' . $redirectUrl, true, 303);
            exit;
        }

        $bodyValue = $_POST['body'] ?? '';
        $body = is_string($bodyValue) ? trim($bodyValue) : '';

        if ($body === '' || strlen($body) > 5000) {
            $_SESSION['flash_error'] =
                'A comment is required and must not exceed 5,000 bytes.';

            header('Location: ' . $redirectUrl, true, 303);
            exit;
        }

        $canManage = $this->canManageTickets($user);
        $internalValue = $_POST['is_internal'] ?? '';

        // A requester cannot create an internal note, even if they
        // manually add the checkbox field to a crafted request.
        $isInternal = $canManage && $internalValue === '1';

        $this->ticketModel->addComment(
            (int) $ticket['database_id'],
            (int) $user['id'],
            $body,
            $isInternal
        );

        $_SESSION['flash_success'] = $isInternal
            ? 'Internal note added successfully.'
            : 'Comment added successfully.';

        header('Location: ' . $redirectUrl, true, 303);
        exit;
    }

    /**
     * Assign the ticket to an active agent or administrator.
     */
    public function assign(string $ticketNumber): void
    {
        $user = $this->currentUser();

        $ticket = $this->ticketModel->findByNumberForUser(
            $ticketNumber,
            $user
        );

        if ($ticket === null) {
            http_response_code(404);
            $this->renderPage($user, null, [], [], null,
                'Ticket not found or you do not have permission to view it.');
            return;
        }

        $redirectUrl = '/tickets/' . rawurlencode($ticketNumber);

        if (!$this->canManageTickets($user)) {
            http_response_code(403);

            $_SESSION['flash_error'] =
                'Only support staff can assign tickets.';

            header('Location: ' . $redirectUrl, true, 303);
            exit;
        }

        if (!verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            http_response_code(403);

            $_SESSION['flash_error'] =
                'Security validation failed. Refresh the page and try again.';

            header('Location: ' . $redirectUrl, true, 303);
            exit;
        }

        $rawAssignee = $_POST['assigned_to'] ?? '';

        if (!is_string($rawAssignee)) {
            $_SESSION['flash_error'] = 'Invalid assignee selected.';
            header('Location: ' . $redirectUrl, true, 303);
            exit;
        }

        // An empty selection means remove the current assignment.
        $assigneeId = null;

        if ($rawAssignee !== '') {
            $validatedId = filter_var(
                $rawAssignee,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($validatedId === false) {
                $_SESSION['flash_error'] = 'Invalid assignee selected.';
                header('Location: ' . $redirectUrl, true, 303);
                exit;
            }

            $assigneeId = (int) $validatedId;
        }

        try {
            $assigned = $this->ticketModel->assignTo(
                $ticketNumber,
                (int) $user['id'],
                $assigneeId
            );
        } catch (InvalidArgumentException $exception) {
            $_SESSION['flash_error'] = $exception->getMessage();
            header('Location: ' . $redirectUrl, true, 303);
            exit;
        }

        if (!$assigned) {
            $_SESSION['flash_error'] = 'The ticket could not be assigned.';
            header('Location: ' . $redirectUrl, true, 303);
            exit;
        }

        $_SESSION['flash_success'] = $assigneeId === null
            ? 'Ticket assignment removed.'
            : 'Ticket assigned successfully.';

        header('Location: ' . $redirectUrl, true, 303);
        exit;
    }

    /**
     * Render the shared ticket detail page.
     */
    private function renderPage(
        array $user,
        ?array $ticket,
        array $errors = [],
        array $formData = [],
        ?string $flashSuccess = null,
        ?string $flashError = null
    ): void {
        $canManage = $this->canManageTickets($user);

        $comments = [];
        $assignableUsers = [];
        $attachments = [];

        if ($ticket !== null) {
            $comments = $this->ticketModel->listCommentsForTicket(
                (int) $ticket['database_id'],
                $user
            );

            // Load attachments belonging to this ticket.
            $attachments = $this->attachmentService->listForTicket(
                (int) $ticket['database_id']
            );

            if ($canManage) {
                $assignableUsers = $this->ticketModel->getAssignableUsers();
            }
        }

        View::render('tickets/show', [
            'pageTitle' => $ticket === null
                ? 'Ticket Not Found'
                : 'Ticket ' . $ticket['ticket_number'],
            'currentUser' => $user,
            'ticket' => $ticket,
            'comments' => $comments,
            'attachments' => $attachments,
            'assignableUsers' => $assignableUsers,
            'errors' => $errors,
            'formData' => $formData,
            'flashSuccess' => $flashSuccess,
            'flashError' => $flashError,
            'canManageTickets' => $canManage,
        ]);
    }
}