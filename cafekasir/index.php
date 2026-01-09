<?php
// Tambahkan di LINE 1 - PASTIKAN SESSION START SEBELUM APAPUN
session_start();

// Include semua file konfigurasi
require_once 'config/database.php';
require_once 'config/functions.php';
require_once 'includes/auth.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get user data dari session
$user = getUserData();

// Jika user tidak ditemukan, redirect ke login
if (!$user) {
    header('Location: login.php');
    exit();
}

// Get statistics
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$conn) {
    die("Koneksi database gagal");
}

$total_menu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM menu"))['total'];
$total_transactions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM transactions"))['total'];
$today_sales = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_price), 0) as total FROM transactions WHERE DATE(created_at) = CURDATE()"))['total'];
$total_categories = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM categories"))['total'];

// Get recent transactions
$recent_query = "SELECT t.*, u.fullname as cashier 
                 FROM transactions t 
                 JOIN users u ON t.user_id = u.id 
                 ORDER BY t.created_at DESC 
                 LIMIT 10";
$recent_transactions = mysqli_query($conn, $recent_query);

// Get top selling items
$top_items_query = "SELECT m.name, SUM(td.quantity) as total_sold
                    FROM transaction_details td
                    JOIN menu m ON td.menu_id = m.id
                    GROUP BY m.id
                    ORDER BY total_sold DESC
                    LIMIT 5";
$top_items = mysqli_query($conn, $top_items_query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Kasir Cafe</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="navbar-brand">
                <i class="fas fa-coffee"></i>
                <span>Kasir Cafe</span>
            </div>
            <div style="margin-top: 10px; color: var(--gray); font-size: 0.875rem;">
                <i class="fas fa-user"></i> <?php echo $user['fullname']; ?>
            </div>
        </div>
        
        <nav class="sidebar-menu">
            <ul>
                <li class="sidebar-item">
                    <a href="index.php" class="sidebar-link active">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                <?php if ($user['role'] === 'admin'): ?>
                <li class="sidebar-item">
                    <a href="pages/menu.php" class="sidebar-link">
                        <i class="fas fa-utensils"></i>
                        <span>Kelola Menu</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="pages/users.php" class="sidebar-link">
                        <i class="fas fa-users"></i>
                        <span>Kelola User</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <li class="sidebar-item">
                    <a href="pages/transactions.php" class="sidebar-link">
                        <i class="fas fa-receipt"></i>
                        <span>Transaksi</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="pages/add_transaction.php" class="sidebar-link">
                        <i class="fas fa-cash-register"></i>
                        <span>Kasir</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="logout.php" class="sidebar-link">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Header -->
        <header class="navbar">
            <div class="container navbar-container">
                <h1 style="font-size: 1.5rem; color: var(--dark);">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </h1>
                <div class="user-menu">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($user['fullname'], 0, 1)); ?>
                    </div>
                    <div>
                        <div style="font-weight: 600;"><?php echo $user['fullname']; ?></div>
                        <div style="font-size: 0.875rem; color: var(--gray);">
                            <?php echo ucfirst($user['role']); ?>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div class="container">
            <?php 
            // Panggil fungsi showMessage() - PASTIKAN functions.php sudah diinclude
            if (function_exists('showMessage')) {
                showMessage();
            }
            ?>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-utensils"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_menu; ?></div>
                    <div class="stat-label">Total Menu</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-receipt"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_transactions; ?></div>
                    <div class="stat-label">Total Transaksi</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-number">Rp <?php echo number_format($today_sales, 0, ',', '.'); ?></div>
                    <div class="stat-label">Penjualan Hari Ini</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon danger">
                        <i class="fas fa-tags"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_categories; ?></div>
                    <div class="stat-label">Kategori Menu</div>
                </div>
            </div>

            <!-- Two Column Layout -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 2rem;">
                <!-- Recent Transactions -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-history"></i> Transaksi Terbaru
                        </h3>
                    </div>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Waktu</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                if ($recent_transactions && mysqli_num_rows($recent_transactions) > 0):
                                    while($transaction = mysqli_fetch_assoc($recent_transactions)): 
                                ?>
                                <tr>
                                    <td>
                                        <a href="pages/transactions.php?detail=<?php echo $transaction['id']; ?>" 
                                           style="color: var(--primary); font-weight: 600;">
                                            <?php echo $transaction['transaction_code']; ?>
                                        </a>
                                    </td>
                                    <td><?php echo date('H:i', strtotime($transaction['created_at'])); ?></td>
                                    <td>Rp <?php echo number_format($transaction['total_price'], 0, ',', '.'); ?></td>
                                    <td>
                                        <span class="badge badge-success">Selesai</span>
                                    </td>
                                </tr>
                                <?php 
                                    endwhile;
                                else:
                                ?>
                                <tr>
                                    <td colspan="4" style="text-align: center; padding: 2rem; color: var(--gray);">
                                        Belum ada transaksi
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Top Selling Items -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-chart-line"></i> Menu Terlaris
                        </h3>
                    </div>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Menu</th>
                                    <th>Terjual</th>
                                    <th>Ranking</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                if ($top_items && mysqli_num_rows($top_items) > 0):
                                    $rank = 1;
                                    while($item = mysqli_fetch_assoc($top_items)): 
                                ?>
                                <tr>
                                    <td><?php echo $item['name']; ?></td>
                                    <td><?php echo $item['total_sold']; ?> pcs</td>
                                    <td>
                                        <span class="badge <?php 
                                            echo $rank == 1 ? 'badge-warning' : 
                                                 ($rank == 2 ? 'badge-danger' : 
                                                 ($rank == 3 ? 'badge-primary' : 'badge-success'));
                                        ?>">
                                            #<?php echo $rank; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php 
                                    $rank++;
                                    endwhile;
                                else:
                                ?>
                                <tr>
                                    <td colspan="3" style="text-align: center; padding: 2rem; color: var(--gray);">
                                        Belum ada data penjualan
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card mt-3">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-bolt"></i> Aksi Cepat
                    </h3>
                </div>
                <div style="padding: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="pages/add_transaction.php" class="btn btn-primary">
                        <i class="fas fa-cash-register"></i> Transaksi Baru
                    </a>
                    <a href="pages/transactions.php" class="btn btn-success">
                        <i class="fas fa-receipt"></i> Lihat Transaksi
                    </a>
                    <?php if ($user['role'] === 'admin'): ?>
                    <a href="pages/menu.php" class="btn btn-warning">
                        <i class="fas fa-utensils"></i> Kelola Menu
                    </a>
                    <a href="pages/users.php" class="btn btn-danger">
                        <i class="fas fa-users"></i> Kelola User
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script src="assets/js/script.js"></script>
</body>
</html>