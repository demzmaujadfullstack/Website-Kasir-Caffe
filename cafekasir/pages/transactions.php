<?php
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../includes/auth.php';

requireLogin();

$user = getUserData();

// Search parameters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$date_from = isset($_GET['date_from']) ? sanitize($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? sanitize($_GET['date_to']) : '';
$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';

// Build query
$query = "SELECT t.*, u.fullname as cashier 
          FROM transactions t 
          JOIN users u ON t.user_id = u.id 
          WHERE 1=1";

if (!empty($search)) {
    $query .= " AND (t.transaction_code LIKE '%$search%' OR t.customer_name LIKE '%$search%')";
}

if (!empty($date_from)) {
    $query .= " AND DATE(t.created_at) >= '$date_from'";
}

if (!empty($date_to)) {
    $query .= " AND DATE(t.created_at) <= '$date_to'";
}

if (!empty($status)) {
    $query .= " AND t.status = '$status'";
}

$query .= " ORDER BY t.created_at DESC";

// Get transactions
$transactions = mysqli_query($conn, $query);

// Get today's transactions for summary
$today_sales = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COALESCE(SUM(total_price), 0) as total, COUNT(*) as count 
     FROM transactions 
     WHERE DATE(created_at) = CURDATE()"));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi - Kasir Cafe</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="navbar">
            <div class="container navbar-container">
                <h1 style="font-size: 1.5rem; color: var(--dark);">
                    <i class="fas fa-history"></i> Riwayat Transaksi
                </h1>
                <?php include '../includes/user_menu.php'; ?>
            </div>
        </header>

        <div class="container">
            <?php showMessage(); ?>
            
            <!-- Summary Cards -->
            <div class="stats-grid" style="margin-bottom: 1.5rem;">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-number"><?php echo $today_sales['count']; ?></div>
                    <div class="stat-label">Transaksi Hari Ini</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-number">Rp <?php echo number_format($today_sales['total'], 0, ',', '.'); ?></div>
                    <div class="stat-label">Pendapatan Hari Ini</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-receipt"></i>
                    </div>
                    <div class="stat-number"><?php echo mysqli_num_rows($transactions); ?></div>
                    <div class="stat-label">Total Transaksi</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon danger">
                        <i class="fas fa-filter"></i>
                    </div>
                    <div class="stat-number"><?php echo isset($_GET['search']) ? 'Filter' : 'Semua'; ?></div>
                    <div class="stat-label">Status Pencarian</div>
                </div>
            </div>

            <!-- Search and Filter -->
            <div class="search-filter">
                <form method="GET" action="" class="d-flex flex-column gap-2">
                    <div class="search-group">
                        <div class="search-input">
                            <input type="text" 
                                   name="search" 
                                   class="form-control" 
                                   placeholder="Cari kode transaksi atau nama pelanggan..."
                                   value="<?php echo $search; ?>">
                        </div>
                        <select name="status" class="form-control form-select" style="width: 200px;">
                            <option value="">Semua Status</option>
                            <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Selesai</option>
                            <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Dibatalkan</option>
                        </select>
                    </div>
                    
                    <div class="search-group">
                        <div>
                            <label class="form-label">Dari Tanggal</label>
                            <input type="date" 
                                   name="date_from" 
                                   class="form-control" 
                                   value="<?php echo $date_from; ?>">
                        </div>
                        <div>
                            <label class="form-label">Sampai Tanggal</label>
                            <input type="date" 
                                   name="date_to" 
                                   class="form-control" 
                                   value="<?php echo $date_to; ?>">
                        </div>
                        <div style="align-self: flex-end;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Cari
                            </button>
                            <a href="transactions.php" class="btn btn-outline">
                                <i class="fas fa-redo"></i> Reset
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Transactions Table -->
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode Transaksi</th>
                            <th>Tanggal</th>
                            <th>Pelanggan</th>
                            <th>Kasir</th>
                            <th>Total</th>
                            <th>Pembayaran</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($transactions) > 0): ?>
                            <?php while($transaction = mysqli_fetch_assoc($transactions)): ?>
                            <tr>
                                <td>
                                    <div style="font-weight: 600; color: var(--primary);">
                                        <?php echo $transaction['transaction_code']; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php echo date('d/m/Y', strtotime($transaction['created_at'])); ?><br>
                                    <small style="color: var(--gray);">
                                        <?php echo date('H:i:s', strtotime($transaction['created_at'])); ?>
                                    </small>
                                </td>
                                <td><?php echo $transaction['customer_name'] ?: 'Pelanggan umum'; ?></td>
                                <td><?php echo $transaction['cashier']; ?></td>
                                <td style="font-weight: 700;">
                                    Rp <?php echo number_format($transaction['total_price'], 0, ',', '.'); ?>
                                </td>
                                <td>
                                    <span class="badge badge-primary">
                                        <?php echo ucfirst($transaction['payment_method']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?php 
                                        echo $transaction['status'] === 'completed' ? 'badge-success' : 
                                             ($transaction['status'] === 'cancelled' ? 'badge-danger' : 'badge-warning');
                                    ?>">
                                        <?php echo ucfirst($transaction['status']); ?>
                                    </span>
                                </td>
                                <td class="actions">
                                    <a href="transaction_detail.php?id=<?php echo $transaction['id']; ?>" 
                                       class="btn btn-success btn-sm">
                                        <i class="fas fa-eye"></i> Detail
                                    </a>
                                    <a href="../print/transaction.php?id=<?php echo $transaction['id']; ?>" 
                                       target="_blank"
                                       class="btn btn-primary btn-sm">
                                        <i class="fas fa-print"></i> Cetak
                                    </a>
                                    <?php if ($user['role'] === 'admin' && $transaction['status'] === 'completed'): ?>
                                    <a href="?cancel=<?php echo $transaction['id']; ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Batalkan transaksi ini?')">
                                        <i class="fas fa-times"></i> Batalkan
                                    </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 3rem; color: var(--gray);">
                                    <i class="fas fa-search fa-3x" style="margin-bottom: 1rem;"></i>
                                    <div>Tidak ada transaksi ditemukan</div>
                                    <?php if ($search || $date_from || $date_to || $status): ?>
                                    <div style="margin-top: 1rem;">
                                        <a href="transactions.php" class="btn btn-outline btn-sm">
                                            <i class="fas fa-redo"></i> Tampilkan semua transaksi
                                        </a>
                                    </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script src="../assets/js/script.js"></script>
</body>
</html>