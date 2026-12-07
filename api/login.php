<?php
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'POST only'], 405);
}

$in = json_decode(file_get_contents('php://input'), true) ?: [];
$username = strtoupper(trim($in['username'] ?? ''));
$password = $in['password'] ?? '';

$stmt = $pdo->prepare(
    'SELECT id, name, username, password_hash, role, status, must_change_password
     FROM users WHERE username = ?'
);
$stmt->execute([$username]);
$u = $stmt->fetch();

if (!$u || !password_verify($password, $u['password_hash'])) {
    json_out(['error' => 'Wrong User ID or password'], 401);
}
if ($u['status'] !== 'Active') {
    json_out(['error' => 'This account is suspended'], 403);
}

session_regenerate_id(true);
$_SESSION['user'] = [
    'id'                   => (int)$u['id'],
    'name'                 => $u['name'],
    'username'             => $u['username'],
    'role'                 => $u['role'],
    'must_change_password' => (int)$u['must_change_password'],
];

json_out(['ok' => true, 'user' => $_SESSION['user']]);