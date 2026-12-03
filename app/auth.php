<?php
declare(strict_types=1);

/**
 * Authentication and Session Management for SOAMS
 */

class Auth {
    /**
     * Start secure session
     */
    public static function startSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', '1');
            ini_set('session.use_only_cookies', '1');
            session_start();
        }
    }

    /**
     * Get currently authenticated user
     */
    public static function user(): ?array {
        self::startSession();
        if (empty($_SESSION['user_id'])) {
            return null;
        }

        try {
            $pdo = get_pdo();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            if (!$user) {
                unset($_SESSION['user_id'], $_SESSION['user_role']);
                return null;
            }
            return $user;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Check if a user is logged in
     */
    public static function check(): bool {
        return self::user() !== null;
    }

    /**
     * Check if current user is an admin or registrar staff
     */
    public static function isAdmin(): bool {
        $u = self::user();
        if (!$u) return false;
        $role = $u['role'] ?? 'student';
        return in_array(strtolower($role), ['admin', 'staff', 'registrar', 'officer', 'faculty'], true);
    }

    /**
     * Authenticate by credentials (supports both password and student-id verify)
     */
    public static function attempt(string $studentId, string $identifier, ?string $password = null): ?array {
        $pdo = get_pdo();
        
        // 1. Try finding by student_id or email or username
        $stmt = $pdo->prepare('SELECT * FROM users WHERE student_id = ? OR email = ? LIMIT 1');
        $stmt->execute([$studentId, $studentId]);
        $user = $stmt->fetch();

        if ($user) {
            // If password is set and user has password_hash
            if (!empty($user['password_hash']) && $password !== null) {
                if (password_verify($password, $user['password_hash'])) {
                    self::login($user);
                    return $user;
                }
            } else {
                // Backward-compatible verification: Name or Course verification
                $cleanIdentifier = trim(strtolower($identifier));
                $fullName = trim(strtolower($user['first_name'] . ' ' . $user['last_name']));
                $fullWithMiddle = trim(strtolower($user['first_name'] . ' ' . ($user['middle_name'] ?? '') . ' ' . $user['last_name']));
                
                if ($cleanIdentifier === $fullName || $cleanIdentifier === $fullWithMiddle || empty($identifier)) {
                    self::login($user);
                    return $user;
                }
            }
        }

        return null;
    }

    /**
     * Log in a user model
     */
    public static function login(array $user): void {
        self::startSession();
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_role'] = $user['role'] ?? 'student';
        $_SESSION['student_id'] = $user['student_id'] ?? '';
        $_SESSION['user_name'] = trim($user['first_name'] . ' ' . $user['last_name']);
    }

    /**
     * Log out
     */
    public static function logout(): void {
        self::startSession();
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }
}
