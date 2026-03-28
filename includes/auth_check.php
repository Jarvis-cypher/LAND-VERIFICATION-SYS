<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: /land-verification-system/login.php?error=' . urlencode('Please login first.'));
    exit;
}

if (isset($requireAdmin) && $requireAdmin === true) {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        header('Location: /land-verification-system/index.php?error=' . urlencode('Access denied.'));
        exit;
    }
}

function requireAdminAccess(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        header('Location: /land-verification-system/index.php?error=' . urlencode('Admin access required.'));
        exit;
    }
}

function requireBuyerAccess(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'buyer') {
        header('Location: /land-verification-system/index.php?error=' . urlencode('Buyer access required.'));
        exit;
    }
}
