<?php
// includes/user_menu.php
// Menu untuk sidebar berdasarkan role user

/**
 * Mendapatkan menu berdasarkan role user
 * @param string $role Role user (admin, kasir, dll)
 * @param string $currentFile File yang sedang diakses
 * @return array Daftar menu
 */
function getMenuByRole($role, $currentFile)
{
    $menus = [
        [
            'title' => 'Dashboard',
            'icon' => 'fas fa-home',
            'url' => '../index.php',
            'active' => $currentFile == 'index.php',
            'roles' => ['admin', 'kasir', 'owner']
        ],
        [
            'title' => 'Kelola Menu',
            'icon' => 'fas fa-utensils',
            'url' => 'menu.php',
            'active' => in_array($currentFile, ['menu.php', 'add_menu.php', 'edit_menu.php']),
            'roles' => ['admin']
        ],
        [
            'title' => 'Kelola Kategori',
            'icon' => 'fas fa-tags',
            'url' => 'categories.php',
            'active' => in_array($currentFile, ['categories.php', 'add_category.php', 'edit_category.php']),
            'roles' => ['admin']
        ],
        [
            'title' => 'Kelola User',
            'icon' => 'fas fa-users',
            'url' => 'users.php',
            'active' => $currentFile == 'users.php',
            'roles' => ['admin']
        ],
        [
            'title' => 'Transaksi',
            'icon' => 'fas fa-receipt',
            'url' => 'transactions.php',
            'active' => in_array($currentFile, ['transactions.php', 'transaction_detail.php']),
            'roles' => ['admin', 'kasir', 'owner']
        ],
        [
            'title' => 'Kasir',
            'icon' => 'fas fa-cash-register',
            'url' => 'add_transaction.php',
            'active' => $currentFile == 'add_transaction.php',
            'roles' => ['admin', 'kasir']
        ],
        [
            'title' => 'Laporan',
            'icon' => 'fas fa-chart-bar',
            'url' => 'reports.php',
            'active' => in_array($currentFile, ['reports.php', 'daily_report.php', 'monthly_report.php']),
            'roles' => ['admin', 'owner']
        ],
        [
            'title' => 'Pengaturan',
            'icon' => 'fas fa-cog',
            'url' => 'settings.php',
            'active' => $currentFile == 'settings.php',
            'roles' => ['admin']
        ]
    ];
    
    // Filter menu berdasarkan role
    $filteredMenus = array_filter($menus, function($menu) use ($role) {
        return in_array($role, $menu['roles']);
    });
    
    // Reset array keys
    return array_values($filteredMenus);
}

/**
 * Render sidebar menu
 * @param string $role Role user
 * @param string $currentFile File yang sedang diakses
 */
function renderSidebarMenu($role, $currentFile)
{
    $menus = getMenuByRole($role, $currentFile);
    
    foreach ($menus as $menu) {
        echo '<li class="sidebar-item">';
        echo '<a href="' . $menu['url'] . '" class="sidebar-link ' . ($menu['active'] ? 'active' : '') . '">';
        echo '<i class="' . $menu['icon'] . '"></i>';
        echo '<span>' . $menu['title'] . '</span>';
        echo '</a>';
        echo '</li>';
    }
}

/**
 * Get current file name from path
 * @return string Nama file saat ini
 */
function getCurrentFileName()
{
    return basename($_SERVER['PHP_SELF']);
}

// Fungsi untuk mendapatkan user info (sesuaikan dengan sistem kamu)
function getUserInfoForSidebar()
{
    // Jika menggunakan session
    if (isset($_SESSION['user'])) {
        return [
            'fullname' => $_SESSION['user']['fullname'] ?? 'User',
            'role' => $_SESSION['user']['role'] ?? 'kasir',
            'email' => $_SESSION['user']['email'] ?? ''
        ];
    }
    
    // Default fallback
    return [
        'fullname' => 'Guest',
        'role' => 'guest',
        'email' => ''
    ];
}
?>