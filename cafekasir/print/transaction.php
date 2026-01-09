<?php
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../includes/auth.php';

requireLogin();

// Get transaction ID
if (!isset($_GET['id'])) {
    die('ID transaksi tidak valid');
}

$id = intval($_GET['id']);

// Get transaction data
$query = "SELECT t.*, u.fullname as cashier 
          FROM transactions t 
          JOIN users u ON t.user_id = u.id 
          WHERE t.id = $id";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) === 0) {
    die('Transaksi tidak ditemukan');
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
    <title>Struk Transaksi <?php echo $transaction['transaction_code']; ?></title>
    <style>
        @media print {
            @page {
                size: 80mm auto;
                margin: 0;
            }
            
            body {
                width: 80mm;
                margin: 0;
                padding: 5mm;
                font-family: 'Courier New', monospace;
                font-size: 12px;
            }
            
            .no-print {
                display: none !important;
            }
        }
        
        body {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            width: 80mm;
            margin: 0 auto;
            padding: 10px;
        }
        
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: bold; }
        
        .header {
            text-align: center;
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 1px dashed #000;
        }
        
        .store-name {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 3px;
        }
        
        .transaction-info {
            margin-bottom: 10px;
        }
        
        .line {
            border-bottom: 1px dashed #000;
            margin: 5px 0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        
        th {
            border-bottom: 1px solid #000;
            padding: 3px 0;
        }
        
        td {
            padding: 2px 0;
        }
        
        .total-section {
            border-top: 2px solid #000;
            padding-top: 5px;
            margin-top: 10px;
        }
        
        .footer {
            text-align: center;
            margin-top: 15px;
            padding-top: 10px;
            border-top: 1px dashed #000;
        }
        
        .btn-print {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 10px 20px;
            background: #4f46e5;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <button class="btn-print no-print" onclick="window.print()">
        <i class="fas fa-print"></i> Cetak Struk
    </button>
    
    <div class="header">
        <div class="store-name">KASIR CAFE</div>
        <div>Jl. Contoh No. 123</div>
        <div>Telp: (021) 123-4567</div>
    </div>
    
    <div class="transaction-info">
        <div>Kode: <?php echo $transaction['transaction_code']; ?></div>
        <div>Tanggal: <?php echo date('d/m/Y H:i:s', strtotime($transaction['created_at'])); ?></div>
        <div>Kasir: <?php echo $transaction['cashier']; ?></div>
        <div>Customer: <?php echo $transaction['customer_name'] ?: 'Pelanggan umum'; ?></div>
    </div>
    
    <div class="line"></div>
    
    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Qty</th>
                <th class="text-right">Harga</th>
                <th class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php while($detail = mysqli_fetch_assoc($details_result)): ?>
            <tr>
                <td><?php echo $detail['menu_name']; ?></td>
                <td><?php echo $detail['quantity']; ?></td>
                <td class="text-right"><?php echo number_format($detail['unit_price'], 0, ',', '.'); ?></td>
                <td class="text-right"><?php echo number_format($detail['subtotal'], 0, ',', '.'); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    
    <div class="line"></div>
    
    <div class="total-section">
        <div style="display: flex; justify-content: space-between;">
            <span>Total:</span>
            <span class="bold">Rp <?php echo number_format($transaction['total_price'], 0, ',', '.'); ?></span>
        </div>
        <div style="display: flex; justify-content: space-between;">
            <span>Bayar:</span>
            <span>Rp <?php echo number_format($transaction['cash_paid'], 0, ',', '.'); ?></span>
        </div>
        <div style="display: flex; justify-content: space-between; margin-top: 5px;">
            <span>Kembali:</span>
            <span class="bold">Rp <?php echo number_format($transaction['change_amount'], 0, ',', '.'); ?></span>
        </div>
    </div>
    
    <div class="footer">
        <div style="margin-bottom: 5px;">
            Pembayaran: <?php echo strtoupper($transaction['payment_method']); ?>
        </div>
        <?php if ($transaction['notes']): ?>
        <div style="margin-bottom: 5px;">
            Catatan: <?php echo $transaction['notes']; ?>
        </div>
        <?php endif; ?>
        <div>Terima kasih telah berbelanja</div>
        <div>*** Struk ini sebagai bukti pembayaran ***</div>
    </div>
    
    <script>
        // Auto print when page loads
        window.onload = function() {
            window.print();
        };
        
        // Go back after printing
        window.onafterprint = function() {
            setTimeout(function() {
                window.history.back();
            }, 1000);
        };
    </script>
</body>
</html>