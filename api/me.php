<?php
require __DIR__ . '/helpers.php';
json_out(['user' => require_login(true)]);