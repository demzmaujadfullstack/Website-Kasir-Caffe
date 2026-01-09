<?php
require_once '../config/database.php';
require_once '../config/functions.php';
require_once 'auth.php';

$user = getUserData();
?>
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
                <a href="../index.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            
            <?php if ($user['role'] === 'admin'): ?>
            <li class="sidebar-item">
                <a href="menu.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'menu.php' || basename($_SERVER['PHP_SELF']) == 'add_menu.php' || basename($_SERVER['PHP_SELF']) == 'edit_menu.php' ? 'active' : ''; ?>">
                    <i class="fas fa-utensils"></i>
                    <span>Kelola Menu</span>
                </a>
            </li>
            <li class="sidebar-item">
                <a href="users.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i>
                    <span>Kelola User</span>
                </a>
            </li>
            <?php endif; ?>
            
            <li class="sidebar-item">
                <a href="transactions.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'transactions.php' || basename($_SERVER['PHP_SELF']) == 'transaction_detail.php' ? 'active' : ''; ?>">
                    <i class="fas fa-receipt"></i>
                    <span>Transaksi</span>
                </a>
            </li>
            <li class="sidebar-item">
                <a href="add_transaction.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'add_transaction.php' ? 'active' : ''; ?>">
                    <i class="fas fa-cash-register"></i>
                    <span>Kasir</span>
                </a>
            </li>
            <li class="sidebar-item">
                <a href="../logout.php" class="sidebar-link">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </nav>
</aside>