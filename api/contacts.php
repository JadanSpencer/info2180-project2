<?php
require __DIR__ . '/bootstrap.php';

const TITLES = ['Mr', 'Mrs', 'Ms', 'Dr', 'Prof'];
const TYPES = ['Sales Lead', 'Support'];

$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    $user = require_login();
    [$where, $params] = match ($_GET['filter'] ?? 'all') {
        'sales' => ['WHERE type = ?', ['Sales Lead']],
        'support' => ['WHERE type = ?', ['Support']],
        'mine' => ['WHERE assigned_to = ?', [$user['id']]],
        default => ['', []],
    };
    respond(['contacts' => query(
        "SELECT id, title, firstname, lastname, email, company, type FROM Contacts $where ORDER BY created_at DESC, id DESC",
        $params
    )->fetchAll()]);
}

function find_contact(int $id): array
{
    $contact = query(
        "SELECT c.*, CONCAT(a.firstname, ' ', a.lastname) AS assigned_name,
                CONCAT(u.firstname, ' ', u.lastname) AS creator_name
         FROM Contacts c
         JOIN Users a ON a.id = c.assigned_to
         JOIN Users u ON u.id = c.created_by
         WHERE c.id = ?",
        [$id]
    )->fetch();
    return $contact ?: respond(['error' => 'Contact not found.'], 404);
}

if ($action === 'view') {
    require_login();
    respond(['contact' => find_contact((int) ($_GET['id'] ?? 0))]);
}

require_post();
$user = require_login();

if ($action === 'create') {
    $title = input('title');
    $first = input('firstname');
    $last = input('lastname');
    $email = input('email');
    $telephone = input('telephone');
    $company = input('company');
    $type = input('type');
    $assigned = (int) input('assigned_to');

    $errors = check_person($first, $last, $email);
    if (!in_array($title, TITLES, true)) {
        $errors[] = 'Choose a title.';
    }
    if (!preg_match('/^\+?[0-9() .-]{7,20}$/', $telephone)) {
        $errors[] = 'Enter a valid telephone number.';
    }
    if ($company === '' || mb_strlen($company) > 100) {
        $errors[] = 'Company is required (up to 100 characters).';
    }
    if (!in_array($type, TYPES, true)) {
        $errors[] = 'Choose a contact type.';
    }
    if (!query('SELECT 1 FROM Users WHERE id = ?', [$assigned])->fetch()) {
        $errors[] = 'Choose who the contact is assigned to.';
    }
    fail_if($errors);

    query(
        'INSERT INTO Contacts (title, firstname, lastname, email, telephone, company, type, assigned_to, created_by, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())',
        [$title, $first, $last, $email, $telephone, $company, $type, $assigned, $user['id']]
    );
    respond(['message' => "Contact $first $last was added."], 201);
}

$id = (int) input('id');
find_contact($id);

if ($action === 'assign') {
    query('UPDATE Contacts SET assigned_to = ?, updated_at = NOW() WHERE id = ?', [$user['id'], $id]);
    respond(['contact' => find_contact($id)]);
}

if ($action === 'type') {
    $type = input('type');
    fail_if(in_array($type, TYPES, true) ? [] : ['Choose a contact type.']);
    query('UPDATE Contacts SET type = ?, updated_at = NOW() WHERE id = ?', [$type, $id]);
    respond(['contact' => find_contact($id)]);
}

respond(['error' => 'Unknown request.'], 404);
