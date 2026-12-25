<?php
require __DIR__ . '/bootstrap.php';

$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    require_login();
    respond(['notes' => query(
        'SELECT n.comment, n.created_at, u.firstname, u.lastname
         FROM Notes n JOIN Users u ON u.id = n.created_by
         WHERE n.contact_id = ? ORDER BY n.created_at, n.id',
        [(int) ($_GET['contact_id'] ?? 0)]
    )->fetchAll()]);
}

if ($action === 'create') {
    require_post();
    $user = require_login();
    $contactId = (int) input('contact_id');
    $comment = input('comment');

    if ($comment === '' || mb_strlen($comment) > 5000) {
        fail_if(['Write a note of up to 5000 characters.']);
    }
    if (!query('SELECT 1 FROM Contacts WHERE id = ?', [$contactId])->fetch()) {
        respond(['error' => 'Contact not found.'], 404);
    }

    db()->beginTransaction();
    query('INSERT INTO Notes (contact_id, comment, created_by, created_at) VALUES (?, ?, ?, NOW())', [$contactId, $comment, $user['id']]);
    query('UPDATE Contacts SET updated_at = NOW() WHERE id = ?', [$contactId]);
    db()->commit();
    respond(['message' => 'Note added.'], 201);
}

respond(['error' => 'Unknown request.'], 404);
