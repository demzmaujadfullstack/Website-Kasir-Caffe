<?php
// Fungsi untuk hash password
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Fungsi untuk verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Fungsi untuk generate kode transaksi
function generateTransactionCode() {
    return 'TRX-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 6));
}

// Fungsi untuk format rupiah
function formatRupiah($number) {
    return 'Rp ' . number_format($number, 0, ',', '.');
}

// Fungsi untuk redirect dengan pesan
function redirect($url, $type = null, $message = null) {
    if ($type && $message) {
        $_SESSION[$type] = $message;
    }
    header("Location: $url");
    exit();
}

// Fungsi untuk menampilkan pesan - PASTIKAN INI ADA!
function showMessage() {
    if (isset($_SESSION['success'])) {
        echo '<div class="alert alert-success">' . $_SESSION['success'] . '</div>';
        unset($_SESSION['success']);
    }
    if (isset($_SESSION['error'])) {
        echo '<div class="alert alert-error">' . $_SESSION['error'] . '</div>';
        unset($_SESSION['error']);
    }
    if (isset($_SESSION['warning'])) {
        echo '<div class="alert alert-warning">' . $_SESSION['warning'] . '</div>';
        unset($_SESSION['warning']);
    }
}

// Fungsi untuk sanitize input
function sanitize($input) {
    global $conn;
    return mysqli_real_escape_string($conn, htmlspecialchars(strip_tags(trim($input))));
}
?>