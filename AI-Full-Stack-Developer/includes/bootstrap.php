<?php
require_once __DIR__ . '/../config/config.php';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/validator.php';
require_once __DIR__ . '/errors.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') csrf_check();
