<?php
declare(strict_types=1);

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if (headers_sent($file, $line)) {
            throw new RuntimeException(
                "Cannot start session. Output started at {$file}:{$line}."
            );
        }

        $environment = strtolower(
            trim((string) (getenv('APP_ENV') ?: 'local'))
        );

        if (!in_array($environment, ['local', 'production'], true)) {
            throw new RuntimeException(
                'Invalid APP_ENV configuration.'
            );
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $environment === 'production',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        if (!session_start()) {
            throw new RuntimeException(
                'Unable to initialize the application session.'
            );
        }
    }
}
