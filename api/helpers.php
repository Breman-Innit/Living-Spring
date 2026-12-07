<?php
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

function json_out($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function require_login(bool $allowPending = false): array {
    if (empty($_SESSION['user'])) {
        json_out(['error' => 'Not signed in'], 401);
    }
    if (!$allowPending && !empty($_SESSION['user']['must_change_password'])) {
        json_out(['error' => 'You must change your temporary password first', 'must_change' => true], 403);
    }
    return $_SESSION['user'];
}

function require_role(array $roles): array {
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        json_out(['error' => 'Not allowed'], 403);
    }
    return $user;
}