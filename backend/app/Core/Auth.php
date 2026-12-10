<?php

declare(strict_types=1);

class Auth
{
    // Return the active user associated with the current session.
    public static function currentUser(): ?array
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }

        $userId = filter_var(
            $_SESSION['user_id'],
            FILTER_VALIDATE_INT
        );

        if ($userId === false || $userId < 1) {
            unset($_SESSION['user_id']);
            return null;
        }

        $user = (new User(Database::connection()))
            ->findActiveById($userId);

        // Invalidate a session whose account no longer exists or is inactive.
        if ($user === null) {
            unset(
                $_SESSION['user_id'],
                $_SESSION['user_name'],
                $_SESSION['user_role']
            );

            return null;
        }

        return $user;
    }

    // Redirect guests to the login page.
    public static function requireLogin(): array
    {
        $user = self::currentUser();

        if ($user === null) {
            header('Location: /login', true, 303);
            exit;
        }

        return $user;
    }

    // Check a role on the server, not just in the interface.
    public static function requireRole(array $allowedRoles): array
    {
        $user = self::requireLogin();

        if (!in_array($user['role'], $allowedRoles, true)) {
            http_response_code(403);

            exit('You do not have permission to access this resource.');
        }

        return $user;
    }
}