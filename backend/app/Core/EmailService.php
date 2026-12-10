<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

final class EmailService
{
    public function sendWelcomeEmail(string $name, string $email): bool
    {
        $safeName = self::escape($name);

        $html = "
            <h2>Welcome to HelpDesk Lite</h2>
            <p>Hello {$safeName},</p>
            <p>Your account has been created successfully.</p>
            <p>You can now sign in to submit support tickets
            and follow their progress.</p>
            <p>Thank you for using HelpDesk Lite.</p>
        ";

        $text = "Welcome to HelpDesk Lite\n\n"
            . "Hello {$name},\n\n"
            . "Your account has been created successfully.\n"
            . "You can now sign in to submit and track support tickets.";

        return $this->sendMessage(
            $name,
            $email,
            'Welcome to HelpDesk Lite',
            $html,
            $text
        );
    }

    public function sendTicketCreatedEmail(
        string $name,
        string $email,
        string $ticketNumber,
        string $subject,
        string $category,
        string $priority,
        string $description,
        string $status = 'Open'
    ): bool {
        $safeName = self::escape($name);
        $safeTicketNumber = self::escape($ticketNumber);
        $safeSubject = self::escape($subject);
        $safeCategory = self::escape($category);
        $safePriority = self::escape($priority);
        $safeStatus = self::escape($status);

        // Escape the description before converting newlines to HTML.
        $safeDescription = nl2br(self::escape($description), false);

        $html = "
            <h2>We've received your support ticket</h2>

            <p>Hello {$safeName},</p>

            <p>Your support request has been submitted successfully.
            Keep the ticket number below for reference.</p>

            <table cellpadding=\"8\" cellspacing=\"0\" border=\"1\"
                   style=\"border-collapse:collapse;width:100%;\">
                <tr>
                    <th align=\"left\">Ticket number</th>
                    <td>{$safeTicketNumber}</td>
                </tr>
                <tr>
                    <th align=\"left\">Subject</th>
                    <td>{$safeSubject}</td>
                </tr>
                <tr>
                    <th align=\"left\">Category</th>
                    <td>{$safeCategory}</td>
                </tr>
                <tr>
                    <th align=\"left\">Priority</th>
                    <td>{$safePriority}</td>
                </tr>
                <tr>
                    <th align=\"left\">Status</th>
                    <td>{$safeStatus}</td>
                </tr>
            </table>

            <h3>Problem description</h3>
            <p>{$safeDescription}</p>

            <p>Sign in to HelpDesk Lite to follow the progress
            of your ticket and communicate with the support team.</p>

            <p>Thank you,<br>HelpDesk Lite Support</p>
        ";

        $text = "We've received your support ticket\n\n"
            . "Hello {$name},\n\n"
            . "Ticket number: {$ticketNumber}\n"
            . "Subject: {$subject}\n"
            . "Category: {$category}\n"
            . "Priority: {$priority}\n"
            . "Status: {$status}\n\n"
            . "Problem description:\n{$description}\n\n"
            . "Sign in to HelpDesk Lite to follow your ticket.";

        return $this->sendMessage(
            $name,
            $email,
            "Ticket {$ticketNumber} received - HelpDesk Lite",
            $html,
            $text
        );
    }

    public function sendTestEmail(string $email): bool
    {
        return $this->sendMessage(
            'HelpDesk Lite Test',
            $email,
            'HelpDesk Lite SMTP test',
            '<h2>SMTP test successful</h2>
             <p>HelpDesk Lite can send email through its configured SMTP server.</p>',
            "SMTP test successful\n\nHelpDesk Lite can send email through SMTP."
        );
    }

    private function sendMessage(
        string $recipientName,
        string $recipientEmail,
        string $subject,
        string $htmlBody,
        string $textBody
    ): bool {
        $host = trim((string) getenv('SMTP_HOST'));
        $username = trim((string) getenv('SMTP_USERNAME'));
        $password = (string) getenv('SMTP_PASSWORD');
        $fromAddress = trim((string) getenv('SMTP_FROM_ADDRESS'));
        $fromName = trim((string) (getenv('SMTP_FROM_NAME') ?: 'HelpDesk Lite'));
        $port = (int) (getenv('SMTP_PORT') ?: 587);
        if ($port < 1 || $port > 65535) {
        error_log('HelpDesk Lite email not sent: invalid SMTP port.');
        return false;
        }
        $encryption = strtolower(trim(
            (string) (getenv('SMTP_ENCRYPTION') ?: 'tls')
        ));

        if (
            $host === ''
            || $username === ''
            || $password === ''
            || !filter_var($fromAddress, FILTER_VALIDATE_EMAIL)
            || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)
        ) {
            error_log('HelpDesk Lite email not sent: SMTP configuration is incomplete.');
            return false;
        }

        if (!in_array($encryption, ['tls', 'ssl'], true)) {
            error_log('HelpDesk Lite email not sent: unsupported SMTP encryption.');
            return false;
        }

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->SMTPAuth = true;
            $mail->Username = $username;
            $mail->Password = $password;
            $mail->Port = $port;
            $mail->Timeout = 10;
            $mail->SMTPDebug = 0;

            $mail->SMTPSecure = $encryption === 'ssl'
                ? PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer::ENCRYPTION_STARTTLS;

            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->setFrom($fromAddress, $fromName);
            $mail->addAddress($recipientEmail, $recipientName);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $textBody;

            $mail->send();

            return true;
        } catch (\Throwable $exception) {
            // Avoid recording raw SMTP responses or sensitive connection details.
            error_log(sprintf(
                'HelpDesk Lite email delivery failed. Exception: %s; code: %s',
                get_class($exception),
                (string) $exception->getCode()
            ));

            return false;
        }
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }
}
