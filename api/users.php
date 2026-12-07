<?php
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';

$me = require_role(['Administrator']);
$method = $_SERVER['REQUEST_METHOD'];
$in = json_decode(file_get_contents('php://input'), true) ?: [];

$roles = ['Administrator', 'Instructor', 'Student'];
$statuses = ['Active', 'Suspended'];
$prefixes = ['Administrator' => 'LSA', 'Instructor' => 'LSI', 'Student' => 'LSS'];

// LIST all users
if ($method === 'GET') {
    $rows = $pdo->query(
        'SELECT id, name, username, role, status, must_change_password, created_at
         FROM users ORDER BY id DESC'
    )->fetchAll();
    json_out(['users' => $rows]);
}

// CREATE a user: the system generates the User ID
if ($method === 'POST') {
    $name     = trim($in['name'] ?? '');
    $role     = $in['role'] ?? '';
    $password = $in['password'] ?? '';

    if ($name === '' || strlen($name) > 100) {
        json_out(['error' => 'Enter the person\'s full name'], 422);
    }
    if (!in_array($role, $roles, true)) {
        json_out(['error' => 'Invalid role'], 422);
    }
    if (strlen($password) < 8) {
        json_out(['error' => 'Temporary password must be at least 8 characters'], 422);
    }

    $prefix = $prefixes[$role];
    $newId = 0;
    $username = '';

    try {
        $pdo->beginTransaction();

        $bump = $pdo->prepare(
            'UPDATE id_counters SET last_number = LAST_INSERT_ID(last_number + 1) WHERE prefix = ?'
        );
        $bump->execute([$prefix]);
        if ($bump->rowCount() === 0) {
            throw new RuntimeException('Counter missing for ' . $prefix);
        }
        $n = (int)$pdo->query('SELECT LAST_INSERT_ID()')->fetchColumn();
        $username = $prefix . str_pad((string)$n, 3, '0', STR_PAD_LEFT);

        $ins = $pdo->prepare(
            'INSERT INTO users (name, username, password_hash, role, must_change_password)
             VALUES (?, ?, ?, ?, 1)'
        );
        $ins->execute([$name, $username, password_hash($password, PASSWORD_DEFAULT), $role]);
        $newId = (int)$pdo->lastInsertId();

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_out(['error' => 'Could not create the account'], 500);
    }

    json_out(['ok' => true, 'id' => $newId, 'username' => $username], 201);
}

// EDIT a user, or reset their password when "password" is sent
if ($method === 'PUT') {
    $id = (int)($in['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT id, name, role, status FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $u = $stmt->fetch();
    if (!$u) {
        json_out(['error' => 'User not found'], 404);
    }

    $name   = trim($in['name'] ?? $u['name']);
    $role   = $in['role'] ?? $u['role'];
    $status = $in['status'] ?? $u['status'];

    if ($name === '' || strlen($name) > 100) {
        json_out(['error' => 'Enter the person\'s full name'], 422);
    }
    if (!in_array($role, $roles, true) || !in_array($status, $statuses, true)) {
        json_out(['error' => 'Invalid role or status'], 422);
    }
    if ($id === $me['id'] && ($role !== 'Administrator' || $status !== 'Active')) {
        json_out(['error' => 'You cannot demote or suspend your own account'], 422);
    }
    if (isset($in['password']) && strlen($in['password']) < 8) {
        json_out(['error' => 'Temporary password must be at least 8 characters'], 422);
    }

    $pdo->prepare('UPDATE users SET name = ?, role = ?, status = ? WHERE id = ?')
        ->execute([$name, $role, $status, $id]);

    if (isset($in['password'])) {
        $pdo->prepare('UPDATE users SET password_hash = ?, must_change_password = 1 WHERE id = ?')
            ->execute([password_hash($in['password'], PASSWORD_DEFAULT), $id]);
        $pdo->prepare(
            "UPDATE password_requests SET status = 'Done', resolved_at = NOW()
             WHERE user_id = ? AND status = 'Pending'"
        )->execute([$id]);
    }

    json_out(['ok' => true]);
}

// DELETE a user: users.php?id=5
if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id === $me['id']) {
        json_out(['error' => 'You cannot delete your own account'], 422);
    }
    $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
    $stmt->execute([$id]);
    if ($stmt->rowCount() === 0) {
        json_out(['error' => 'User not found'], 404);
    }
    json_out(['ok' => true]);
}

json_out(['error' => 'Method not allowed'], 405);