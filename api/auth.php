<?php
require __DIR__ . '/bootstrap.php';

$action = $_GET['action'] ?? 'me';

if ($action === 'me') {
    $user = current_user();
    respond(['user' => $user, 'csrf' => $user ? $_SESSION['csrf'] : null]);
}

if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    if (!is_string($email) || !is_string($password) || !filter_var(trim($email), FILTER_VALIDATE_EMAIL) || $password === '') {
        respond(['error' => 'Enter your email address and password.'], 422);
    }
    $row = query('SELECT id, password FROM Users WHERE email = ?', [trim($email)])->fetch();
    if (!$row || !password_verify($password, $row['password'])) {
        respond(['error' => 'Incorrect email or password.'], 401);
    }
    session_regenerate_id(true);
    $_SESSION['user_id'] = $row['id'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    respond(['user' => current_user(), 'csrf' => $_SESSION['csrf']]);
}

if ($action === 'logout') {
    require_post();
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    session_destroy();
    respond(['ok' => true]);
}

respond(['error' => 'Unknown request.'], 404);
