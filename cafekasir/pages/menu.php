<?php
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../includes/auth.php';

requireAdmin();

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $query = "DELETE FROM menu WHERE id = $id";
    if (mysqli_query($conn, $query)) {
        redirect('menu.php', 'success', 'Menu berhasil dihapus');
    } else {
        redirect('menu.php', 'error', 'Gagal menghapus menu');
    }
}

// Handle toggle status
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $query = "UPDATE menu SET is_available = NOT is_available WHERE id = $id";
    mysqli_query($conn, $query);
    redirect('menu.php', 'success', 'Status menu berhasil diubah');
}

// Search and filter
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category = isset($_GET['category']) ? intval($_GET['category']) : 0;
$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';

// Build query
$query = "SELECT m.*, c.name as category_name 
          FROM menu m 
          JOIN categories c ON m.category_id = c.id 
          WHERE 1=1";

if (!empty($search)) {
    $query .= " AND (m.name LIKE '%$search%' OR m.description LIKE '%$search%')";
}

if ($category > 0) {
    $query .= " AND m.category_id = $category";
}

if (!empty($status)) {
    $query .= " AND m.is_available = " . ($status === 'available' ? 1 : 0);
}

$query .= " ORDER BY m.name";

// Get all categories for filter
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");

// Get menu items
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Menu - Kasir Cafe</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="navbar">
            <div class="container navbar-container">
                <h1 style="font-size: 1.5rem; color: var(--dark);">
                    <i class="fas fa-utensils"></i> Kelola Menu
                </h1>
                <?php include '../includes/user_menu.php'; ?>
            </div>
        </header>

        <div class="container">
            <?php showMessage(); ?>
            
            <!-- Search and Filter -->
            <div class="search-filter">
                <div class="search-group">
                    <div class="search-input">
                        <form method="GET" action="" class="d-flex gap-2">
                            <input type="text" 
                                   name="search" 
                                   class="form-control" 
                                   placeholder="Cari menu..."
                                   value="<?php echo $search; ?>">
                            <select name="category" class="form-control form-select">
                                <option value="0">Semua Kategori</option>
                                <?php while($cat = mysqli_fetch_assoc($categories)): ?>
                                <option value="<?php echo $cat['id']; ?>" 
                                    <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo $cat['name']; ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                            <select name="status" class="form-control form-select">
                                <option value="">Semua Status</option>
                                <option value="available" <?php echo $status === 'available' ? 'selected' : ''; ?>>Tersedia</option>
                                <option value="unavailable" <?php echo $status === 'unavailable' ? 'selected' : ''; ?>>Tidak Tersedia</option>
                            </select>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Cari
                            </button>
                            <a href="menu.php" class="btn btn-outline">
                                <i class="fas fa-redo"></i> Reset
                            </a>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center;">
                <h2 style="font-size: 1.25rem; color: var(--dark);">
                    Daftar Menu (<?php echo mysqli_num_rows($result); ?> item)
                </h2>
                <a href="add_menu.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Tambah Menu Baru
                </a>
            </div>

            <!-- Menu Table -->
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama Menu</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) > 0): ?>
                            <?php $no = 1; ?>
                            <?php while($menu = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <div style="font-weight: 600;"><?php echo $menu['name']; ?></div>
                                    <div style="font-size: 0.875rem; color: var(--gray); margin-top: 0.25rem;">
                                        <?php echo $menu['description']; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-primary"><?php echo $menu['category_name']; ?></span>
                                </td>
                                <td style="font-weight: 600; color: var(--primary);">
                                    Rp <?php echo number_format($menu['price'], 0, ',', '.'); ?>
                                </td>
                                <td><?php echo $menu['stock']; ?></td>
                                <td>
                                    <span class="badge <?php echo $menu['is_available'] ? 'badge-success' : 'badge-danger'; ?>">
                                        <?php echo $menu['is_available'] ? 'Tersedia' : 'Tidak Tersedia'; ?>
                                    </span>
                                </td>
                                <td class="actions">
                                    <a href="edit_menu.php?id=<?php echo $menu['id']; ?>" 
                                       class="btn btn-success btn-sm">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?toggle=<?php echo $menu['id']; ?>" 
                                       class="btn btn-warning btn-sm"
                                       onclick="return confirm('Ubah status menu?')">
                                        <i class="fas fa-power-off"></i>
                                    </a>
                                    <a href="?delete=<?php echo $menu['id']; ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Yakin hapus menu ini?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 2rem; color: var(--gray);">
                                    <i class="fas fa-search fa-2x" style="margin-bottom: 1rem;"></i>
                                    <div>Tidak ada menu ditemukan</div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Category Quick Filter -->
            <div class="card mt-3">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-filter"></i> Filter Cepat Berdasarkan Kategori
                    </h3>
                </div>
                <div class="category-filters" style="padding: 1.5rem;">
                    <?php 
                    mysqli_data_seek($categories, 0);
                    while($cat = mysqli_fetch_assoc($categories)): 
                    ?>
                    <a href="?category=<?php echo $cat['id']; ?>" 
                       class="category-btn <?php echo $category == $cat['id'] ? 'active' : ''; ?>">
                        <?php echo $cat['name']; ?>
                    </a>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </main>

    <script src="../assets/js/script.js"></script>
</body>
</html>