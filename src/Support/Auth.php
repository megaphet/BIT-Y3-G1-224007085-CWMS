<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => app_base_path(),
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    session_start();
}

function app_base_path(): string
{
    $configured = getenv('APP_BASE_PATH');
    if ($configured !== false && $configured !== '') {
        $relative = trim($configured, '/');
        return $relative === '' ? '/' : '/' . $relative . '/';
    }

    $root = realpath(__DIR__ . '/../..');
    $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    if ($root !== false && $documentRoot !== false && strpos($root, $documentRoot) === 0) {
        $relative = trim(substr($root, strlen($documentRoot)), DIRECTORY_SEPARATOR);
        return '/' . ($relative === '' ? '' : str_replace(DIRECTORY_SEPARATOR, '/', $relative) . '/');
    }

    return '/';
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input_string(array $source, string $key): ?string
{
    $value = $source[$key] ?? '';
    return is_string($value) ? $value : null;
}

function valid_text_length(string $value, int $minimum, int $maximum): bool
{
    if (preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
        return false;
    }

    $value = trim($value);
    return preg_match('/\A.{' . $minimum . ',' . $maximum . '}\z/us', $value) === 1;
}

function is_valid_password(string $password): bool
{
    return preg_match('/\A(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s]).{8,}\z/us', $password) === 1;
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(400);
        exit('The form expired. Please go back, refresh the page, and try again.');
    }
}

function require_login(): void
{
    header('Cache-Control: no-store, private');
    if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
        header('Location: ' . app_base_path() . 'auth/login.php');
        exit;
    }
}

function require_role(string $role): void
{
    require_login();
    if ($_SESSION['role'] !== $role) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
}

function dashboard_url(): string
{
    return app_base_path() . ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'customer/dashboard.php');
}

function set_flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function take_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}
