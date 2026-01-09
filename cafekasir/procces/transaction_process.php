<?php
require_once '../config/database.php';
require_once '../config/functions.php';
require_once 'auth.php';

session_start();

if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header("Location: add_transaction.php");
    exit();
}

if (!isset($_SESSION['payment_data'])) {
    header("Location: add_transaction.php");
    exit();
}

$user = getUserData();
$payment_data = $_SESSION['payment_data'];

// Generate kode transaksi
$transaction_code = 'TRX-' . date('YmdHis') . rand(100, 999);

// Simpan ke tabel transactions
$sql = "INSERT INTO transactions (transaction_code, customer_name, subtotal, tax, total, cash, change, payment_method, created_by) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssdddddss", 
    $transaction_code,
    $payment_data['customer_name'],
    $payment_data['subtotal'],
    $payment_data['tax'],
    $payment_data['total'],
    $payment_data['cash'],
    $payment_data['change'],
    $_POST['payment_method'],
    $user['id']
);

if ($stmt->execute()) {
    $transaction_id = $conn->insert_id;
    
    // Simpan detail transaksi
    foreach ($_SESSION['cart'] as $item) {
        $sql_detail = "INSERT INTO transaction_details (transaction_id, menu_id, quantity, price, subtotal) 
                       VALUES (?, ?, ?, ?, ?)";
        $stmt_detail = $conn->prepare($sql_detail);
        $stmt_detail->bind_param("iiidd", 
            $transaction_id,
            $item['menu_id'],
            $item['quantity'],
            $item['price'],
            $item['subtotal']
        );
        $stmt_detail->execute();
        
        // Update stok menu
        $sql_update = "UPDATE menu SET stock = stock - ? WHERE id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("ii", $item['quantity'], $item['menu_id']);
        $stmt_update->execute();
    }
    
    // Clear session
    unset($_SESSION['cart']);
    unset($_SESSION['payment_data']);
    
    // Redirect ke struk
    header("Location: transaction_detail.php?id=" . $transaction_id);
    exit();
} else {
    $_SESSION['error'] = "Gagal memproses transaksi: " . $conn->error;
    header("Location: add_transaction.php");
    exit();
}
?>