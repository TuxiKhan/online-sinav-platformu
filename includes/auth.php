<?php

declare(strict_types=1);

function current_user(bool $fresh = false): ?array
{
    static $loaded = false;
    static $user = null;

    if ($fresh) {
        $loaded = false;
        $user = null;
    }

    if ($loaded) {
        return $user;
    }

    $loaded = true;
    $userId = $_SESSION['user_id'] ?? null;

    if (!is_int($userId) && !ctype_digit((string) $userId)) {
        return null;
    }

    $statement = db()->prepare(
        'SELECT id, username, full_name, role FROM users WHERE id = :id LIMIT 1'
    );
    $statement->execute(['id' => (int) $userId]);
    $user = $statement->fetch() ?: null;

    if ($user === null) {
        unset($_SESSION['user_id']);
    }

    return $user;
}

function require_role(string $role): array
{
    $user = current_user();

    if ($user === null) {
        set_flash('error', 'Devam etmek için giriş yapmalısınız.');
        redirect('index.php?page=login');
    }

    if ($user['role'] !== $role) {
        http_response_code(403);
        exit('Bu sayfayı görüntüleme yetkiniz yok.');
    }

    return $user;
}

function dashboard_url(array $user): string
{
    return $user['role'] === 'teacher'
        ? 'index.php?page=teacher_dashboard'
        : 'index.php?page=student_dashboard';
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    current_user(true);
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Strict',
        ]);
    }

    session_destroy();
}
