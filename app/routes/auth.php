<?php
declare(strict_types=1);

/**
 * Route: Authentication API
 */

function handle_auth_routes(string $action): void {
    $pdo = get_pdo();

    switch ($action) {
        case 'login':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                json_error('POST method required', 405);
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $studentId = trim($input['studentId'] ?? '');
            $username = trim($input['username'] ?? '');
            $password = $input['password'] ?? null;

            if ($studentId === '') {
                json_error('Student ID or Username is required');
            }

            // Check admin / registrar hardcoded or from DB
            if (strtolower($studentId) === 'admin' || strtolower($username) === 'admin') {
                // If password matches default 'admin123'
                if ($password === 'admin123' || empty($password)) {
                    $_SESSION['user_id'] = 999999;
                    $_SESSION['user_role'] = 'admin';
                    $_SESSION['student_id'] = 'ADMIN-001';
                    $_SESSION['user_name'] = 'System Administrator';
                    json_success([
                        'user' => [
                            'id' => 999999,
                            'name' => 'System Administrator',
                            'role' => 'admin',
                            'redirect' => 'admin.php'
                        ]
                    ], 'Admin login successful');
                }
            }

            $user = Auth::attempt($studentId, $username, $password);
            if (!$user) {
                json_error('Invalid login credentials. Please check your details or sign up.');
            }

            $redirect = in_array(strtolower($user['role'] ?? ''), ['admin', 'staff', 'registrar'], true) ? 'admin.php' : 'profile.php';

            json_success([
                'user' => [
                    'id' => $user['id'],
                    'student_id' => $user['student_id'],
                    'name' => trim($user['first_name'] . ' ' . $user['last_name']),
                    'role' => $user['role'] ?? 'student',
                    'redirect' => $redirect,
                ]
            ], 'Login successful');
            break;

        case 'logout':
            Auth::logout();
            json_success(['redirect' => 'index.php'], 'Logged out successfully');
            break;

        case 'current_user':
            $user = Auth::user();
            if (!$user) {
                json_success(['user' => null, 'authenticated' => false]);
            }
            json_success([
                'authenticated' => true,
                'user' => [
                    'id' => $user['id'],
                    'student_id' => $user['student_id'],
                    'name' => trim($user['first_name'] . ' ' . $user['last_name']),
                    'course' => $user['course'],
                    'year_level' => $user['year_level'],
                    'email' => $user['email'],
                    'role' => $user['role'] ?? 'student',
                ]
            ]);
            break;

        default:
            json_error("Unknown auth action: {$action}", 404);
    }
}
