<?php
declare(strict_types=1);

/**
 * Database Backup and Restore Utility for SOAMS
 */

class Backup {
    /**
     * Create full database SQL backup file
     */
    public static function createBackup(): array {
        $pdo = get_pdo();
        $dbName = $pdo->query('SELECT DATABASE()')->fetchColumn();
        if (!$dbName) {
            return ['success' => false, 'error' => 'Unable to determine active database name.'];
        }

        $backupDir = ROOT_PATH . DIRECTORY_SEPARATOR . 'backups';
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $filename = 'soams_backup_' . date('Y-m-d_His') . '.sql';
        $filepath = $backupDir . DIRECTORY_SEPARATOR . $filename;

        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

        $sql = "-- ============================================================\n";
        $sql .= "-- SOAMS Database Backup\n";
        $sql .= "-- Database: " . $dbName . "\n";
        $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
        $sql .= "-- ============================================================\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            // Show create table
            $createTable = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
            $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";
            $sql .= $createTable[1] . ";\n\n";

            // Dump data
            $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                $columns = array_keys($rows[0]);
                $escapedColumns = array_map(fn($c) => "`{$c}`", $columns);
                $sql .= "INSERT INTO `{$table}` (" . implode(', ', $escapedColumns) . ") VALUES\n";

                $valuesList = [];
                foreach ($rows as $row) {
                    $escapedValues = array_map(function($val) use ($pdo) {
                        if ($val === null) return 'NULL';
                        return $pdo->quote((string)$val);
                    }, array_values($row));
                    $valuesList[] = "(" . implode(', ', $escapedValues) . ")";
                }
                $sql .= implode(",\n", $valuesList) . ";\n\n";
            }
        }

        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        $bytes = file_put_contents($filepath, $sql);
        if ($bytes === false) {
            return ['success' => false, 'error' => 'Failed to write backup file to disk. Check permissions.'];
        }

        return [
            'success' => true,
            'filename' => $filename,
            'size' => $bytes,
            'filepath' => $filepath,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * List all existing backup files
     */
    public static function listBackups(): array {
        $backupDir = ROOT_PATH . DIRECTORY_SEPARATOR . 'backups';
        if (!is_dir($backupDir)) {
            return [];
        }

        $files = glob($backupDir . DIRECTORY_SEPARATOR . '*.sql');
        $backups = [];
        foreach ($files as $file) {
            $backups[] = [
                'filename' => basename($file),
                'size' => filesize($file),
                'created_at' => date('Y-m-d H:i:s', filemtime($file)),
            ];
        }

        // Sort latest first
        usort($backups, fn($a, $b) => strcmp($b['created_at'], $a['created_at']));
        return $backups;
    }
}
