<?php
// ============================================================
// AUTH HELPERS
// ============================================================
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin($role = null) {
    if (!isLoggedIn()) {
        header('Location: /index.php');
        exit;
    }
    if ($role && $_SESSION['role'] !== $role) {
        header('Location: /index.php?error=unauthorized');
        exit;
    }
}

function currentUser() {
    return $_SESSION ?? [];
}

function logout() {
    session_destroy();
    header('Location: /index.php');
    exit;
}
?>
