<?php
require_once '../config/database.php';
require_once '../config/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    
    // Validasi input
    if (empty($username) || empty($password)) {
        redirect('../login.php', 'error', 'Username dan password harus diisi');
    }
    
    // Cek user di database
    $query = "SELECT * FROM users WHERE username = '$username' AND is_active = 1";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) === 1) {
        $user = mysqli_fetch_assoc($result);
        
        // Verify password dengan hashing
        if (verifyPassword($password, $user['password'])) {
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['email'] = $user['email'];
            
            // Update last login (tambahkan kolom last_login di tabel users jika perlu)
            // $update_query = "UPDATE users SET last_login = NOW() WHERE id = {$user['id']}";
            // mysqli_query($conn, $update_query);
            
            redirect('../index.php', 'success', 'Login berhasil! Selamat datang ' . $user['fullname']);
        } else {
            redirect('../login.php', 'error', 'Password salah');
        }
    } else {
        redirect('../login.php', 'error', 'Username tidak ditemukan');
    }
} else {
    redirect('../login.php', 'error', 'Akses tidak valid');
}
?>