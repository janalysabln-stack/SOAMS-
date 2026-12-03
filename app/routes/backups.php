<?php
declare(strict_types=1);

/**
 * Route: Database Backups API
 */

function handle_backup_routes(string $action): void {
    if (!Auth::isAdmin()) {
        json_error('Administrator privileges required.', 403);
    }

    switch ($action) {
        case 'list':
            $backups = Backup::listBackups();
            json_success(['backups' => $backups]);
            break;

        case 'create':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                json_error('POST method required', 405);
            }
            $result = Backup::createBackup();
            if (!$result['success']) {
                json_error($result['error'] ?? 'Backup failed');
            }
            json_success($result, 'Database backup created successfully');
            break;

        case 'download':
            $filename = basename(trim($_GET['file'] ?? ''));
            $filePath = ROOT_PATH . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . $filename;
            if (!$filename || !file_exists($filePath)) {
                json_error('Backup file not found', 404);
            }
            header('Content-Description: File Transfer');
            header('Content-Type: application/sql');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($filePath));
            readfile($filePath);
            exit;

        default:
            json_error("Unknown backup action: {$action}", 404);
    }
}
