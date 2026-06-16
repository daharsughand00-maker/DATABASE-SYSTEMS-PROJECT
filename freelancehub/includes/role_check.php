<?php
/**
 * Role-based access control
 * Usage: require_role('client'); require_role('freelancer'); require_role('admin');
 */
function require_role(string $requiredRole): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $requiredRole) {
        require_once __DIR__ . '/db.php';

        if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
            header('Location: ' . base_url('admin/dashboard.php'));
        } elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'client') {
            header('Location: ' . base_url('client/dashboard.php'));
        } elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'freelancer') {
            header('Location: ' . base_url('freelancer/dashboard.php'));
        } else {
            header('Location: ' . base_url('login.php'));
        }
        exit;
    }
}

/**
 * Block admin users from client/freelancer areas
 */
function block_admin_from_user_area(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        require_once __DIR__ . '/db.php';
        header('Location: ' . base_url('admin/dashboard.php'));
        exit;
    }
}
