<?php

declare(strict_types=1);

/**
 * Create an administrator account from the command line.
 *
 * This script is deliberately CLI-only. Do not expose it through
 * a browser route or public URL.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only run from the command line.\n");
}

define('APP_ROOT', dirname(__DIR__) . '/app');

require_once APP_ROOT . '/Core/Database.php';
require_once APP_ROOT . '/Models/User.php';

/**
 * Read a line from the terminal.
 */
function prompt(string $message): string
{
    fwrite(STDOUT, $message);
    return rtrim((string) fgets(STDIN), "\r\n");
}

/**
 * Read a password without displaying its characters in the terminal
 * when the terminal supports the stty command.
 */
function promptPassword(string $message): string
{
    fwrite(STDOUT, $message);

    $canRestoreEcho = false;

    if (DIRECTORY_SEPARATOR === '/' && function_exists('shell_exec')) {
        $result = shell_exec('stty -echo 2>/dev/null');
        $canRestoreEcho = $result !== null;
    }

    try {
        $password = rtrim((string) fgets(STDIN), "\r\n");
    } finally {
        if ($canRestoreEcho) {
            shell_exec('stty echo 2>/dev/null');
        }

        fwrite(STDOUT, PHP_EOL);
    }

    return $password;
}

try {
    $name = trim(prompt('Administrator name: '));
    $email = strtolower(trim(prompt('Administrator email: ')));

    if ($name === '' || strlen($name) > 120) {
        throw new InvalidArgumentException(
            'Enter a name containing between 1 and 120 bytes.'
        );
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        throw new InvalidArgumentException(
            'Enter a valid email address of no more than 254 characters.'
        );
    }

    $password = promptPassword('Administrator password (minimum 12 characters): ');
    $confirmation = promptPassword('Confirm administrator password: ');

    if (strlen($password) < 12) {
        throw new InvalidArgumentException(
            'The password must contain at least 12 characters.'
        );
    }

    if (!hash_equals($password, $confirmation)) {
        throw new InvalidArgumentException(
            'The passwords do not match.'
        );
    }

    $userModel = new User(Database::connection());

    if ($userModel->findByEmail($email) !== null) {
        throw new RuntimeException(
            'An account already exists for that email. Choose a different email.'
        );
    }

    // The User model hashes the password before storing the account.
    $userId = $userModel->create(
        $name,
        $email,
        $password,
        'admin'
    );

    fwrite(STDOUT, "\nAdministrator created successfully.\n");
    fwrite(STDOUT, "User ID: {$userId}\n");
    fwrite(STDOUT, "Email: {$email}\n");
    fwrite(STDOUT, "Role: admin\n");
    fwrite(STDOUT, "Sign in at http://localhost:8080/login\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "\nAdministrator creation failed: ");
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}