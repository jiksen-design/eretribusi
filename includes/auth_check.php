<?php
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/functions.php';

if (empty($_SESSION['user_id'])) {
    setFlash('warning', 'Silakan login terlebih dahulu.');
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

/**
 * Batasi akses berdasarkan role yang diizinkan
 */
function requireRole(array $allowedRoles): void
{
    $role = $_SESSION['role'] ?? '';
    if (!in_array($role, $allowedRoles, true)) {
        setFlash('danger', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        header('Location: ' . BASE_URL . '/pages/dashboard.php');
        exit;
    }
}