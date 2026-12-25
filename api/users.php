<?php
require __DIR__ . '/bootstrap.php';

$action = $_GET['action'] ?? 'list';

// Names only, for the "Assigned To" dropdown (any logged-in user).
if ($action === 'names') {
    require_login();
    respond(['users' => query('SELECT id, firstname, lastname FROM Users ORDER BY firstname, lastname')->fetchAll()]);
}

if ($action === 'list') {
    require_admin();
    respond(['users' => query('SELECT firstname, lastname, email, role, created_at FROM Users ORDER BY created_at DESC, id DESC')->fetchAll()]);
}

if ($action === 'create') {
    require_post();
    require_admin();
    $first = input('firstname');
    $last = input('lastname');
    $email = input('email');
    $role = input('role');
    // Not passed through input(): changing a password would change what the user typed.
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    $errors = check_person($first, $last, $email);
    if (!preg_match('/^(?=.*[A-Za-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password) || strlen($password) > 72) {
        $errors[] = 'Password needs 8 to 72 characters with a number and a capital letter.';
    }
    if (!in_array($role, ['Admin', 'Member'], true)) {
        $errors[] = 'Choose a role.';
    }
    fail_if($errors);

    if (query('SELECT 1 FROM Users WHERE email = ?', [$email])->fetch()) {
        fail_if(['A user with that email already exists.']);
    }
    query(
        'INSERT INTO Users (firstname, lastname, password, email, role, created_at) VALUES (?, ?, ?, ?, ?, NOW())',
        [$first, $last, password_hash($password, PASSWORD_DEFAULT), $email, $role]
    );
    respond(['message' => "User $first $last was added."], 201);
}

respond(['error' => 'Unknown request.'], 404);
