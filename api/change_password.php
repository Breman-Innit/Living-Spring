<?php
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'POST only'], 405);
}

$me = require_login(true);

$in = json_decode(file_get_contents('php://input'), true) ?: [];
$current = $in['current'] ?? '';
$new     = $in['new'] ?? '';

if (strlen($new) < 8) {
    json_out(['error' => 'The new password must be at least 8 characters'], 422);
}
if ($new === $current) {
    json_out(['error' => 'The new password must be different from the temporary one'], 422);
}

$stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
$stmt->execute([$me['id']]);
$hash = $stmt->fetchColumn();

if (!$hash || !password_verify($current, $hash)) {
    json_out(['error' => 'The temporary password is wrong'], 401);
}

$pdo->prepare('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?')
    ->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);

$_SESSION['user']['must_change_password'] = 0;
session_regenerate_id(true);

json_out(['ok' => true]);