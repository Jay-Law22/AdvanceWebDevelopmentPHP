<?php
declare(strict_types=1);

class Database
{
    private static ?PDO $connection = null;

    /**
     * Return the application's shared PDO connection.
     */
    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = self::requiredEnvironmentVariable('DB_HOST');
        $port = self::requiredEnvironmentVariable('DB_PORT');
        $database = self::requiredEnvironmentVariable('DB_NAME');
        $username = self::requiredEnvironmentVariable('DB_USER');
        $password = self::requiredEnvironmentVariable(
            'DB_PASSWORD',
            false
        );

        if (
            filter_var(
                $port,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 65535]]
            ) === false
        ) {
            error_log('Database configuration contains an invalid port.');

            throw new RuntimeException(
                'Database configuration is invalid.'
            );
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $host,
            $port,
            $database
        );

        try {
            self::$connection = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 5,
            ]);
        } catch (PDOException $exception) {
            error_log(
                'Database connection failed. SQLSTATE: ' .
                (string) $exception->getCode()
            );

            throw new RuntimeException(
                'The database service is temporarily unavailable.'
            );
        }

        return self::$connection;
    }

    /**
     * Retrieve a required environment variable.
     */
    private static function requiredEnvironmentVariable(
        string $name,
        bool $trim = true
    ): string {
        $value = getenv($name);

        if (!is_string($value) || $value === '') {
            error_log(
                'Missing required database configuration: ' . $name
            );

            throw new RuntimeException(
                'Database configuration is incomplete.'
            );
        }

        return $trim ? trim($value) : $value;
    }
}
