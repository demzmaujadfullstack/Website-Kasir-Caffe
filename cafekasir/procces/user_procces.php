<?php
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../includes/auth.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    $fullname = sanitize($_POST['fullname']);
    $email = sanitize($_POST['email']);
    $role = sanitize($_POST['role']);
    
    // Validate
    if (empty($username) || empty($password) || empty($fullname)) {
        redirect('../pages/users.php', 'error', 'Username, password, dan nama lengkap harus diisi');
    }
    
    // Check if username exists
    $check_query = "SELECT id FROM users WHERE username = '$username'";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        redirect('../pages/users.php', 'error', 'Username sudah digunakan');
    }
    
    // Hash password
    $hashed_password = hashPassword($password);
    
    // Insert user
    $query = "INSERT INTO users (username, password, fullname, email, role) 
              VALUES ('$username', '$hashed_password', '$fullname', '$email', '$role')";
    
    if (mysqli_query($conn, $query)) {
        redirect('../pages/users.php', 'success', 'User berhasil ditambahkan');
    } else {
        redirect('../pages/users.php', 'error', 'Gagal menambahkan user: ' . mysqli_error($conn));
    }
} else {
    redirect('../pages/users.php', 'error', 'Akses tidak valid');
}
?>