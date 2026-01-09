<?php
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../includes/auth.php';

requireLogin();

// Get transaction ID
if (!isset($_GET['id'])) {
    redirect('transactions.php', 'error', 'ID transaksi tidak valid');
}

$id = intval($_GET['id']);

// Get transaction data
$query = "SELECT t.*, u.fullname as cashier 
          FROM transactions t 
          JOIN users u ON t.user_id = u.id 
          WHERE t.id = $id";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) === 0) {
    redirect('transactions.php', 'error', 'Transaksi tidak ditemukan');
}

$transaction = mysqli_fetch_assoc($result);

// Get transaction details
$details_query = "SELECT td.*, m.name as menu_name 
                  FROM transaction_details td 
                  JOIN menu m ON td.menu_id = m.id 
                  WHERE td.transaction_id = $id 
                  ORDER BY td.id";
$details_result = mysqli_query($conn, $details_query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Transaksi - Kasir Cafe</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .receipt {
            max-width: 500px;
            margin: 0 auto;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 2rem;
        }
        
        .receipt-header {
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--primary);
        }
        
        .receipt-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }
        
        .receipt-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 2rem;
            font-size: 0.9rem;
        }
        
        .receipt-details {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2rem;
        }
        
        .receipt-details th {
            background: var(--light);
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid var(--gray-light);
        }
        
        .receipt-details td {
            padding: 0.75rem;
            border-bottom: 1px solid var(--gray-light);
        }
        
        .receipt-total {
            background: var(--light);
            padding: 1rem;
            border-radius: var(--border-radius-sm);
            margin-bottom: 2rem;
        }
        
        .receipt-footer {
            text-align: center;
            color: var(--gray);
            font-size: 0.875rem;
            padding-top: 1rem;
            border-top: 1px dashed var(--gray-light);
        }
    </style>
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="navbar">
            <div class="container navbar-container">
                <h1 style="font-size: 1.5rem; color: var(--dark);">
                    <i class="fas fa-receipt"></i> Detail Transaksi
                </h1>
                <div style="display: flex; gap: 1rem;">
                    <a href="../print/transaction.php?id=<?php echo $id; ?>" 
                       target="_blank"
                       class="btn btn-primary">
                        <i class="fas fa-print"></i> Cetak Struk
                    </a>
                    <a href="transactions.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </header>

        <div class="container">
            <div class="receipt">
                <div class="receipt-header">
                    <div class="receipt-title">KASIR CAFE</div>
                    <div>Jl. Contoh No. 123, Kota Contoh</div>
                    <div>Telp: (021) 123-4567</div>
                </div>
                
                <div class="receipt-info">
                    <div>
                        <strong>Kode Transaksi</strong><br>
                        <?php echo $transaction['transaction_code']; ?>
                    </div>
                    <div style="text-align: right;">
                        <strong>Tanggal</strong><br>
                        <?php echo date('d/m/Y H:i:s', strtotime($transaction['created_at'])); ?>
                    </div>
                    <div>
                        <strong>Kasir</strong><br>
                        <?php echo $transaction['cashier']; ?>
                    </div>
                    <div style="text-align: right;">
                        <strong>Pelanggan</strong><br>
                        <?php echo $transaction['customer_name'] ?: 'Pelanggan umum'; ?>
                    </div>
                </div>
                
                <table class="receipt-details">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th>Qty</th>
                            <th>Harga</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($detail = mysqli_fetch_assoc($details_result)): ?>
                        <tr>
                            <td><?php echo $detail['menu_name']; ?></td>
                            <td><?php echo $detail['quantity']; ?></td>
                            <td>Rp <?php echo number_format($detail['unit_price'], 0, ',', '.'); ?></td>
                            <td>Rp <?php echo number_format($detail['subtotal'], 0, ',', '.'); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                
                <div class="receipt-total">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <span>Total:</span>
                        <span style="font-weight: 700;">Rp <?php echo number_format($transaction['total_price'], 0, ',', '.'); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <span>Bayar:</span>
                        <span>Rp <?php echo number_format($transaction['cash_paid'], 0, ',', '.'); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 1.1rem; font-weight: 700;">
                        <span>Kembali:</span>
                        <span style="color: var(--success);">Rp <?php echo number_format($transaction['change_amount'], 0, ',', '.'); ?></span>
                    </div>
                </div>
                
                <div class="receipt-footer">
                    <div style="margin-bottom: 0.5rem;">
                        Metode Pembayaran: <?php echo strtoupper($transaction['payment_method']); ?>
                    </div>
                    <?php if ($transaction['notes']): ?>
                    <div style="margin-bottom: 0.5rem;">
                        Catatan: <?php echo $transaction['notes']; ?>
                    </div>
                    <?php endif; ?>
                    <div>Terima kasih telah berbelanja di Cafe kami!</div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>