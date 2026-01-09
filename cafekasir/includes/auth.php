<?php
// Cek apakah user sudah login
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Cek role user
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Proteksi halaman
function requireLogin() {
    if (!isLoggedIn()) {
        redirect('../login.php', 'error', 'Silakan login terlebih dahulu');
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        redirect('../index.php', 'error', 'Akses ditolak. Hanya admin yang bisa mengakses halaman ini');
    }
}

// Get user data
function getUserData() {
    if (isset($_SESSION['user_id'])) {
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'fullname' => $_SESSION['fullname'],
            'role' => $_SESSION['role'],
            'email' => $_SESSION['email'] ?? ''
        ];
    }
    return null;
}
?>