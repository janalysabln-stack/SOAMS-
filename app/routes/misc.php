<?php
declare(strict_types=1);

/**
 * Route: Miscellaneous API (Contact messages, system health)
 */

function handle_misc_routes(string $action): void {
    $pdo = get_pdo();

    switch ($action) {
        case 'send_contact':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                json_error('POST method required', 405);
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $name = trim($input['name'] ?? '');
            $email = trim($input['email'] ?? '');
            $message = trim($input['message'] ?? '');

            if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$message) {
                json_error('All fields and a valid email address are required.');
            }

            $stmt = $pdo->prepare('INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, $message]);

            json_success([], 'Thank you! Your message has been sent to the SOAMS support team.');
            break;

        case 'system_info':
            json_success([
                'app' => APP_NAME,
                'name' => APP_FULL_NAME,
                'institution' => APP_INSTITUTION,
                'version' => APP_VERSION,
                'server_time' => date('Y-m-d H:i:s T'),
                'php_version' => PHP_VERSION,
                'status' => 'operational'
            ]);
            break;

        default:
            json_error("Unknown misc action: {$action}", 404);
    }
}
