<?php

declare(strict_types=1);

// Load the classes required by this controller.
require_once APP_ROOT . '/Core/Database.php';
require_once APP_ROOT . '/Core/Auth.php';
require_once APP_ROOT . '/Models/Ticket.php';
require_once APP_ROOT . '/Core/EmailService.php';
require_once APP_ROOT . '/Models/TicketAttachmentService.php';

class CreateTicketController
{
    private Ticket $ticketModel;

    /**
     * Use the shared database connection.
     */
    public function __construct()
    {
        $connection = Database::connection();

        $this->ticketModel = new Ticket($connection);
        $this->attachmentService = new TicketAttachmentService($connection);
    }

    /**
     * Display the ticket form and process valid submissions.
     */
    public function create(): void
    {
        // A ticket must always be submitted by an authenticated user.
        Auth::requireLogin();

        $currentUser = Auth::currentUser();

        if ($currentUser === null) {
            header('Location: /login', true, 303);
            exit;
        }

        // Default values make the form render safely on first load.
        $formData = [
            'subject' => '',
            'category' => '',
            'priority' => 'Medium',
            'description' => '',
        ];

        $errors = [];
        $csrfValid = true;

        // Process data only when the form is submitted.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach ($formData as $field => $defaultValue) {
                $submittedValue = $_POST[$field] ?? $defaultValue;

                // Ignore unexpected array values from manipulated requests.
                $formData[$field] = is_string($submittedValue)
                    ? trim($submittedValue)
                    : $defaultValue;
            }

            // Validate the anti-CSRF token before accepting the request.
            $csrfValid = verifyCsrfToken(
                $_POST['_csrf_token'] ?? null
            );

            if (!$csrfValid) {
                $errors['_form'] =
                    'Your form session has expired. Refresh the page and try again.';

                http_response_code(403);
            } else {
                // Validate the subject.
                if ($formData['subject'] === '') {
                    $errors['subject'] = 'Enter a ticket subject.';
                } elseif (strlen($formData['subject']) > 180) {
                    $errors['subject'] =
                        'The subject must not exceed 180 characters.';
                }

                // Only accept known ticket categories.
                $allowedCategories = [
                    'Account Access',
                    'Hardware',
                    'Software',
                    'Network',
                    'Email',
                    'Other',
                ];

                if (!in_array(
                    $formData['category'],
                    $allowedCategories,
                    true
                )) {
                    $errors['category'] =
                        'Select a valid ticket category.';
                }

                // Only accept values permitted by the ticket schema.
                $allowedPriorities = [
                    'Low',
                    'Medium',
                    'High',
                    'Urgent',
                ];

                if (!in_array(
                    $formData['priority'],
                    $allowedPriorities,
                    true
                )) {
                    $errors['priority'] =
                        'Select a valid ticket priority.';
                }

                // Validate the issue description.
                if ($formData['description'] === '') {
                    $errors['description'] =
                        'Describe the problem you are experiencing.';
                } elseif (strlen($formData['description']) > 10000) {
                    $errors['description'] =
                        'The description must not exceed 10,000 bytes.';
                }

                $uploadErrors = $this->attachmentService->validateUploads(
                isset($_FILES['attachments']) && is_array($_FILES['attachments'])
                ? $_FILES['attachments']
                : null
                );

                if ($uploadErrors !== []) {
                $errors['attachments'] = implode(' ', $uploadErrors);
                }
            }

            // Do not insert anything when validation fails.
            if ($errors === [] && $csrfValid) {
                // Use the account ID from the authenticated session.
                // Never trust a requester_id submitted in a form.
                $ticketNumber = $this->ticketModel->create(
                    (int) $currentUser['id'],
                    $formData['subject'],
                    $formData['description'],
                    $formData['category'],
                    $formData['priority']
                );

                $attachmentWarning = false;

                try {
                $this->attachmentService->storeForTicketNumber(
                $ticketNumber,
                (int) $currentUser['id'],
                isset($_FILES['attachments']) && is_array($_FILES['attachments'])
                ? $_FILES['attachments']
                : null
                );
                } catch (Throwable $exception) {
                // Keep the technical details out of the user-facing response.
                error_log(
                'Ticket attachment storage failed for '
                . $ticketNumber . ': '
                . $exception->getMessage()
                );

                $attachmentWarning = true;
                }

                // The model has committed the ticket to MySQL before returning.
                // A notification failure must not undo the ticket or block the redirect.
                (new EmailService())->sendTicketCreatedEmail(
                    (string) $currentUser['name'],
                    (string) $currentUser['email'],
                    $ticketNumber,
                    $formData['subject'],
                    $formData['category'],
                    $formData['priority'],
                    $formData['description'],
                    'Open'
                );

                // Store a one-time success message for the next page.
                $_SESSION['flash_success'] = $attachmentWarning
                    ? "Ticket {$ticketNumber} was created, but its attachments could not be saved. Please contact support and quote this ticket number."
                    : "Ticket {$ticketNumber} was created successfully.";

                // POST/Redirect/GET prevents accidental resubmission
                // when the user refreshes the ticket list.
                header('Location: /tickets', true, 303);
                exit;
            } elseif ($csrfValid) {
                http_response_code(422);
            }
        }

        // Render the existing application layout and ticket form.
        View::render('tickets/create', [
            'pageTitle' => 'Create Ticket',
            'currentUser' => $currentUser,
            'formData' => $formData,
            'errors' => $errors,
        ]);
    }

    private TicketAttachmentService $attachmentService;
}