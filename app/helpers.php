<?php
declare(strict_types=1);

/**
 * SOAMS Helper Functions
 */

if (!function_exists('e')) {
    /**
     * Escape HTML output against XSS attacks.
     */
    function e($value): string {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Send JSON HTTP Response
 */
function json_response(array $data, int $statusCode = 200): void {
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

/**
 * Send JSON Error Response
 */
function json_error(string $message, int $statusCode = 400, array $extra = []): void {
    json_response(array_merge([
        'success' => false,
        'error' => $message,
    ], $extra), $statusCode);
}

/**
 * Send JSON Success Response
 */
function json_success(array $data = [], string $message = 'Success'): void {
    json_response(array_merge([
        'success' => true,
        'message' => $message,
    ], $data), 200);
}

/**
 * Generate or get CSRF token
 */
function csrf_token(): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function csrf_verify(?string $token): bool {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get Client IP Address safely
 */
function get_client_ip(): string {
    return $_SERVER['HTTP_CF_CONNECTING_IP']
        ?? $_SERVER['HTTP_X_FORWARDED_FOR']
        ?? $_SERVER['REMOTE_ADDR']
        ?? '127.0.0.1';
}

/**
 * Format date for user display
 */
function format_display_date(?string $date): string {
    if (!$date) return '—';
    $time = strtotime($date);
    return $time ? date('M d, Y', $time) : $date;
}

/**
 * Format time for user display (e.g., 09:30 AM)
 */
function format_display_time(?string $time): string {
    if (!$time) return '—';
    $t = strtotime($time);
    return $t ? date('h:i A', $t) : $time;
}

/**
 * Get HTML status badge
 */
function get_status_badge(string $status): string {
    $colors = [
        'Pending' => 'badge-pending',
        'Approved' => 'badge-approved',
        'Ready for Pickup' => 'badge-pickup',
        'Completed' => 'badge-completed',
        'Cancelled' => 'badge-cancelled',
    ];
    $cls = $colors[$status] ?? 'badge-default';
    return '<span class="status-badge ' . e($cls) . '">' . e($status) . '</span>';
}
