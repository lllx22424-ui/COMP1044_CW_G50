<?php
/**
 * Authentication and role guards.
 * Session shape:
 *   $_SESSION['user'] = ['id' => int, 'username' => string,
 *                        'role' => 'admin'|'assessor', 'name' => string]
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function login_attempt(string $username, string $password): bool
{
    $stmt = db()->prepare('SELECT * FROM `user` WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($password, $row['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'       => (int) $row['id'],
        'username' => $row['username'],
        'role'     => $row['role'],
        'name'     => $row['full_name'],
    ];
    return true;
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

function require_role(string $role): void
{
    require_login();
    if (current_user()['role'] !== $role) {
        http_response_code(403);
        exit('Forbidden: this page requires the ' . e($role) . ' role.');
    }
}
