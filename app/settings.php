<?php
declare(strict_types=1);

/**
 * System Settings & Options Handler for SOAMS
 */

class Settings {
    private static ?array $cachedSettings = null;

    /**
     * Get setting value by key
     */
    public static function get(string $key, $default = null) {
        if (self::$cachedSettings === null) {
            self::load();
        }
        return self::$cachedSettings[$key] ?? $default;
    }

    /**
     * Set/update setting value
     */
    public static function set(string $key, $value): bool {
        try {
            $pdo = get_pdo();
            $valStr = is_array($value) ? json_encode($value) : (string)$value;
            $stmt = $pdo->prepare('INSERT INTO system_settings (setting_key, setting_value) 
                VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()');
            $res = $stmt->execute([$key, $valStr]);
            if (self::$cachedSettings !== null) {
                self::$cachedSettings[$key] = $value;
            }
            return $res;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Load settings from database
     */
    private static function load(): void {
        $config = require __DIR__ . '/config.php';
        self::$cachedSettings = $config['settings'] ?? [];

        try {
            $pdo = get_pdo();
            // Check if system_settings table exists
            $check = $pdo->query("SHOW TABLES LIKE 'system_settings'")->fetch();
            if ($check) {
                $rows = $pdo->query('SELECT setting_key, setting_value FROM system_settings')->fetchAll();
                foreach ($rows as $row) {
                    $val = $row['setting_value'];
                    $decoded = json_decode($val, true);
                    self::$cachedSettings[$row['setting_key']] = (json_last_error() === JSON_ERROR_NONE) ? $decoded : $val;
                }
            }
        } catch (\Throwable $e) {
            // Use defaults from config
        }
    }

    /**
     * Return all courses
     */
    public static function courses(): array {
        return self::get('courses', ['BSCS', 'BSIT', 'HM', 'CRIMINOLOGY', 'EDUC']);
    }

    /**
     * Return all year levels
     */
    public static function yearLevels(): array {
        return self::get('years', ['1st Year', '2nd Year', '3rd Year', '4th Year']);
    }

    /**
     * Return all available documents
     */
    public static function documents(): array {
        return self::get('documents', [
            'Certificate of Enrollment',
            'Good Moral Certificate',
            'TOR (Transcript of Records)',
            'Diploma',
            'COG (Certificate of Grades)',
            'Others'
        ]);
    }
}
