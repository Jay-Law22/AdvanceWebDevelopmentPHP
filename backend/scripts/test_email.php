<?php

declare(strict_types=1);

/**
 * Send a test email from the PHP container.
 *
 * Usage:
 * php scripts/test_email.php recipient@example.com
 *
 * This script is CLI-only and does not expose SMTP settings.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only run from the command line.\n");
}

require_once dirname(__DIR__) . '/app/Core/EmailService.php';

$recipient = $argv[1] ?? '';

if (!is_string($recipient) || !filter_var(
    $recipient,
    FILTER_VALIDATE_EMAIL
)) {
    fwrite(
        STDERR,
        "Usage: php scripts/test_email.php recipient@example.com\n"
    );

    exit(1);
}

$sent = (new EmailService())->sendTestEmail($recipient);

if (!$sent) {
    fwrite(
        STDERR,
        "The test email was not sent. Check SMTP configuration and backend logs.\n"
    );

    exit(1);
}

fwrite(
    STDOUT,
    "The SMTP server accepted the test message. Check the recipient inbox and spam folder.\n"
);