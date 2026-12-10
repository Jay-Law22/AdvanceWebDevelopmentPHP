<?php

declare(strict_types=1);

require_once APP_ROOT . '/Core/Database.php';
require_once APP_ROOT . '/Models/User.php';

/**
 * One-time first-administrator setup.
 *
 * This controller is available without authentication only while
 * no administrator account exists in the database.
 */
class InitialAdminSetupController
{
    private PDO $connection;
    private User $userModel;

    public function __construct()
    {
        $this->connection = Database::connection();
        $this->userModel = new User($this->connection);
    }

    /**
     * Display the setup form or process its submission.
     */
    public function index(): void
    {
        // Once an administrator exists, setup is permanently closed
        // unless administrators are intentionally removed from the DB.
        if ($this->userModel->hasAdministrator()) {
            $this->redirectToApplication();
        }

        if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'POST'], true)) {
            header('Allow: GET, POST');
            http_response_code(405);
            echo 'Method not allowed.';
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $this->render();
            return;
        }

        // Read form data. Never trim passwords: spaces may be intentional.
        $nameValue = $_POST['name'] ?? '';
        $emailValue = $_POST['email'] ?? '';
        $passwordValue = $_POST['password'] ?? '';
        $confirmationValue = $_POST['password_confirmation'] ?? '';

        $name = is_string($nameValue) ? trim($nameValue) : '';
        $email = is_string($emailValue)
            ? strtolower(trim($emailValue))
            : '';
        $password = is_string($passwordValue) ? $passwordValue : '';
        $confirmation = is_string($confirmationValue)
            ? $confirmationValue
            : '';

        // Do not put passwords into form data, logs, or error messages.
        $formData = [
            'name' => $name,
            'email' => $email,
        ];

        $errors = [];
        $lockAcquired = false;
        $alreadyConfigured = false;
        $created = false;

        try {
            /*
             * A named MySQL lock prevents two simultaneous setup
             * submissions from both creating a first administrator.
             * All checks below use the same PDO connection.
             */
            $lockStatement = $this->connection->query(
                "SELECT GET_LOCK('helpdesk-lite-first-admin', 10)"
            );

            $lockAcquired = (int) $lockStatement->fetchColumn() === 1;

            if (!$lockAcquired) {
                http_response_code(503);
                $errors['_form'] =
                    'Administrator setup is temporarily busy. Please try again.';
            } elseif ($this->userModel->hasAdministrator()) {
                // Another request may have completed setup just before
                // this request obtained the lock.
                $alreadyConfigured = true;
            } elseif (!verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
                http_response_code(403);
                $errors['_form'] =
                    'Security validation failed. Refresh the page and try again.';
            } else {
                // Validate the first administrator's details.
                if ($name === '') {
                    $errors['name'] = 'Enter the administrator name.';
                } elseif (strlen($name) > 120) {
                    $errors['name'] =
                        'The name must not exceed 120 characters.';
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
                } else {
                    /*
                     * The role is set on the server. The setup form
                     * cannot choose requester or agent instead of admin.
                     */
                    $userId = $this->userModel->create(
                        $name,
                        $email,
                        $password,
                        'admin'
                    );

                    $admin = $this->userModel->findActiveById($userId);

                    if ($admin === null) {
                        throw new RuntimeException(
                            'The newly created administrator could not be loaded.'
                        );
                    }

                    // Establish a session for the new administrator.
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = (int) $admin['id'];
                    $_SESSION['user_name'] = $admin['name'];
                    $_SESSION['user_role'] = $admin['role'];

                    // Rotate the CSRF token after authentication.
                    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));

                    $_SESSION['flash_success'] =
                        'Administrator setup completed successfully.';

                    $created = true;
                }
            }
        } catch (PDOException $exception) {
            // Log details for developers, but never disclose SQL or
            // database errors on the setup page.
            error_log(
                'Initial administrator setup failed: '
                . $exception->getMessage()
            );

            if (($exception->errorInfo[0] ?? '') === '23000') {
                http_response_code(422);
                $errors['email'] =
                    'An account already exists with this email address.';
            } else {
                http_response_code(500);
                $errors['_form'] =
                    'Setup could not be completed. Please check the application logs.';
            }
        } catch (Throwable $exception) {
            error_log(
                'Initial administrator setup failed: '
                . $exception->getMessage()
            );

            http_response_code(500);
            $errors['_form'] =
                'Setup could not be completed. Please check the application logs.';
        } finally {
            // Release the setup lock on success and failure.
            if ($lockAcquired) {
                $this->connection->query(
                    "SELECT RELEASE_LOCK('helpdesk-lite-first-admin')"
                );
            }
        }

        if ($alreadyConfigured) {
            $this->redirectToApplication();
        }

        if ($created) {
            header('Location: /dashboard', true, 303);
            exit;
        }

        $this->render($errors, $formData);
    }

    /**
     * Render the standalone authentication layout.
     */
    private function render(
        array $errors = [],
        array $formData = []
    ): void {
        View::renderAuth('auth/setup-admin', [
            'pageTitle' => 'Initial Administrator Setup',
            'errors' => $errors,
            'formData' => $formData,
        ]);
    }

    /**
     * Redirect away from setup after the installation is configured.
     */
    private function redirectToApplication(): void
    {
        $user = Auth::currentUser();

        if ($user !== null) {
            header('Location: /dashboard', true, 303);
        } else {
            header('Location: /login', true, 303);
        }

        exit;
    }
}