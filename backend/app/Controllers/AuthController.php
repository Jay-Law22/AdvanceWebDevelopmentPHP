<?php

declare(strict_types=1);

require_once APP_ROOT . '/Core/EmailService.php';

class AuthController
{
    private User $users;

    public function __construct()
    {
        $this->users = new User(Database::connection());
    }

    // Display the login page.
    public function loginForm(): void
    {
        if (Auth::currentUser() !== null) {
            header('Location: /dashboard', true, 303);
            exit;
        }

        $this->renderLogin();
    }

    // Process a submitted login form.
    public function login(): void
    {
        $email = $this->input('email');
        $password = $this->input('password');
        $errors = [];

        if (!verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            http_response_code(403);
            $errors['_form'] = 'Your form session has expired. Please try again.';
        } else {
            if (
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                strlen($email) > 254
            ) {
                $errors['email'] = 'Enter a valid email address.';
            }

            if ($password === '') {
                $errors['password'] = 'Enter your password.';
            }

            if ($errors === []) {
                $user = $this->users->findByEmail($email);

                if (
                    $user === null ||
                    $user['status'] !== 'active' ||
                    !password_verify($password, $user['password_hash'])
                ) {
                    $errors['_form'] = 'Invalid email or password.';
                } else {
                    // Prevent session fixation after successful login.
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = (int) $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_role'] = $user['role'];

                    // Rotate the CSRF token after authentication.
                    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));

                    header('Location: /dashboard', true, 303);
                    exit;
                }
            }
        }

        if ($errors !== []) {
            http_response_code(
                http_response_code() === 403 ? 403 : 422
            );
        }

        $this->renderLogin(
            ['email' => $email],
            $errors
        );
    }

    // Display the registration page.
    public function registerForm(): void
    {
        if (Auth::currentUser() !== null) {
            header('Location: /dashboard', true, 303);
            exit;
        }

        $this->renderRegister();
    }

    // Register new requesters. Public registration cannot choose a role.
    public function register(): void
    {
        $name = $this->input('name');
        $email = strtolower($this->input('email'));
        $password = $this->input('password');
        $confirmation = $this->input('password_confirmation');

        $old = [
            'name' => $name,
            'email' => $email,
        ];

        $errors = [];

        if (!verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            http_response_code(403);
            $errors['_form'] = 'Your form session has expired. Please try again.';
        } else {
            if ($name === '') {
                $errors['name'] = 'Enter your name.';
            } elseif (strlen($name) > 120) {
                $errors['name'] = 'Your name must not exceed 120 characters.';
            }

            if (
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                strlen($email) > 254
            ) {
                $errors['email'] = 'Enter a valid email address.';
            } elseif ($this->users->findByEmail($email) !== null) {
                $errors['email'] = 'An account already exists with this email.';
            }

            if (strlen($password) < 12) {
                $errors['password'] = 'Use a password with at least 12 characters.';
            }

            if ($password !== $confirmation) {
                $errors['password_confirmation'] = 'The passwords do not match.';
            }
        }

        if ($errors === []) {
            try {
                // The role is deliberately fixed for public registration.
                $userId = $this->users->create(
                    $name,
                    $email,
                    $password,
                    'requester'
                );

                (new EmailService())->sendWelcomeEmail($name, $email);

                session_regenerate_id(true);

                $_SESSION['user_id'] = $userId;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_role'] = 'requester';
                $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));

                header('Location: /dashboard', true, 303);
                exit;
            } catch (PDOException $exception) {
                // Handle a possible duplicate-email race condition.
                if ($exception->getCode() === '23000') {
                    $errors['email'] = 'An account already exists with this email.';
                } else {
                    throw $exception;
                }
            }
        }

        if ($errors !== []) {
            http_response_code(
                http_response_code() === 403 ? 403 : 422
            );
        }

        $this->renderRegister($old, $errors);
    }

    // End the authenticated session.
    public function logout(): void
    {
        if (!verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Invalid security token. Return to the application and try again.');
        }

        $_SESSION = [];

        // Expire the browser's session cookie.
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();

        header('Location: /login', true, 303);
        exit;
    }

    private function input(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    private function renderLogin(
        array $old = [],
        array $errors = []
    ): void {
        View::renderAuth('auth/login', [
            'pageTitle' => 'Sign in | HelpDesk Lite',
            'old' => $old,
            'errors' => $errors,
            'csrfToken' => csrfToken(),
        ]);
    }

    private function renderRegister(
        array $old = [],
        array $errors = []
    ): void {
        View::renderAuth('auth/register', [
            'pageTitle' => 'Create account | HelpDesk Lite',
            'old' => $old,
            'errors' => $errors,
            'csrfToken' => csrfToken(),
        ]);
    }
}