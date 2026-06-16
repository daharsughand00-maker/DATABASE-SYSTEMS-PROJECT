<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/db.php';
    header('Location: ' . base_url('login.php'));
    exit;
}
