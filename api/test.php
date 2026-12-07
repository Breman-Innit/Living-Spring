<?php
require __DIR__ . '/db.php';
header('Content-Type: application/json');

$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
echo json_encode(['connected' => true, 'tables' => $tables]);