<?php
declare(strict_types=1);

require_once __DIR__ . '/../Core/Session.php';

// Escape values before displaying them in HTML.
// This helps prevent cross-site scripting (XSS).
function e(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Generate or retrieve the CSRF token for the current session.
function csrfToken(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        Session::start();
    }

    if (
        !isset($_SESSION['_csrf_token']) ||
        !is_string($_SESSION['_csrf_token'])
    ) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

// Verify a submitted token before processing a state-changing form.
function verifyCsrfToken(mixed $submittedToken): bool
{
    $expectedToken = $_SESSION['_csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !is_string($expectedToken) ||
        $submittedToken === '' ||
        $expectedToken === ''
    ) {
        return false;
    }

    return hash_equals($expectedToken, $submittedToken);
}


function formatDateTime(?string $value): string
{
    if ($value === null || trim($value) === '') {
        return '—';
    }

    try {
        return (new DateTimeImmutable($value))
            ->format('M j, Y, g:i A');
    } catch (Throwable $exception) {
        return '—';
    }
}

function formatTime(?string $value): string
{
    if ($value === null || trim($value) === '') {
        return '—';
    }

    try {
        return (new DateTimeImmutable($value))
            ->format('g:i A');
    } catch (Throwable $exception) {
        return '—';
    }
}

function formatDate(?string $value): string
{
    if ($value === null || trim($value) === '') {
        return '—';
    }

    try {
        return (new DateTimeImmutable($value))
            ->format('M j, Y');
    } catch (Throwable $exception) {
        return '—';
    }
}
