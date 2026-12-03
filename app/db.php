<?php
declare(strict_types=1);

/**
 * Database Handler & Connection Management for SOAMS
 */

class Database {
    private static ?PDO $instance = null;
    private static ?array $config = null;

    public static function init(array $config): void {
        self::$config = $config;
    }

    public static function getInstance(): PDO {
        if (self::$instance !== null) {
            return self::$instance;
        }

        if (self::$config === null) {
            $fullConfig = require __DIR__ . '/config.php';
            self::$config = $fullConfig['db'];
        }

        $cfg = self::$config;
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['host'],
            $cfg['port'] ?? 3306,
            $cfg['database'],
            $cfg['charset'] ?? 'utf8mb4'
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . ($cfg['charset'] ?? 'utf8mb4') . " COLLATE " . ($cfg['collation'] ?? 'utf8mb4_unicode_ci'),
        ];

        try {
            self::$instance = new PDO($dsn, $cfg['username'], $cfg['password'], $options);
        } catch (PDOException $e) {
            // Check fallback database if primary failed
            if (!empty($cfg['fallback_database']) && $cfg['database'] !== $cfg['fallback_database']) {
                try {
                    $fallbackDsn = sprintf(
                        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                        $cfg['host'],
                        $cfg['port'] ?? 3306,
                        $cfg['fallback_database'],
                        $cfg['charset'] ?? 'utf8mb4'
                    );
                    self::$instance = new PDO($fallbackDsn, $cfg['username'], $cfg['password'], $options);
                    return self::$instance;
                } catch (PDOException $eFallback) {
                    // fall through
                }
            }

            throw new RuntimeException(
                "Database connection failed: " . $e->getMessage() . 
                ". Verify XAMPP MySQL is started and import database/schema.sql."
            );
        }

        return self::$instance;
    }

    /**
     * Test connection without throwing fatal exception
     */
    public static function testConnection(): array {
        try {
            $pdo = self::getInstance();
            $version = $pdo->query('SELECT VERSION()')->fetchColumn();
            $dbname = $pdo->query('SELECT DATABASE()')->fetchColumn();
            return [
                'connected' => true,
                'version' => (string)$version,
                'database' => (string)$dbname,
                'error' => null
            ];
        } catch (\Throwable $t) {
            return [
                'connected' => false,
                'version' => null,
                'database' => null,
                'error' => $t->getMessage()
            ];
        }
    }
}

/**
 * Global helper to access PDO instance
 */
function get_pdo(): PDO {
    return Database::getInstance();
}
