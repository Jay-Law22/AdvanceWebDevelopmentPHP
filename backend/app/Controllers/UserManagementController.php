<?php

declare(strict_types=1);

require_once APP_ROOT . '/Core/Database.php';
require_once APP_ROOT . '/Core/Auth.php';
require_once APP_ROOT . '/Models/User.php';

/**
 * User management for administrators.
 *
 * Public registration continues to create requesters only.
 * This controller provides a separate way to create support agents.
 */
class UserManagementController
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User(Database::connection());
    }

    /**
     * Require the administrator role before accessing this feature.
     */
    private function requireAdministrator(): array
    {
        Auth::requireRole(['admin']);

        $user = Auth::currentUser();

        if ($user === null) {
            header('Location: /login', true, 303);
            exit;
        }

        return $user;
    }

    /**
     * Show account records and the agent-creation form.
     */
    public function index(): void
    {
        $admin = $this->requireAdministrator();

        // Read one-time messages set by the previous POST request.
        $success = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;

        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        $this->renderPage(
            $admin,
            [],
            [],
            is_string($success) ? $success : null,
            is_string($flashError) ? $flashError : null
        );
    }

    /**
     * Create an agent account.
     *
     * The role is fixed to "agent" in the server-side code.
     * The browser cannot submit "admin" to elevate the new account.
     */
    public function createAgent(): void
    {
        $admin = $this->requireAdministrator();

        if (!verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            http_response_code(403);

            $_SESSION['flash_error'] =
                'Security validation failed. Refresh the page and try again.';

            header('Location: /admin/users', true, 303);
            exit;
        }

        // Only accept scalar form values.
        $nameValue = $_POST['name'] ?? '';
        $emailValue = $_POST['email'] ?? '';
        $passwordValue = $_POST['password'] ?? '';
        $confirmationValue = $_POST['password_confirmation'] ?? '';

        $name = is_string($nameValue)
            ? trim($nameValue)
            : '';

        $email = is_string($emailValue)
            ? strtolower(trim($emailValue))
            : '';

        // Passwords are not trimmed because spaces can be intentional.
        $password = is_string($passwordValue)
            ? $passwordValue
            : '';

        $confirmation = is_string($confirmationValue)
            ? $confirmationValue
            : '';

        // Do not include passwords in form data or redisplay them.
        $formData = [
            'name' => $name,
            'email' => $email,
        ];

        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Enter the agent name.';
        } elseif (strlen($name) > 120) {
            $errors['name'] = 'The name must not exceed 120 characters.';
        }

        if (
            $email === ''
            || strlen($email) > 254
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $errors['email'] = 'Enter a valid email address.';
        } elseif ($this->userModel->findByEmail($email) !== null) {
            $errors['email'] =
                'An account already exists with this email address.';
        }

        if (strlen($password) < 12) {
            $errors['password'] =
                'The password must contain at least 12 characters.';
        }

        if (!hash_equals($password, $confirmation)) {
            $errors['password_confirmation'] =
                'The passwords do not match.';
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->renderPage($admin, $errors, $formData);
            return;
        }

        try {
            // Crucially, role is decided by the server—not the form.
            $this->userModel->create(
                $name,
                $email,
                $password,
                'agent'
            );
        } catch (PDOException $exception) {
            // Keep technical details in server logs, never in the page.
            error_log(
                'Unable to create agent account: ' . $exception->getMessage()
            );

            if (($exception->errorInfo[0] ?? '') === '23000') {
                $errors['email'] =
                    'An account already exists with this email address.';
                http_response_code(422);
            } else {
                $errors['_form'] =
                    'The account could not be created. Please try again.';
                http_response_code(500);
            }

            $this->renderPage($admin, $errors, $formData);
            return;
        }

        // Redirect after POST to prevent duplicate submissions.
        $_SESSION['flash_success'] =
            "Support agent {$name} was created successfully.";

        header('Location: /admin/users', true, 303);
        exit;
    }


    
    /**
     * Change an account's status.
     *
     * This action is available only to administrators and accepts POST
     * requests protected by the application's CSRF token.
     */
    public function changeStatus(): void
    {
        $admin = $this->requireAdministrator();

        if (!verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            $_SESSION['flash_error'] =
                'Security validation failed. Refresh the page and try again.';

            header('Location: /admin/users', true, 303);
            exit;
        }

        $idValue = $_POST['user_id'] ?? null;
        $statusValue = $_POST['status'] ?? null;

        $targetUserId = filter_var(
            $idValue,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $newStatus = is_string($statusValue) ? $statusValue : '';

        if (
            $targetUserId === false
            || $targetUserId === null
            || !in_array($newStatus, ['active', 'inactive'], true)
        ) {
            $_SESSION['flash_error'] = 'Invalid account action.';
            header('Location: /admin/users', true, 303);
            exit;
        }

        try {
            $this->userModel->changeStatus(
                (int) $targetUserId,
                (int) $admin['id'],
                $newStatus
            );

            $_SESSION['flash_success'] = $newStatus === 'inactive'
                ? "Account #{$targetUserId} was deactivated."
                : "Account #{$targetUserId} was reactivated.";
        } catch (DomainException | InvalidArgumentException $exception) {
            $_SESSION['flash_error'] = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log(
                'Unable to change account status: '
                . $exception->getMessage()
            );

            $_SESSION['flash_error'] =
                'The account status could not be changed. Please try again.';
        }

        header('Location: /admin/users', true, 303);
        exit;
    }


    /**
     * Render the user-management view using the shared application layout.
     */
    private function renderPage(
        array $admin,
        array $errors = [],
        array $formData = [],
        ?string $flashSuccess = null,
        ?string $flashError = null
    ): void {
        View::render('team/users', [
            'pageTitle' => 'Manage Users',
            'currentUser' => $admin,
            'users' => $this->userModel->listAll(),
            'errors' => $errors,
            'formData' => $formData,
            'flashSuccess' => $flashSuccess,
            'flashError' => $flashError,
        ]);
    }
}