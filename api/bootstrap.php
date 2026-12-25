<?php
declare(strict_types=1);

date_default_timezone_set('America/Jamaica');
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    respond(['error' => 'Server error. Check the database connection and the PHP log.'], 500);
});

function respond(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = require __DIR__ . '/../config.php';
        $pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '-05:00'");
    }
    return $pdo;
}

function query(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}

/** Trimmed, tag-free single-line input. */
function input(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim(strip_tags($value)) : '';
}

/** The logged-in user, read fresh from the database, or null. */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $user = query('SELECT id, firstname, lastname, email, role FROM Users WHERE id = ?', [$_SESSION['user_id']])->fetch();
    return $user ?: null;
}

function require_login(): array
{
    return current_user() ?? respond(['error' => 'Please log in.'], 401);
}

function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'Admin') {
        respond(['error' => 'Only an Admin can do that.'], 403);
    }
    return $user;
}

/** Every state-changing request must be a POST carrying the session's token. */
function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['error' => 'Method not allowed.'], 405);
    }
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        respond(['error' => 'Your session expired. Reload the page and try again.'], 403);
    }
}

function fail_if(array $errors): void
{
    if ($errors) {
        respond(['error' => implode(' ', $errors)], 422);
    }
}

function check_person(string $first, string $last, string $email): array
{
    $errors = [];
    foreach (['First name' => $first, 'Last name' => $last] as $label => $name) {
        if (!preg_match("/^[\p{L}\p{M}' .-]{1,50}$/u", $name)) {
            $errors[] = "$label is required (letters, spaces, apostrophes and hyphens; up to 50).";
        }
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $errors[] = 'Enter a valid email address.';
    }
    return $errors;
}
