<?php
require __DIR__ . '/helpers.php';
$_SESSION = [];
session_destroy();
json_out(['ok' => true]);